<p align="center">
  <img src="../public/images/logo-emgb-campus.png" alt="EMGB Campus" height="64">&nbsp;&nbsp;&nbsp;&nbsp;
  <img src="../public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="44">
</p>

# 01 — Manual Técnico de EMGB Campus (v3.0)
### Excelencia, Método, Gestión y Bienestar · Edición CeCap SURÍ (Costa Rica)
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados. Propiedad intelectual exclusiva de Soluciones EMGB, Ltda. Ver [`LICENSE`](../LICENSE).

---

## 1. Arquitectura General y Stack Tecnológico
**EMGB Campus** está diseñado como un monolito reactivo moderno de alta confiabilidad, seguridad reforzada y bajo costo operativo:

| Capa | Tecnología / Implementación |
|---|---|
| **Backend** | PHP 8.3 / 8.4 · Laravel 13 · Livewire 4 (`config/livewire.php` con `csp_safe = true`, cero JS inline) |
| **Base de Datos** | PostgreSQL 16 con extensiones `pgcrypto` (UUID y hash criptográfico) y `btree_gist` (anti-choques horarios a nivel de motor) |
| **Control de Acceso (RBAC)** | Spatie Laravel Permission · **8 roles** · **42 permisos granulares** (incluyendo `personal.attendance.record`, `personal.attendance.validate` y `graduacion.solvency_certificate.record`) · soporte de permisos personalizados por persona (`users.uses_custom_permissions`) y alcance por categoría académica (`user_academic_categories`) |
| **Autenticación Multifactor (MFA)** | TOTP RFC 6238 nativo ([`MfaService`](../app/Services/MfaService.php) · Google Authenticator / Microsoft Authenticator / Authy) con QR SVG y 8 códigos de respaldo de un solo uso · **parametrizable por rol y por usuario** por Super Admin y Dirección · **activo por defecto en los 6 roles internos operativos; desactivado por defecto en `super_admin` y `alumna`** |
| **Documentos PDF y QR** | `barryvdh/laravel-dompdf` · `bacon/bacon-qr-code` (SVG embebido en base64) · visor modal seguro (`?vista=html` / Blob y descarga directa `?descargar=1`) |
| **Excel Nativo (`.xlsx`)** | Escritor [`SimpleXlsxWriter`](../app/Services/SimpleXlsxWriter.php) y lector [`XeroImportService::readXlsxGrid`](../app/Services/XeroImportService.php) con `ZipArchive` + `SimpleXML` (sin dependencias externas pesadas) |
| **Frontend y PWA** | Tailwind CSS v4 (`@tailwindcss/vite`) · Vite 8 · `/manifest.webmanifest` dinámico · `/sw.js` con bypass nativo para `/pdf/*`, `/adjuntos/*`, `/finanzas/*`, `/imas/*` y `/livewire/*` · **100% responsivo para cualquier dispositivo (computadora, tablet o celular)** |
| **Pruebas Automatizadas** | Pest 4 (**17 suites** en BD aislada `cecap_testing`, 77+ casos) |

---

## 2. Integridad de Datos (Cero Borrado Físico y Append-Only)
1. **Nivel ORM (Eloquent):** Trait [`PreventsPhysicalDeletion`](../app/Models/Concerns/PreventsPhysicalDeletion.php) lanza `RuntimeException` ante cualquier `.delete()` o `.forceDelete()` en modelos operativos.
2. **Nivel Motor PostgreSQL:**
   - **Triggers `BEFORE DELETE`** (`cecap_forbid_physical_delete()`) en todas las tablas de negocio (incluyendo `imas_disbursements`, `imas_monthly_letters` y `staff_attendances`) bloquean incluso sentencias `DELETE` ejecutadas directamente en SQL.
   - **Triggers `BEFORE UPDATE OR DELETE`** (`cecap_forbid_append_only_mutation()`) garantizan inmutabilidad **append-only** en:
     - `audit_logs`
     - `financial_ledger_entries`
     - `student_lifecycle_events`
   - **Claves foráneas:** `ON DELETE RESTRICT`.
