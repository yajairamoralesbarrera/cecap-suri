<p align="center">
  <img src="../../public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="40">
</p>

# Manual de Usuario 03 — Administración, Caja e Importación desde Xero
### SIGECAP · Sistema Integral de Gestión Educativa y Capacitación (Edición CeCap SURÍ)
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

---

## 1. Caja y Abonos (`/finanzas` → `Caja y Abonos`)
1. Seleccione la **Alumna** (el sistema aplica automáticamente cualquier recargo único de mora vencida y precarga el patrocinante si tiene **IMAS**).
2. **Orden estricto de prelación de pagos:**
   - **1.º Matrícula completa.**
   - **2.º Mensualidad más antigua** (por fecha de vencimiento y número de cuota).
   - Use el campo **Monto Total a Abonar** + botón **`Distribuir por Prelación`** para repartir automáticamente cualquier abono parcial o total sin errores.
3. Seleccione método de pago (`SINPE Móvil`, `Efectivo`, `Transferencia`, `Tarjeta`, `IMAS`), número de referencia y pulse **`Emitir Recibo`**.
4. Se genera el recibo oficial **`REC-YYYY-NNNNN`** en PDF listo para ver, imprimir o descargar.

## 2. Importar Informe de Pagos desde Xero (`/finanzas` → `Importar Xero`)
Permite actualizar **Finanzas y Caja** directamente con los reportes del sistema contable **Xero**, sin digitar pagos uno por uno:
1. **En Xero, exportar el reporte:**
   - **Recomendado:** `Accounting → Reports → Account Transactions` (seleccionando las cuentas de Banco / SINPE / Caja o Ingresos por matrículas y el rango de fechas) → **`Export → Excel (.xlsx)`** o **`CSV`**.
   - **Alternativa:** `Business → Invoices → Paid → Export` (o `Receivable Invoice Summary`).
2. **Paso 1 en SIGECAP:** suba el archivo `.xlsx` o `.csv` y pulse **`Analizar y Ver Vista Previa`**.
   - El sistema ignora automáticamente egresos (`Spend Money` / `Payable Payment`) y filas de totales.
   - Empareja cada pago con su alumna por código de matrícula, cédula o nombre, y detecta si es aporte de patrocinante (ej. **IMAS**).
   - **Protección anti-duplicados:** toda transacción ya importada antes aparece marcada como **`Duplicado`** y se omite automáticamente.
   - Si algún pago vino sin identificar desde Xero (`Asignar alumna`), elija la alumna directamente en el selector de esa fila.
3. **Paso 2:** revise el resumen de montos y pulse **`Confirmar e Importar Pagos Conciliados`**. Se emitirán los recibos `REC-YYYY-NNNNN` aplicando automáticamente la prelación **Matrícula → Mensualidad más antigua**.
4. **Frecuencia recomendada:** ideal **1 vez al día al cierre**; mínimo **2 veces por semana** y siempre el **día 15 al cierre** (antes de morosidad) y **antes de emitir Actas de Graduación**.

## 3. Becas y Umbral de Dirección (`/finanzas` → `Becas`)
- Las becas (por `%` o monto fijo) **nunca alteran el Monto Bruto**; registran el descuento en `Beca` y recalculan el `Saldo`.
- Si la beca es **menor al umbral configurado** (defecto `< 80%`), se aplica de inmediato.
- Si es **mayor o igual al umbral** (defecto `≥ 80%`), queda como **`Pendiente de Autorización de Dirección`** hasta que Dirección la apruebe o rechace inline.

## 4. Pagadores / Patrocinantes y Reporte Excel (`/finanzas` → `Pagadores / Patrocinantes`)
- Administre patrocinantes institucionales (incluyendo **IMAS** activo por defecto), empresas o terceros.
- Pulse **`Exportar Excel General`** o **`Excel`** en un patrocinante específico para descargar un libro `.xlsx` profesional de **3 hojas**:
  1. `Resumen Patrocinantes`
  2. `Alumnas y Becas`
  3. `Recibos y Aportes`

