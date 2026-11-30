<p align="center">
  <img src="../public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="44">
</p>

# 01 — Manual Técnico de SIGECAP (v3.0)
### Sistema Integral de Gestión Educativa y Capacitación · Edición CeCap SURÍ
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados. Propiedad intelectual exclusiva de Soluciones EMGB, Ltda.

---

## 1. Arquitectura General
**SIGECAP** está construido bajo un monolito reactivo moderno de alto rendimiento y bajo costo operativo:
- **Backend:** Laravel 13 (PHP 8.3 / 8.4) + Livewire 4 (`config/livewire.php` con `csp_safe = true`).
- **Base de Datos:** PostgreSQL 16 con extensiones `pgcrypto` (UUID y criptografía) y `btree_gist` (restricciones de exclusión horaria a nivel de motor).
- **Autorización:** Spatie Laravel Permission con 8 roles institucionales, permisos directos por usuario (`users.uses_custom_permissions`) y alcance territorial/académico por categoría (`user_academic_categories`).
- **Generación Documental:**
  - **PDF:** `barryvdh/laravel-dompdf` + `bacon/bacon-qr-code` (SVG embebido en base64) + visor modal seguro (`?vista=html` / Blob).
  - **Excel (`.xlsx`):** Escritor (`SimpleXlsxWriter`) y lector (`XeroImportService::readXlsxGrid`) nativos en PHP con `ZipArchive` + `SimpleXML` (sin dependencias pesadas).
- **PWA Universal:** `/manifest.webmanifest` dinámico (desde `institution_settings`) y `/sw.js` con bypass nativo para `/pdf/*`, `/adjuntos/*`, `/finanzas/*`, `/livewire/*` y rutas transaccionales.

---

## 2. Integridad de Datos (Cero Borrado Físico y Append-Only)
1. **Nivel ORM:** Trait [`PreventsPhysicalDeletion`](../app/Models/Concerns/PreventsPhysicalDeletion.php) impide `.delete()` y `.forceDelete()` en modelos de negocio.
2. **Nivel Base de Datos (PostgreSQL):**
   - Triggers `BEFORE DELETE` en tablas operativas bloquean incluso sentencias `DELETE` directas en SQL.
   - Triggers `BEFORE UPDATE OR DELETE` en tablas de auditoría y contabilidad (`audit_logs`, `financial_ledger_entries`, `student_lifecycle_events`) garantizan inmutabilidad **append-only**.
   - Claves foráneas `ON DELETE RESTRICT`.
3. **Control de Choques Horarios:** Restricciones `EXCLUDE USING gist` en `edition_schedules` impiden traslapes de aula o profesora en el mismo día/rango horario directamente en PostgreSQL.

---

## 3. Servicios de Dominio Principales (`app/Services/`)
| Servicio | Responsabilidad |
|---|---|
| `EnrollmentService` | Preinscripción pública/presencial, validación de género y nivel educativo, lista de espera, confirmación con plan de cobros, rechazos auditados y reapertura |
| `FinanceService` | Planes de cobro (día de vencimiento parametrizable), recargo único de morosidad (`late_fee_percent`), becas con umbral de Dirección (`scholarship_direction_approval_threshold`), distribución por prelación (`1.º Matrícula → 2.º Mensualidad más antigua`), recibos `REC-YYYY-NNNNN` y reversos |
| `XeroImportService` | Lectura de reportes nativos de **Xero** (`Account Transactions` y `Paid Invoices` en `.xlsx`/`.csv`), conciliación por matrícula/cédula/nombre, detección de patrocinantes/método y protección anti-duplicados por `payment_receipts.external_reference` |
| `ImasService` | Control mensual de abonos **IMAS** a cuenta SURÍ por alumna en **9 rubros** (`imas_disbursements`), integración opcional a Caja, matriz mensual, cálculo de asistencia mensual y emisión/trazabilidad de Cartas Mensuales de Asistencia (`imas_monthly_letters`) |
| `GraduationService` | Elegibilidad académica y financiera, flujo en 2 pasos (`borrador` → `emitido`), regla estricta de **1 Acta por cohorte** y **1 Asiento único por alumna**, cálculo automático de **Excelencia Académica** (`is_academic_excellence`) y elegibilidad para **Carta de Habilidades Blandas** (`soft_skills_min_attendance_percent`) |
| `StaffPayrollService` | Cálculos legales Costa Rica: Planilla Laboral (CCSS 10.67%, BP 1%, Renta, Aguinaldo y Vacaciones) vs Servicios Profesionales (clave Hacienda 50 dígitos + IVA) |
| `AttachmentService` | Almacenamiento privado en `storage/app/private/attachments`, huella SHA-256, versionado y archivado lógico |
| `GovernanceService` | Reglas de asignación de roles críticos, clonación segura de permisos y vinculación usuario-colaborador |
| `AuditService` | Registro centralizado inmutable de eventos en `audit_logs` |

---

## 4. Resolución Dinámica de Firmantes Oficiales
Implementado en `InstitutionSetting`:
- **Directora** (`resolveDirectorSignatory()`): `director_user_id` → nombre manual `director_name` → primer usuario activo con rol `direccion`.
- **Coordinadora Académica** (`resolveAcademicCoordinatorSignatory()`): `academic_coordinator_user_id` → `academic_coordinator_name` → primer usuario activo con rol `coordinacion_academica`.
- **Coordinadora del Curso** (`resolveCoordinatorSignatory($course)`): `courses.coordinator_user_id` → `courses.coordinator_name` → coordinadora asignada a la categoría (`academic_category_user`) → respaldo a Coordinadora Académica.

| Documento PDF | Firmante 1 | Firmante 2 | Formato de Impresión |
|---|---|---|---|
| **Acta Oficial del Curso** | Directora | Coordinadora del Curso / Área | Carta Vertical (consolidado) |
| **Diploma de Egreso QR** | Directora | Coordinadora del Curso / Área | Carta Horizontal (1 hoja / alumna) |
| **Diploma de Excelencia Académica** | Directora | Coordinadora del Curso / Área | Carta Horizontal colores SURÍ (1 hoja / alumna) |
| **Diplomas del Curso (Lote PDF)** | Directora | Coordinadora del Curso / Área | Carta Horizontal (**1 hoja exacta por diploma**) |
| **Carta de Habilidades Blandas** (individual y lote por curso) | Directora | Coordinadora Académica | Carta Vertical (**1 hoja por alumna**) |
| **Carta Mensual de Asistencia IMAS** (individual y lote del mes) | Seleccionable: Directora, Coordinadora Académica o Asistente Administrativo | *(1 firma seleccionable)* | Carta Vertical (**1 hoja por alumna**) |

---

## 5. Pruebas Automatizadas
Suite **Pest 4** ejecutada exclusivamente sobre la BD aislada `cecap_testing` (`phpunit.xml`):
- 14 suites en `tests/Feature/` cubriendo gobernanza, seguridad, sin borrado físico, académico/GiST, admisiones/patrocinantes, asistencia, evaluaciones/rectificaciones, habilidades blandas, finanzas/becas/morosidad/prelación, **importación Xero**, **Control IMAS y Cartas Mensuales**, graduación/excelencia/lotes PDF, personal CR y panel interactivo.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