3. **Anti-Choque Horario Nativo:** Restricciones PostgreSQL `EXCLUDE USING gist` sobre `edition_schedules` impiden traslapes de aula o profesora en el mismo día, rango horario, turno y modalidad.

---

## 3. Modelo de Seguridad, Identidad, MFA y Políticas de Correo
1. **Dominio institucional obligatorio para personal interno:**
   - Regla [`InstitutionalEmailDomain`](../app/Rules/InstitutionalEmailDomain.php) parametrizada en `institution_settings.staff_email_domain` (defecto **`proyectosuri.org`**).
   - Obligatorio al registrar o editar colaboradores (`StaffPage`) y usuarios internos (`DirectionPage` con roles `direccion`, `coordinacion_academica`, `coordinador_categoria`, `secretaria`, `administracion_caja`, `profesora`).
   - Exentos: **`super_admin`** y **`alumna`**.
2. **Correo de recuperación (`recovery_email`):**
   - Columnas `users.recovery_email` y `staff_members.recovery_email`.
   - Capturable en Colaboradores (`/personal`), Usuarios (`/direccion`), Registro de Alumna (`/registro`) y **obligatorio en el primer ingreso** (`/cambiar-contrasena`) si el usuario aún no posee uno registrado (debe ser distinto al correo de acceso).
   - Habilitado en ambos métodos de **Recuperación Dual** (`/recuperar-contrasena`: enlace por correo y validación de identidad por cédula/DIMEX + teléfono con `RateLimiter`).
3. **Borrado de clave y asignación automática de clave temporal (`CeCap1234*`):**
   - Constante `GovernanceService::DEFAULT_TEMP_PASSWORD = 'CeCap1234*'`.
   - Permiso `security.passwords.reset` otorgado a **Super Admin**, **Dirección**, **Coordinadora Académica** y **Asistente Administrativo** (`secretaria`, `administracion_caja` o el usuario asignado en `institution_settings.administrative_assistant_user_id`).
   - Al ejecutarse (desde `/panel` o `/direccion`), invalida `remember_token`, establece `CeCap1234*`, marca `must_change_password = true` y registra evento en `audit_logs`.
   - **Protección de Super Admin:** ningún usuario sin rol `super_admin` puede editar, inactivar, restablecer clave ni forzar/restablecer MFA de un `super_admin`.
4. **Verificación en Dos Pasos (MFA / TOTP RFC 6238) Parametrizable:**
   - Implementación nativa sin dependencias externas en [`MfaService`](../app/Services/MfaService.php), [`EnsureMfaVerified`](../app/Http/Middleware/EnsureMfaVerified.php) y [`MfaController`](../app/Http/Controllers/MfaController.php) (`/mfa/configurar` y `/mfa/verificar`).
   - **Secreto cifrado (`Crypt`) + 8 códigos de respaldo** hasheados de un solo uso (`XXXX-XXXX`), compatibles con **Google Authenticator**, **Microsoft Authenticator** y **Authy**.
   - **Configuración por defecto:** habilitado globalmente para los **6 roles internos operativos** (`direccion`, `secretaria`, `administracion_caja`, `coordinacion_academica`, `coordinador_categoria`, `profesora`) y **desactivado por defecto para `super_admin` y `alumna`**.
   - **Parametrizable por Super Admin y Dirección:**
     - Global y por rol en **`/direccion` → Tab 5** (`institution_settings.mfa_enabled` y `mfa_required_roles`).
     - Individual por usuario en **`/direccion` → Tab 2** (`users.mfa_policy`: `heredar_rol` | `obligatorio` | `exento`) más botón **`Restablecer MFA`** auditado para cambios o extravío de teléfono.

---

## 4. Matriz de Roles y Permisos (8 Roles · 42 Permisos)