## 5. Recibos, Reversos y Morosidad (`/finanzas` → `Recibos y Reversos` / `Morosidad`)
- **Reverso auditado:** los recibos nunca se eliminan físicamente. Use **`Reversar`** inline indicando el motivo formal → el recibo queda en historial como `REVERSADO` y se restituye el saldo al cargo original.
- **Morosidad parametrizable:** las mensualidades vencen el día configurado (defecto **día 15**) y aplican un recargo parametrizable (defecto **10%**) **una sola vez sobre mes vencido**, nunca de forma acumulativa ni sobre la matrícula.

## 6. Control Mensual IMAS y Cartas Mensuales de Asistencia (`/imas`)
Módulo dedicado para controlar mensualmente, por alumna patrocinada por el **IMAS**, todos los depósitos que el IMAS acredita en la cuenta bancaria de CeCap SURÍ y emitir la carta mensual de asistencia:
1. **Matriz Mensual por Alumna (`Matriz Mensual por Alumna`):**
   - Seleccione **Mes**, **Año**, y opcionalmente filtre por **Curso** o busque por nombre/cédula.
   - Muestra en columnas los **9 rubros oficiales**: **Matrícula**, **Mensualidades**, **Seminarios**, **Talleres**, **Equipos**, **Materiales**, **Seguro de Accidentes**, **Graduación** y **Otros**, junto con los totales abonados, montos pendientes por recibir y el `%` de asistencia del mes.
   - Si una alumna aún no tiene patrocinador IMAS asignado, puede vincularla directamente desde el selector superior **`+ Vincular alumna al control IMAS...`**.
   - Pulse **`Descargar Excel Mensual (.xlsx)`** para obtener el reporte consolidado de 3 hojas (`Matriz Mensual IMAS`, `Detalle de Abonos` y `Resumen por Rubro`).
2. **Registrar Abonos IMAS (`+ Registrar Abono IMAS (9 Rubros)`):**
   - Seleccione la alumna, curso asociado, fecha de depósito, referencia bancaria / oficio IMAS y estado (`Abonado en cuenta SURÍ`, `Aprobado / Pendiente de abono` o `Abono parcial`).
   - Ingrese montos en uno o varios de los **9 rubros** a la vez (si usa **Otros**, el detalle del concepto es obligatorio).
   - **Integración opcional con Finanzas y Caja:** si marca la casilla **`Aplicar Matrícula y Mensualidades en Finanzas y Caja`**, SIGECAP emite automáticamente el recibo de Caja rebajando los cargos pendientes de la alumna. Déjela desmarcada si ese depósito ya se importó desde Xero.
3. **Historial y Anulación Auditada (`Historial de Abonos`):**
   - Permite filtrar por rubro y estado. Bajo la política de cero borrado físico, un error solo se corrige mediante **`Anular`** con motivo obligatorio.
4. **Cartas Mensuales de Asistencia IMAS (`Cartas Mensuales de Asistencia IMAS`):**
   - Calcula automáticamente el nivel real de asistencia de cada alumna IMAS para el mes seleccionado (sesiones totales, presentes, tardías, justificadas, ausentes, `%` del mes y sesiones de Habilidades Blandas).
   - Seleccione en **`Firmante Carta IMAS`** quién firma la constancia: **Directora**, **Coordinadora Académica** o **Asistente Administrativo** (configurable por usuario o nombre en `Dirección → Configuración Institucional`).
   - Permite agregar observaciones institucionales (`Obs.`), marcar la entrega mensual (`Entregada`), ver o **`Descargar PDF`** individual **por alumna** (y descargar su **`Excel`** individual), o descargar **`Descargar Lote Completo del Mes (PDF)`** con **1 hoja tamaño Carta por alumna**.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
