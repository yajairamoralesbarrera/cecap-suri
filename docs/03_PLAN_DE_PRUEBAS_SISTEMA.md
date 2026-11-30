<p align="center">
  <img src="../public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="44">
</p>

# 03 — Plan de Pruebas y Matriz de Verificación de SIGECAP (v3.0)
### Sistema Integral de Gestión Educativa y Capacitación · Edición CeCap SURÍ
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

---

## 1. Cobertura de Pruebas Automatizadas (Pest 4 — BD `cecap_testing`)
Ejecutar con `./vendor/bin/pest`:

| Suite (`tests/Feature/`) | Cobertura Verificada |
|---|---|
| `GovernanceAndSecurityTest` | Arranque limpio, 8 roles, `must_change_password`, recuperación dual, edición de usuarios, clonación segura y guardas `super_admin` |
| `NoPhysicalDeletionAndAppendOnlyTest` | Bloqueo Eloquent (`PreventsPhysicalDeletion`) y triggers PostgreSQL `BEFORE DELETE` / `BEFORE UPDATE` |
| `AcademicAndScheduleConflictTest` | Cursos Cortos/Programas/Técnicos, edición inline, duplicación incremental, cierre con correo, horarios anti-choque GiST |
| `AdmissionsOnlineAndPresencialTest` | Género configurable, nivel mínimo, lista de espera en línea/presencial, retomar adjuntos, rechazos/reapertura y directorio confirmado |
| `AdmissionsSponsorAndScholarshipTest` | Asignación y sincronización de patrocinante (IMAS) y `%` de beca desde Admisiones hacia Finanzas |
| `AttendanceQueryTest` | Registro versionado de asistencia por materia y consultas/filtros por curso y alumna |
| `EvaluationsAndBatchGradesTest` | Configuración de evaluaciones (tope 100%), calificación masiva y rectificación inline versionada |
| `SoftSkillsWeeklyAttendanceAndWorkshopsTest` | Control semanal transversal de Habilidades Blandas y talleres institucionales |
| `FinanceCashierAndScholarshipApprovalTest` | Cambio limpio de alumna en Caja, umbral parametrizable de beca (Dirección), Excel 3 hojas de Pagadores, morosidad única (día 15 / 10%) y prelación estricta Matrícula → Mensualidad más antigua |
| `XeroPaymentImportTest` | Lectura de reportes Xero `.csv` (`Account Transactions`) y `.xlsx` (`Paid Invoices`), conciliación automática/manual, prelación estricta y bloqueo anti-duplicados |
| `ImasControlModuleTest` | Control RBAC en `/imas`, registro multi-rubro mensual (9 rubros incluyendo Otros con detalle obligatorio), matriz por alumna, integración opcional con Finanzas y Caja, anulación auditada sin borrado físico, Cartas Mensuales de Asistencia IMAS (individual + lote PDF 1 hoja/alumna) y exportación Excel `.xlsx` |
| `GraduationRosterAndConsecutivesTest` | Consecutivos históricos, flujo 2 pasos (borrador → envío definitivo), 1 Acta por curso, Diploma de Excelencia SURÍ, plantillas por curso, **Diplomas del Curso PDF** (lote), **Carta de Habilidades Blandas** (mínimo parametrizable, firmas Directora + Coordinadora Académica y lote por curso) |
| `PanelMetricDrilldownTest` | 8 tarjetas KPI clicables en `/panel` con detalle en vivo por módulo y control de permisos |
| `TrackingFinanceGraduationAndStaffCrTest` | Integración transversal Finanzas/Becas/Recibos/Reversos, Personal CR (Planilla vs Servicios Profesionales 50 dígitos), PWA manifest/SW y CSV UTF-8 BOM |

---

## 2. Criterios de Aceptación para Salida a Producción
- 100% de suites Pest en verde (`0` fallos).
- `npm run build` sin errores y activos compilados en `public/build`.
- Todas las migraciones aplicadas sin pérdida de datos (`php artisan migrate:status`).
- Validación de impresión en 1 hoja exacta por alumna en **Diplomas del Curso PDF** (carta horizontal), **Cartas de Habilidades Blandas PDF** (carta vertical) y **Cartas Mensuales de Asistencia IMAS PDF** (carta vertical).
- Verificación pública QR (`/verificar/{token}`) accesible vía HTTPS en producción.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
