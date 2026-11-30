<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Payer;
use App\Models\PaymentReceipt;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class XeroImportService
{
    public function __construct(protected FinanceService $financeService) {}

    /**
     * Analiza un archivo exportado desde Xero (.xlsx o .csv) — tanto Account Transactions como Paid Invoices / Receivable Invoice Summary —
     * y devuelve filas normalizadas con conciliación automática de alumna, patrocinante, método de pago y detección de duplicados.
     *
     * @return array{report_type: string, filename: string, rows: array<int, array<string, mixed>>, summary: array<string, mixed>}
     */
    public function parseAndMatchFile(string $absolutePath, string $originalFilename): array
    {
        $ext = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));
        $rawGrid = match ($ext) {
            'xlsx' => $this->readXlsxGrid($absolutePath),
            'csv', 'txt' => $this->readCsvGrid($absolutePath),
            default => throw ValidationException::withMessages([
                'xero_file' => 'Formato no soportado. Suba un archivo Excel (.xlsx) o CSV (.csv) exportado desde Xero.',
            ]),
        };

        if (empty($rawGrid)) {
            throw ValidationException::withMessages([
                'xero_file' => 'El archivo está vacío o no se pudieron leer filas válidas.',
            ]);
        }

        [$headerIdx, $colMap, $reportType] = $this->detectHeaderRow($rawGrid);
        if ($headerIdx === null) {
            throw ValidationException::withMessages([
                'xero_file' => 'No se reconocieron encabezados de Xero (ej. Date / Contact / Reference / Debit / Credit / Gross / AmountPaid). Verifique que exportó Account Transactions o Invoices desde Xero.',
            ]);
        }

        // Precargar catálogos en memoria para conciliación instantánea
        $students = Student::with('sponsorPayer')->get();
        $studentsByCleanId = [];
        $studentsByCode = [];
        $studentsByNormalizedName = [];

        foreach ($students as $st) {
            $cleanId = $this->digitsOnly((string) $st->identification_number);
            if ($cleanId !== '') {
                $studentsByCleanId[$cleanId] = $st;
            }
            if (filled($st->student_code)) {
                $studentsByCode[strtoupper(trim((string) $st->student_code))] = $st;
            }
            $normName = $this->normalizeText($st->full_name);
            if ($normName !== '') {
                $studentsByNormalizedName[$normName] = $st;
            }
        }

        $enrollmentsByCode = Enrollment::with('student')
            ->get(['id', 'enrollment_code', 'student_id'])
            ->keyBy(fn (Enrollment $e) => strtoupper(trim((string) $e->enrollment_code)));

        $payers = Payer::where('is_active', true)->get();

        $existingExtRefs = PaymentReceipt::query()
            ->where('status', 'emitido')
            ->whereNotNull('external_reference')
            ->pluck('receipt_number', 'external_reference')
            ->all();

        $parsedRows = [];
        $seenFingerprints = [];
        $currentAccountBanner = '';

        for ($i = $headerIdx + 1; $i < count($rawGrid); $i++) {
            $row = $rawGrid[$i];
            $joined = trim(implode(' ', array_map(fn ($v) => trim((string) $v), $row)));
            if ($joined === '') {
                continue;
            }

            // En Account Transactions de Xero, a veces aparece una línea con solo el nombre de la cuenta bancaria arriba del bloque
            $nonEmptyCols = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $row), fn ($v) => $v !== ''));
            if (count($nonEmptyCols) === 1) {
                $single = $nonEmptyCols[0];
                if (! preg_match('/^(opening|closing|total|subtotal|saldo)/i', $single)) {
                    $currentAccountBanner = $single;
                }

                continue;
            }

            $rawDate = $this->cell($row, $colMap['date'] ?? null);
            $rawSource = $this->cell($row, $colMap['source'] ?? null);
            $rawStatus = $this->cell($row, $colMap['status'] ?? null);
            $rawContact = $this->cell($row, $colMap['contact'] ?? null);
            $rawDescription = $this->cell($row, $colMap['description'] ?? null);
            $rawReference = $this->cell($row, $colMap['reference'] ?? null);
            $rawInvoice = $this->cell($row, $colMap['invoice_number'] ?? null);
            $rawAccount = $this->cell($row, $colMap['account'] ?? null) ?: $currentAccountBanner;

            // Omitir filas de totales / saldos iniciales / cierre de Xero
            $firstColLower = mb_strtolower($rawDate !== '' ? $rawDate : ($nonEmptyCols[0] ?? ''));
            if (preg_match('/^(opening balance|closing balance|total|subtotal|saldo inicial|saldo final|net movement)/i', $firstColLower)) {
                continue;
            }
            if (preg_match('/^(opening balance|closing balance|total|subtotal)/i', mb_strtolower($rawDescription))) {
                continue;
            }

            // Filtrar egresos / facturas anuladas o borradores
            $sourceLower = mb_strtolower($rawSource);
            $statusLower = mb_strtolower($rawStatus);
            if ($sourceLower !== '' && preg_match('/(spend money|payable payment|bill|expense|spend transfer|egreso|gasto|proveedor)/i', $sourceLower)) {
                continue;
            }
            if ($statusLower !== '' && preg_match('/(voided|draft|deleted|anulada|borrador|awaiting payment)/i', $statusLower)) {
                continue;
            }

            // Calcular monto pagado
            $amount = $this->extractPaymentAmount($row, $colMap, $reportType, $sourceLower);
            if ($amount <= 0.00) {
                continue;
            }

            $parsedDate = $this->parseXeroDate($rawDate) ?? now()->toDateString();

            // Texto combinado para búsqueda de alumna / patrocinante
            $searchHaystack = trim(implode(' | ', array_filter([$rawReference, $rawContact, $rawDescription, $rawInvoice])));

            // 1. Conciliar alumna
            [$matchedStudent, $matchMethod] = $this->matchStudent(
                $rawReference,
                $rawContact,
                $rawDescription,
                $studentsByCleanId,
                $studentsByCode,
                $studentsByNormalizedName,
                $enrollmentsByCode
            );

            // 2. Conciliar pagador / patrocinante (ej. IMAS)
            $matchedPayer = $this->matchPayer($searchHaystack, $payers, $matchedStudent);

            // 3. Inferir método de pago
            $paymentMethod = $this->detectPaymentMethod($rawAccount, $searchHaystack, $matchedPayer);

            // 4. Referencia externa determinística anti-duplicados
            $externalRef = $this->buildExternalReference($parsedDate, $amount, $rawInvoice, $rawReference, $rawContact, $rawDescription);
            $isDuplicate = isset($existingExtRefs[$externalRef]) || isset($seenFingerprints[$externalRef]);
            $seenFingerprints[$externalRef] = true;

            $openBalance = $matchedStudent ? $this->studentOpenBalance($matchedStudent->id) : 0.0;

            if ($isDuplicate) {
                $rowStatus = 'duplicate';
                $statusNote = isset($existingExtRefs[$externalRef])
                    ? 'Ya importado en recibo '.$existingExtRefs[$externalRef]
                    : 'Fila duplicada dentro del mismo archivo';
            } elseif (! $matchedStudent) {
                $rowStatus = 'needs_student';
                $statusNote = 'Seleccione manualmente la alumna para aplicar este pago';
            } elseif ($openBalance <= 0.00) {
                $rowStatus = 'no_balance';
                $statusNote = 'Alumna solvente (₡0 de saldo pendiente)';
            } else {
                $rowStatus = 'ready';
                $statusNote = $amount > $openBalance + 0.01
                    ? sprintf('Se aplicará hasta el saldo pendiente (₡%s); excedente ₡%s no aplicado', number_format($openBalance, 2), number_format($amount - $openBalance, 2))
                    : 'Listo para aplicar por prelación (Matrícula → Mensualidad más antigua)';
            }

            $parsedRows[] = [
                'row_key' => 'xero_'.count($parsedRows),
                'line_number' => $i + 1,
                'paid_date' => $parsedDate,
                'source' => $rawSource ?: ($reportType === 'invoices' ? 'Invoice Paid' : 'Xero'),
                'contact' => $rawContact !== '' ? $rawContact : ($rawDescription !== '' ? Str::limit($rawDescription, 60) : 'Sin contacto'),
                'description' => $rawDescription,
                'reference' => $rawReference !== '' ? $rawReference : $rawInvoice,
                'invoice_number' => $rawInvoice,
                'account' => $rawAccount,
                'amount' => $amount,
                'student_id' => $matchedStudent?->id,
                'student_name' => $matchedStudent?->full_name,
                'student_open_balance' => $openBalance,
                'match_method' => $matchMethod,
                'payer_id' => $matchedPayer?->id,
                'payer_name' => $matchedPayer?->full_name,
                'payment_method' => $paymentMethod,
                'external_reference' => $externalRef,
                'status' => $rowStatus, // ready | needs_student | duplicate | no_balance
                'status_note' => $statusNote,
                'selected' => $rowStatus === 'ready',
            ];
        }

        return [
            'report_type' => $reportType,
            'filename' => $originalFilename,
            'rows' => $parsedRows,
            'summary' => $this->summarizeRows($parsedRows),
        ];
    }

    /**
     * Recalcula el estado de una fila cuando el usuario asigna o cambia la alumna manualmente en la vista previa.
     */
    public function refreshRowForStudent(array $row, ?int $studentId): array
    {
        if ($row['status'] === 'duplicate') {
            return $row;
        }

        if (! $studentId) {
            $row['student_id'] = null;
            $row['student_name'] = null;
            $row['student_open_balance'] = 0.0;
            $row['match_method'] = 'sin_coincidencia';
            $row['status'] = 'needs_student';
            $row['status_note'] = 'Seleccione manualmente la alumna para aplicar este pago';
            $row['selected'] = false;

            return $row;
        }

        $student = Student::with('sponsorPayer')->find($studentId);
        if (! $student) {
            return $row;
        }

        $openBalance = $this->studentOpenBalance($student->id);
        $row['student_id'] = $student->id;
        $row['student_name'] = $student->full_name;
        $row['student_open_balance'] = $openBalance;
        $row['match_method'] = 'manual';
        if (empty($row['payer_id']) && $student->sponsor_payer_id) {
            $row['payer_id'] = $student->sponsor_payer_id;
            $row['payer_name'] = $student->sponsorPayer?->full_name;
        }

        if ($openBalance <= 0.00) {
            $row['status'] = 'no_balance';
            $row['status_note'] = 'Alumna solvente (₡0 de saldo pendiente)';
            $row['selected'] = false;
        } else {
            $amount = (float) $row['amount'];
            $row['status'] = 'ready';
            $row['status_note'] = $amount > $openBalance + 0.01
                ? sprintf('Se aplicará hasta el saldo pendiente (₡%s); excedente ₡%s no aplicado', number_format($openBalance, 2), number_format($amount - $openBalance, 2))
                : 'Listo para aplicar por prelación (Matrícula → Mensualidad más antigua)';
            $row['selected'] = true;
        }

        return $row;
    }

    /**
     * Aplica en Caja las filas seleccionadas del archivo de Xero usando prelación estricta y protección anti-duplicados.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{applied_count: int, applied_total: float, skipped_count: int, receipt_numbers: array<int, string>, errors: array<int, string>}
     */
    public function applyConciliatedRows(array $rows, string $sourceFilename = 'Xero'): array
    {
        $appliedCount = 0;
        $appliedTotal = 0.0;
        $skippedCount = 0;
        $receiptNumbers = [];
        $errors = [];

        foreach ($rows as $row) {
            if (empty($row['selected']) || ($row['status'] ?? '') !== 'ready' || empty($row['student_id'])) {
                $skippedCount++;

                continue;
            }

            $extRef = (string) ($row['external_reference'] ?? '');
            if ($extRef !== '' && PaymentReceipt::where('status', 'emitido')->where('external_reference', $extRef)->exists()) {
                $skippedCount++;

                continue;
            }

            $student = Student::find((int) $row['student_id']);
            if (! $student) {
                $errors[] = sprintf('Fila %d: Alumna no encontrada.', (int) ($row['line_number'] ?? 0));
                $skippedCount++;

                continue;
            }

            try {
                // Asegurar recargo único por mora actualizado antes de distribuir
                $this->financeService->applyOverdueLateFees($student->id);

                $amount = round((float) ($row['amount'] ?? 0), 2);
                $allocations = array_filter(
                    $this->financeService->distributeAmountByPriority($student, $amount),
                    fn ($v) => (float) $v > 0
                );

                if (empty($allocations)) {
                    $errors[] = sprintf('Fila %d (%s): Sin saldo pendiente abierto para aplicar.', (int) ($row['line_number'] ?? 0), $student->full_name);
                    $skippedCount++;

                    continue;
                }

                $refDisplay = trim((string) ($row['reference'] ?: $row['invoice_number'] ?: 'XERO'));
                $notes = trim(sprintf(
                    'Importado desde Xero (%s)%s%s',
                    $sourceFilename,
                    ! empty($row['account']) ? ' · Cuenta: '.$row['account'] : '',
                    ! empty($row['description']) ? ' · '.$row['description'] : ''
                ));

                $receipt = $this->financeService->recordPayment(
                    student: $student,
                    allocationsByChargeId: $allocations,
                    paymentMethod: (string) ($row['payment_method'] ?: 'transferencia'),
                    payerId: ! empty($row['payer_id']) ? (int) $row['payer_id'] : null,
                    enrollmentId: null,
                    referenceNumber: Str::limit($refDisplay, 80, ''),
                    notes: Str::limit($notes, 500, ''),
                    paidAt: ! empty($row['paid_date']) ? (string) $row['paid_date'] : null,
                    importSource: 'xero',
                    externalReference: $extRef !== '' ? $extRef : null
                );

                $appliedCount++;
                $appliedTotal = round($appliedTotal + (float) $receipt->total_amount, 2);
                $receiptNumbers[] = $receipt->receipt_number;
            } catch (ValidationException $e) {
                $firstMsg = collect($e->errors())->flatten()->first() ?? 'Error de validación';
                $errors[] = sprintf('Fila %d (%s): %s', (int) ($row['line_number'] ?? 0), $student->full_name, $firstMsg);
                $skippedCount++;
            }
        }

        if ($appliedCount > 0) {
            AuditService::log(
                event: 'finance.xero_import_applied',
                module: 'finanzas',
                newValues: [
                    'filename' => $sourceFilename,
                    'applied_count' => $appliedCount,
                    'applied_total' => $appliedTotal,
                    'receipt_numbers' => $receiptNumbers,
                ],
                reason: 'Importación y conciliación de pagos desde reporte de Xero'
            );
        }

        return [
            'applied_count' => $appliedCount,
            'applied_total' => $appliedTotal,
            'skipped_count' => $skippedCount,
            'receipt_numbers' => $receiptNumbers,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{total: int, ready: int, needs_student: int, duplicate: int, no_balance: int, ready_amount: float}
     */
    public function summarizeRows(array $rows): array
    {
        $summary = [
            'total' => count($rows),
            'ready' => 0,
            'needs_student' => 0,
            'duplicate' => 0,
            'no_balance' => 0,
            'ready_amount' => 0.0,
        ];

        foreach ($rows as $r) {
            $st = $r['status'] ?? 'needs_student';
            if (isset($summary[$st])) {
                $summary[$st]++;
            }
            if ($st === 'ready' && ! empty($r['selected'])) {
                $appliedEst = min((float) $r['amount'], (float) ($r['student_open_balance'] ?? $r['amount']));
                $summary['ready_amount'] = round($summary['ready_amount'] + $appliedEst, 2);
            }
        }

        return $summary;
    }

    public function sampleCsvContent(): string
    {
        $lines = [
            'Date,Source,Description,Reference,Debit,Credit,Invoice Number,Account',
            now()->format('d M Y').',Receivable Payment,Pago matrícula y mensualidad - Nombre Alumna,1-1234-5678,40000.00,,INV-0001,Banco Nacional SINPE',
            now()->format('d M Y').',Receive Money,Aporte IMAS - Nombre Alumna,IMAS-2026-01,25000.00,,,Banco de Costa Rica',
        ];

        return "\xEF\xBB\xBF".implode("\r\n", $lines)."\r\n";
    }

    protected function studentOpenBalance(int $studentId): float
    {
        return round((float) $this->financeService->openChargesInPriorityOrder($studentId)->sum(fn ($c) => $c->balance), 2);
    }

    /**
     * @return array<int, array<int, string>>
     */
    protected function readCsvGrid(string $absolutePath): array
    {
        $raw = (string) file_get_contents($absolutePath);
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }

        $lines = preg_split("/\r\n|\n|\r/", $raw) ?: [];
        $sample = implode("\n", array_slice($lines, 0, 10));
        $delimiter = substr_count($sample, ';') > substr_count($sample, ',') ? ';' : ',';

        $grid = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $grid[] = array_map(fn ($v) => trim((string) $v), str_getcsv($line, $delimiter));
        }

        return $grid;
    }

    /**
     * Lector liviano de archivos Excel .xlsx (sin dependencias externas, usando ZipArchive + SimpleXML).
     *
     * @return array<int, array<int, string>>
     */
    protected function readXlsxGrid(string $absolutePath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($absolutePath) !== true) {
            throw ValidationException::withMessages(['xero_file' => 'No se pudo abrir el archivo Excel (.xlsx). Verifique que no esté dañado ni protegido con contraseña.']);
        }

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $sx = @simplexml_load_string($ssXml);
            if ($sx !== false) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $txt = '';
                        foreach ($si->r as $r) {
                            $txt .= (string) $r->t;
                        }
                        $sharedStrings[] = $txt;
                    }
                }
            }
        }

        // Localizar la primera hoja de cálculo
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            for ($idx = 0; $idx < $zip->numFiles; $idx++) {
                $name = $zip->getNameIndex($idx);
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', (string) $name)) {
                    $sheetXml = $zip->getFromName((string) $name);
                    break;
                }
            }
        }

        $zip->close();

        if ($sheetXml === false) {
            throw ValidationException::withMessages(['xero_file' => 'El archivo Excel (.xlsx) no contiene hojas de cálculo legibles.']);
        }

        $xml = @simplexml_load_string($sheetXml);
        if ($xml === false || ! isset($xml->sheetData)) {
            throw ValidationException::withMessages(['xero_file' => 'Estructura XML del archivo Excel no válida.']);
        }

        $grid = [];
        foreach ($xml->sheetData->row as $rowNode) {
            $rowValues = [];
            $maxCol = 0;
            foreach ($rowNode->c as $c) {
                $ref = (string) ($c['r'] ?? '');
                $colIdx = $this->excelRefToColIndex($ref, count($rowValues));
                $maxCol = max($maxCol, $colIdx);
                $type = (string) ($c['t'] ?? '');
                $val = '';
                if ($type === 's') {
                    $sIdx = (int) ($c->v ?? 0);
                    $val = $sharedStrings[$sIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($c->is->t ?? '');
                } else {
                    $val = (string) ($c->v ?? '');
                }
                $rowValues[$colIdx] = trim($val);
            }

            if (! empty($rowValues)) {
                $dense = [];
                for ($k = 0; $k <= $maxCol; $k++) {
                    $dense[$k] = $rowValues[$k] ?? '';
                }
                $grid[] = $dense;
            }
        }

        return $grid;
    }

    protected function excelRefToColIndex(string $cellRef, int $fallback): int
    {
        if (! preg_match('/^([A-Z]+)\d+$/i', $cellRef, $m)) {
            return $fallback;
        }
        $letters = strtoupper($m[1]);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    /**
     * @param  array<int, array<int, string>>  $grid
     * @return array{0: ?int, 1: array<string, int>, 2: string}
     */
    protected function detectHeaderRow(array $grid): array
    {
        $aliases = [
            'date' => ['date', 'fecha', 'invoice date', 'invoicedate', 'payment date', 'lastpaymentdate', 'last payment date', 'fecha pago'],
            'source' => ['source', 'origen', 'type', 'tipo'],
            'status' => ['status', 'estado'],
            'contact' => ['contact', 'contactname', 'contact name', 'contacto', 'alumna', 'estudiante', 'customer', 'cliente', 'to', 'from'],
            'description' => ['description', 'descripcion', 'descripción', 'detalle', 'concepto', 'memo'],
            'reference' => ['reference', 'referencia', 'ref', 'cedula', 'cédula', 'identificacion', 'identificación', 'accountnumber', 'account number', 'comprobante'],
            'invoice_number' => ['invoice number', 'invoicenumber', 'invoice', 'factura', 'numero factura', 'n factura'],
            'account' => ['account', 'cuenta', 'bank account', 'payment method', 'metodo', 'método'],
            'debit' => ['debit', 'debito', 'débito', 'debit (crc)', 'debit (usd)', 'debe'],
            'credit' => ['credit', 'credito', 'crédito', 'credit (crc)', 'credit (usd)', 'haber'],
            'amount_paid' => ['amountpaid', 'amount paid', 'paid', 'monto pagado', 'pagado'],
            'gross' => ['gross', 'amount', 'monto', 'total', 'net', 'importe', 'gross (crc)'],
        ];

        $limit = min(25, count($grid));
        for ($r = 0; $r < $limit; $r++) {
            $map = [];
            foreach ($grid[$r] as $colIdx => $cellText) {
                $norm = $this->normalizeHeader($cellText);
                if ($norm === '') {
                    continue;
                }
                foreach ($aliases as $key => $names) {
                    if (isset($map[$key])) {
                        continue;
                    }
                    if (in_array($norm, $names, true)) {
                        $map[$key] = $colIdx;
                    }
                }
            }

            $hasAmountCol = isset($map['debit']) || isset($map['credit']) || isset($map['amount_paid']) || isset($map['gross']);
            $hasIdOrTextCol = isset($map['contact']) || isset($map['description']) || isset($map['reference']);

            if ($hasAmountCol && $hasIdOrTextCol) {
                $reportType = (isset($map['amount_paid']) || isset($map['status'])) && ! isset($map['debit'])
                    ? 'invoices'
                    : (isset($map['source']) || isset($map['debit']) || isset($map['credit']) ? 'account_transactions' : 'generic');

                return [$r, $map, $reportType];
            }
        }

        return [null, [], 'unknown'];
    }

    protected function extractPaymentAmount(array $row, array $colMap, string $reportType, string $sourceLower): float
    {
        if ($reportType === 'invoices') {
            $paid = $this->parseMoney($this->cell($row, $colMap['amount_paid'] ?? null));
            if ($paid > 0) {
                return $paid;
            }

            return $this->parseMoney($this->cell($row, $colMap['gross'] ?? null));
        }

        $debit = $this->parseMoney($this->cell($row, $colMap['debit'] ?? null));
        $credit = $this->parseMoney($this->cell($row, $colMap['credit'] ?? null));
        $gross = $this->parseMoney($this->cell($row, $colMap['gross'] ?? null));

        // En Xero Account Transactions, un cobro (Receivable Payment / Receive Money) entra como Debit en cuentas de Banco
        // y como Credit en cuentas de Ingresos / Accounts Receivable.
        if (preg_match('/(receivable payment|receive money|payment|cobro|pago|ingreso)/i', $sourceLower)) {
            if ($debit > 0) {
                return $debit;
            }
            if ($credit > 0) {
                return $credit;
            }

            return abs($gross);
        }

        if ($debit > 0 && $credit <= 0) {
            return $debit;
        }
        if ($credit > 0 && $debit <= 0) {
            return $credit;
        }

        return $gross > 0 ? $gross : max($debit, $credit);
    }

    protected function parseMoney(string $raw): float
    {
        $clean = trim($raw);
        if ($clean === '' || $clean === '-' || $clean === '—') {
            return 0.0;
        }

        $negative = str_starts_with($clean, '-') || (str_starts_with($clean, '(') && str_ends_with($clean, ')'));
        $clean = preg_replace('/[^\d.,]/', '', $clean) ?? '';
        if ($clean === '') {
            return 0.0;
        }

        // Determinar separador decimal (ej. 40,000.00 vs 40.000,00)
        if (str_contains($clean, ',') && str_contains($clean, '.')) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif (str_contains($clean, ',')) {
            $parts = explode(',', $clean);
            $last = end($parts);
            if (strlen((string) $last) === 2) {
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        }

        $val = round((float) $clean, 2);

        return $negative ? -$val : $val;
    }

    protected function parseXeroDate(string $raw): ?string
    {
        $clean = trim($raw);
        if ($clean === '') {
            return null;
        }

        // Serial numérico de fecha en Excel (ej. 46341)
        if (is_numeric($clean) && (float) $clean > 25000 && (float) $clean < 90000) {
            return Carbon::create(1899, 12, 30)->addDays((int) floor((float) $clean))->toDateString();
        }

        // Formatos comunes DD/MM/YYYY o DD-MM-YYYY
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})$/', $clean, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
            if ($year < 100) {
                $year += 2000;
            }
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        try {
            return Carbon::parse($clean)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{0: ?Student, 1: string}
     */
    protected function matchStudent(
        string $reference,
        string $contact,
        string $description,
        array $studentsByCleanId,
        array $studentsByCode,
        array $studentsByNormalizedName,
        $enrollmentsByCode
    ): array {
        $combined = trim($reference.' '.$contact.' '.$description);

        // 1. Código de matrícula (MAT-YYYY-NNNN)
        if (preg_match('/\b(MAT-\d{4}-\d+)\b/i', $combined, $m)) {
            $enr = $enrollmentsByCode->get(strtoupper($m[1]));
            if ($enr && $enr->student) {
                return [$enr->student, 'codigo_matricula'];
            }
        }

        // 2. Código de alumna (EST-YYYY-NNNN)
        if (preg_match('/\b(EST-\d{4}-\d+)\b/i', $combined, $m)) {
            $st = $studentsByCode[strtoupper($m[1])] ?? null;
            if ($st) {
                return [$st, 'codigo_alumna'];
            }
        }

        // 3. Cédula / DIMEX (con o sin guiones) en Reference, Contact o Description
        if (preg_match_all('/\b\d[\d\-\s]{6,15}\d\b/', $combined, $matches)) {
            foreach ($matches[0] as $candidate) {
                $digits = $this->digitsOnly($candidate);
                if (isset($studentsByCleanId[$digits])) {
                    return [$studentsByCleanId[$digits], 'cedula'];
                }
            }
        }

        // 4. Coincidencia exacta o contenida por nombre completo normalizado
        $normContact = $this->normalizeText($contact);
        $normCombined = $this->normalizeText($combined);

        if ($normContact !== '' && isset($studentsByNormalizedName[$normContact])) {
            return [$studentsByNormalizedName[$normContact], 'nombre_exacto'];
        }

        foreach ($studentsByNormalizedName as $normName => $student) {
            if (strlen($normName) >= 6 && str_contains($normCombined, $normName)) {
                return [$student, 'nombre_en_texto'];
            }
        }

        return [null, 'sin_coincidencia'];
    }

    protected function matchPayer(string $haystack, $payers, ?Student $matchedStudent): ?Payer
    {
        $normHaystack = $this->normalizeText($haystack);
        foreach ($payers as $payer) {
            $normPayer = $this->normalizeText($payer->full_name);
            if ($normPayer !== '' && str_contains($normHaystack, $normPayer)) {
                return $payer;
            }
            if (str_contains($normPayer, 'imas') && str_contains($normHaystack, 'imas')) {
                return $payer;
            }
        }

        return $matchedStudent?->sponsorPayer;
    }

    protected function detectPaymentMethod(string $account, string $haystack, ?Payer $payer): string
    {
        $text = $this->normalizeText($account.' '.$haystack);

        if ($payer && str_contains($this->normalizeText($payer->full_name), 'imas')) {
            return 'imas';
        }
        if (str_contains($text, 'sinpe')) {
            return 'sinpe_movil';
        }
        if (str_contains($text, 'efectivo') || str_contains($text, 'cash') || str_contains($text, 'caja chica')) {
            return 'efectivo';
        }
        if (str_contains($text, 'tarjeta') || str_contains($text, 'card') || str_contains($text, 'pos') || str_contains($text, 'datafono')) {
            return 'tarjeta';
        }

        return 'transferencia';
    }

    protected function buildExternalReference(
        string $date,
        float $amount,
        string $invoiceNumber,
        string $reference,
        string $contact,
        string $description
    ): string {
        $keyParts = [
            $date,
            number_format($amount, 2, '.', ''),
            $this->normalizeText($invoiceNumber),
            $this->normalizeText($reference),
            $this->normalizeText($contact !== '' ? $contact : $description),
        ];

        return 'XERO:'.substr(sha1(implode('|', $keyParts)), 0, 24);
    }

    protected function cell(array $row, ?int $idx): string
    {
        if ($idx === null) {
            return '';
        }

        return trim((string) ($row[$idx] ?? ''));
    }

    protected function normalizeHeader(string $text): string
    {
        $clean = mb_strtolower(trim($text));
        $clean = preg_replace('/\s+/', ' ', $clean) ?? $clean;

        return $clean;
    }

    protected function normalizeText(string $text): string
    {
        $ascii = Str::ascii(mb_strtolower(trim($text)));
        $ascii = preg_replace('/[^a-z0-9\s]/', ' ', $ascii) ?? $ascii;

        return trim((string) preg_replace('/\s+/', ' ', $ascii));
    }

    protected function digitsOnly(string $text): string
    {
        return preg_replace('/\D+/', '', $text) ?? '';
    }
}