| Rol (`name`) | Etiqueta | Alcance Operativo Principal | MFA por Defecto | `security.passwords.reset` | `imas.view` / `imas.manage` | `graduacion.solvency_certificate.record` | `system.code.manage` |
|---|---|---|---|---|---|---|---|
| `super_admin` | Super Administrador | Control total del sistema, único habilitado para configuraciones críticas de código y gestión de otros `super_admin` | **No** *(activable solo por solicitud)* | Sí | Sí / Sí | Sí | **Sí (Exclusivo)** |
| `direccion` | Dirección / Administrador | Operación integral, autorizaciones de becas ≥ umbral y excepciones de solvencia, usuarios, MFA, configuración institucional | **Sí** | Sí | Sí / Sí | Sí | No |
| `secretaria` | Secretaría (Asist. Admin.) | Admisiones, matrícula presencial, revisión documental, Control IMAS, solvencia física en oficina, validación de asistencia docente, talleres y expedientes | **Sí** | Sí | Sí / Sí | Sí | No |
| `administracion_caja` | Administración / Caja (Asist. Admin.) | Planes de cobro, becas, caja, Xero, Control IMAS, solvencia física en oficina, morosidad, planilla/facturas electrónicas y validación de asistencia docente | **Sí** | Sí | Sí / Sí | Sí | No |
| `coordinacion_academica` | Coordinación Académica | Catálogo académico global, horarios anti-choque, seguimiento, graduación al culminar cursos, solvencia en oficina, talleres, Control IMAS completo y validación docente | **Sí** | Sí | Sí / Sí | Sí | No |
| `coordinador_categoria` | Coordinador de Área / Categoría | Gestión académica y seguimiento restringido a sus categorías en `user_academic_categories`, más registro de solvencia física entregada en oficina (`/graduacion`) | **Sí** | No | No / No | Sí | No |
| `profesora` | Profesora | Toma de lista **desde cualquier dispositivo (PC, tablet o celular)**, su propia asistencia docente, notas con rectificación auditada y Habilidades Blandas | **Sí** | No | No / No | No | No |
| `alumna` | Alumna | Portal estudiantil personal: matrículas, horarios, asistencia, notas, recibos, planilla PDF y certificados propios | **No** | No | No / No | No | No |

---

## 5. Servicios de Dominio (`app/Services/`)

