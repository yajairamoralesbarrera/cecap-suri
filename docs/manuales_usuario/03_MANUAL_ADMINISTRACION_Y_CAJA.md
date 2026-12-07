<p align="center">
  <img src="../../public/images/logo-sigecap.png" alt="SIGECAP" height="58">&nbsp;&nbsp;&nbsp;&nbsp;
  <img src="../../public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="40">
</p>

# Manual de Rol 03 — Administración, Caja, Xero e IMAS
### SIGECAP · Sistema Integral de Gestión Educativa y Capacitación (Edición CeCap SURÍ v3.0)
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

---

## 1. Acceso, MFA (2FA), Correo Institucional y Soporte de Claves (`CeCap1234*`)
- Ingrese en `/login` con su correo institucional **`@proyectosuri.org`**. En su primer ingreso registre su **correo de recuperación** personal en `/cambiar-contrasena` y configure su **Verificación en Dos Pasos (MFA)** escaneando el código QR con Google Authenticator, Microsoft Authenticator o Authy (guarde sus 8 códigos de respaldo).
- Como **Administración / Asistente Administrativo**, dispone en **`/panel`** de la herramienta para **borrar la clave de cualquier usuario** (no `super_admin`) y asignar automáticamente la clave temporal **`CeCap1234*`**.
- **Solvencia Física en Oficina (`/graduacion`):** si Dirección apaga temporalmente el módulo Finanzas y Caja, el Asistente Administrativo puede registrar en `/graduacion` (**`Marcar Solvencia Entregada`**) la recepción de la constancia física de solvencia de las alumnas candidatas a graduación.

---

## 2. Caja y Abonos con Prelación Estricta (`/finanzas` → `Caja y Abonos`)
1. Seleccione la **Alumna** (el sistema aplica automáticamente cualquier recargo único por mora vencida y precarga el patrocinante si cuenta con **IMAS**).
2. **Orden obligatorio de prelación:**
   - **1.º Matrícula completa.**
   - **2.º Mensualidad más antigua** (por fecha de vencimiento y cuota).
   - Ingrese el **Monto Total a Abonar** y pulse **`Distribuir por Prelación`** para repartir cualquier pago total o parcial sin errores.
3. Elija el método de pago (`SINPE Móvil`, `Efectivo`, `Transferencia`, `Tarjeta`, `IMAS`), ingrese la referencia bancaria y pulse **`Emitir Recibo`** (`REC-YYYY-NNNNN` en PDF).

---

## 3. Importar Informe de Pagos desde Xero (`/finanzas` → `Importar Xero`)
1. **Exportar en Xero:**
   - **Recomendado:** `Accounting → Reports → Account Transactions` (cuentas de Banco / SINPE / Caja o Ingresos) → **`Export → Excel (.xlsx)`** o **`CSV`**.
   - **Alternativa:** `Business → Invoices → Paid → Export` (o `Receivable Invoice Summary`).
2. **Paso 1 (Vista Previa):** suba el archivo `.xlsx` o `.csv` y pulse **`Analizar y Ver Vista Previa`**.
   - Ignora egresos (`Spend Money` / `Payable Payment`) y filas de totales.
   - Concilia automáticamente por código de matrícula, cédula o nombre; para pagos sin identificar use el selector **`Asignar alumna`**.
   - **Anti-duplicados:** pagos ya importados aparecen marcados como **`Duplicado`** y se omiten automáticamente.
3. **Paso 2 (Confirmación):** pulse **`Confirmar e Importar Pagos Conciliados`** para emitir recibos `REC-YYYY-NNNNN` con prelación estricta.
4. **Frecuencia recomendada:** ideal diario al cierre; mínimo 2 veces por semana, obligatorio el **día 15 al cierre** y **antes de emitir Actas de Graduación**.

---

## 4. Becas, Pagadores, Morosidad y Reversos (`/finanzas`)
- **Becas:** nunca alteran el Monto Bruto. Si la beca es `≥ umbral de Dirección` (defecto `80%`), queda **`Pendiente de Autorización de Dirección`**.
- **Pagadores / Patrocinantes:** administre IMAS, empresas y terceros; descargue el **Excel de 3 hojas** (`Resumen Patrocinantes`, `Alumnas y Becas`, `Recibos y Aportes`).
- **Morosidad (porcentaje parametrizable):** vencimiento parametrizable (defecto **día 15**) con recargo único de morosidad **parametrizable desde Dirección (defecto `10%`, editable de `0%` a `100%`)** sobre mes vencido (nunca acumulativo ni sobre matrícula).
- **Reversos auditados:** cero borrado físico — use **`Reversar`** indicando motivo para anular un recibo y restituir el saldo al cargo.

---

## 5. Control Mensual IMAS y Cartas de Asistencia (`/imas`)
1. **Matriz Mensual por Alumna:** seleccione Mes, Año y Curso para revisar el consolidado de las alumnas patrocinadas por el **IMAS** en los **9 rubros**:
   - *Matrícula, Mensualidades, Seminarios, Talleres, Equipos, Materiales, Seguro de Accidentes, Graduación y Otros (detalle obligatorio).*
2. **Registrar Abonos IMAS (Multi-Rubro):** registre en un solo paso uno o varios rubros de una transferencia bancaria IMAS.
   - Marque **`Aplicar Matrícula y Mensualidades en Finanzas y Caja`** únicamente si desea generar el recibo de Caja automáticamente; déjela desmarcada si ya importó ese abono desde Xero.
3. **Historial y Anulación Auditada:** corrija cualquier error mediante **`Anular`** con motivo obligatorio (sin borrado físico).
4. **Reportes Excel (`.xlsx`):** descargue el **`Descargar Excel Mensual (.xlsx)`** consolidado (3 hojas) o el botón **`Excel`** individual en la fila de cada alumna.
5. **Cartas Mensuales de Asistencia IMAS:** elija el firmante (**Directora**, **Coordinadora Académica** o **Asistente Administrativo**) y descargue la carta individual por alumna (**`Descargar PDF`**) o el **`Descargar Lote Completo del Mes (PDF)`** (1 hoja Carta por alumna).

---

## 6. Pagos de Colaboradores, Asistencia Docente y Facturas Electrónicas CR (`/personal`)
- **Validación de Asistencia Docente (`Asistencia Docente`):** valide o rechace las asistencias de profesoras (clases técnicas por hora y sesiones de Habilidades Blandas a tarifa única) antes de liquidar el pago.
- **Planilla Laboral CR:** calcula automáticamente **CCSS (10.67%)**, **Banco Popular (1%)**, **Impuesto sobre la Renta**, provisiones de **Aguinaldo** y **Vacaciones**, y emite el **Comprobante PDF**.
- **Servicios Profesionales CR (Factura Electrónica Adjunta — Sin Recibo):**
  1. Pulse **`Cargar Asistencias Validadas`** para calcular automáticamente `horas técnicas × tarifa/hora` + `sesiones Habilidades Blandas × tarifa única` (tarifas parametrizables en Dirección o por contrato).
  2. **Anexe la Factura Electrónica CR emitida por la profesora (PDF y/o XML de Hacienda)** en lugar de generar recibo.
  3. El sistema valida automáticamente la clave numérica de **50 dígitos (`506...`)**, el XML oficial y el `TotalComprobante`, y **bloquea facturas repetidas** (por clave, consecutivo o archivo SHA-256).

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