| Servicio | Responsabilidad Principal |
|---|---|
| [`EnrollmentService`](../app/Services/EnrollmentService.php) | Preinscripción pública y presencial, validación de género y nivel educativo, lista de espera, confirmación (generando plan de cobros en Caja **únicamente si el módulo `finanzas` está activo**), rechazos auditados y reapertura |
| [`FinanceService`](../app/Services/FinanceService.php) | Planes de cobro (día vencimiento parametrizable), **recargo único de morosidad parametrizable** (`late_fee_percent`, defecto `10%`, `0%` desactiva mora), becas sin alterar monto bruto con umbral de Dirección (`scholarship_direction_approval_threshold`), prelación estricta (`1.º Matrícula → 2.º Mensualidad más antigua`), recibos `REC-YYYY-NNNNN` y reversos |
| [`XeroImportService`](../app/Services/XeroImportService.php) | Lectura nativa de reportes de **Xero** (`Account Transactions` y `Paid Invoices` en `.xlsx`/`.csv`), conciliación por código/cédula/nombre, asignación manual, detección de patrocinantes y bloqueo anti-duplicados por `payment_receipts.external_reference` |
| [`ImasService`](../app/Services/ImasService.php) | Control mensual por alumna patrocinada IMAS en **9 rubros** (`imas_disbursements`), matriz mensual, integración opcional con Caja, anulación auditada, cálculo real de asistencia mensual (regular + Habilidades Blandas) y registro/consecutivo de Cartas Mensuales (`imas_monthly_letters`) |
| [`GraduationService`](../app/Services/GraduationService.php) | Elegibilidad académica/solvencia **al culminar cada curso (no mensual)**, **Modo Solvencia Física en Oficina CeCap** cuando `finanzas` está desactivado (`recordOfficeSolvencyDelivery` con permiso `graduacion.solvency_certificate.record`), flujo 2 pasos (`borrador` → `emitido`), regla de **1 Acta por curso/cohorte** y **1 Asiento único por alumna**, cálculo automático de **Excelencia Académica** y elegibilidad de **Carta de Habilidades Blandas** |
| [`MfaService`](../app/Services/MfaService.php) | Generación y cifrado de secreto TOTP RFC 6238, código QR SVG, verificación con ventana ±30s, 8 códigos de respaldo de un solo uso, evaluación por rol/usuario (`userRequiresMfa`) y restablecimiento auditado (`resetUserMfa`) |
| [`AttendanceReportService`](../app/Services/AttendanceReportService.php) | Consultas y agregaciones de asistencia por curso, cohorte, materia, alumna y rango de fechas con exportación Excel |
| [`ScheduleConflictService`](../app/Services/ScheduleConflictService.php) | Validación previa de conflictos de aula y profesora por día, horario, turno y modalidad |
| [`StaffPayrollService`](../app/Services/StaffPayrollService.php) | Cálculos legales Costa Rica: Planilla Laboral (CCSS 10.67%, BP 1%, Renta, Aguinaldo, Vacaciones) vs **Servicios Profesionales** (**tarifas parametrizables por hora de clase técnica y tarifa única de Habilidades Blandas**, cálculo automático desde asistencias docentes validadas `staff_attendances`, y **anexo obligatorio de Factura Electrónica CR en PDF/XML Hacienda** con validación de estructura/total y bloqueo anti-duplicados por clave 50d `506...`, consecutivo y SHA-256 — sin emitir recibo institucional) |
| [`AttachmentService`](../app/Services/AttachmentService.php) | Almacenamiento privado en `storage/app/private/attachments` (PDF, imágenes y XML Hacienda CR), huella SHA-256, versionado y archivado lógico |
| [`GovernanceService`](../app/Services/GovernanceService.php) | Guardas de roles críticos, clonación segura de permisos, política de dominio `@proyectosuri.org` y reseteo de clave a `CeCap1234*` |
| [`SimpleXlsxWriter`](../app/Services/SimpleXlsxWriter.php) | Generador nativo de libros Excel `.xlsx` multi-hoja (Asistencias, Habilidades Blandas, Pagadores/Patrocinantes y Control IMAS) |
| [`ManualExportService`](../app/Services/ManualExportService.php) | Exportación de los 10 manuales EMGB Campus v3.0 a PDF membretado, Word editable (`.docx`) nativo OOXML y paquete `.zip` |
| [`AuditService`](../app/Services/AuditService.php) | Bitácora centralizada inmutable en `audit_logs` |

---

## 6. Resolución Dinámica de Firmantes y Formatos de Impresión PDF
Implementado en [`InstitutionSetting`](../app/Models/InstitutionSetting.php) y [`DocumentPdfController`](../app/Http/Controllers/DocumentPdfController.php):

- **Directora** (`resolveDirectorSignatory()`): `director_user_id` → `director_name` → primer usuario activo rol `direccion`.
- **Coordinadora Académica** (`resolveAcademicCoordinatorSignatory()`): `academic_coordinator_user_id` → `academic_coordinator_name` → primer usuario activo rol `coordinacion_academica`.
- **Asistente Administrativo** (`resolveAdministrativeAssistantSignatory()`): `administrative_assistant_user_id` → `administrative_assistant_name` → primer usuario activo rol `secretaria` / `administracion_caja`.
- **Coordinadora del Curso** (`resolveCoordinatorSignatory($course)`): `courses.coordinator_user_id` → `courses.coordinator_name` → coordinadora de la categoría → respaldo a Coordinadora Académica.

| Documento PDF / Respaldo | Ruta | Firmantes / Regla | Formato y Momento de Emisión |
|---|---|---|---|
| **Planilla de Inscripción** | `/pdf/planilla/{enrollment}` y `/inscripcion/planilla/{enrollment}` | Alumna / Secretaría | Carta Vertical |
| **Recibo de Caja** | `/pdf/recibo/{receipt}` | Cajera / Administración | Carta Vertical |
| **Carta Mensual de Asistencia IMAS** (Individual y Lote Mes) | `/pdf/imas/carta-asistencia/{student}` y `/pdf/imas/cartas-mes` | **1 firma seleccionable:** Directora, Coordinadora Académica o Asistente Administrativo | Carta Vertical (**1 hoja exacta por alumna · emisión mensual**) |
| **Carta de Habilidades Blandas** (Individual y Lote por Curso) | `/pdf/habilidades-blandas/{student}` y `/pdf/habilidades-blandas-curso/{edition}` | **Directora + Coordinadora Académica** (2 firmas fijas) | Carta Vertical (**1 hoja exacta por alumna · al culminar el curso**) |
| **Acta Oficial del Curso** | `/pdf/acta-grado/{graduation}` | Directora + Coordinadora del Curso / Área | Carta Vertical (**al culminar cada curso, NO mensual**) |
| **Diploma de Egreso QR** | `/pdf/diploma/{graduation}` | Directora + Coordinadora del Curso / Área | Carta Horizontal (**1 hoja por alumna · al culminar el curso**) |
| **Diploma de Excelencia Académica** | `/pdf/diploma-excelencia/{graduation}` | Directora + Coordinadora del Curso / Área | Carta Horizontal colores SURÍ (**1 hoja · al culminar el curso**) |
| **Diplomas del Curso (Lote PDF)** | `/pdf/diplomas-curso/{graduation}` | Directora + Coordinadora del Curso / Área | Carta Horizontal (**1 hoja exacta por diploma · al culminar el curso**) |
| **Contrato / Planilla vs Servicios Profesionales CR** | `/pdf/contrato/{contract}` · `/pdf/comprobante-personal/{payment}` (solo Planilla) | Planilla emite Comprobante PDF; **Servicios Profesionales anexa y valida la Factura Electrónica CR emitida por la profesora (sin generar recibo)** | Carta Vertical / PDF+XML Hacienda CR |

---

## 7. Exportaciones Oficiales Excel (`.xlsx`) y CSV
- `/seguimiento/asistencias/excel` — Resumen y detalle por fecha de asistencia regular.
- `/seguimiento/habilidades-blandas/excel` — Asistencia semanal y talleres acreditados.
- `/finanzas/pagadores/excel` — Reporte de 3 hojas de Pagadores/Patrocinantes (general o individual).
- `/imas/exportar/excel` — Reporte de 3 hojas de Control IMAS (`Matriz Mensual IMAS`, `Detalle de Abonos`, `Resumen por Rubro`), general del mes o individual por alumna (`?student_id=`).
- `/direccion/exportar/{type}` — Exportaciones CSV UTF-8 BOM (Alumnas, Matrículas, Recibos, Pagos de Personal y Auditoría).

---

## 8. Suite de Pruebas Automatizadas
Ejecución sobre la base de datos aislada `cecap_testing` (`phpunit.xml`):
```bash
php artisan test
```
Cubre **17 suites** garantizando cero regresiones en seguridad, **MFA parametrizable por rol/usuario**, integridad PostgreSQL, académico, admisiones, seguimiento, finanzas/Xero, Control IMAS, **graduación al culminar cursos (incluyendo Modo Solvencia en Oficina cuando Finanzas está apagado)**, personal CR (tarifas parametrizables, asistencia docente validada y validación anti-duplicados de Factura Electrónica CR), manuales exportables y panel interactivo.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
