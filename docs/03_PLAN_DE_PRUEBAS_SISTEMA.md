<p align="center">
  <img src="../public/images/logo-emgb-campus.png" alt="EMGB Campus" height="64">&nbsp;&nbsp;&nbsp;&nbsp;
  <img src="../public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="44">
</p>

# 03 — Plan de Pruebas y Matriz de Verificación de EMGB Campus (v3.0)
### Excelencia, Método, Gestión y Bienestar · Edición CeCap SURÍ (Costa Rica)
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

---

## 1. Cobertura de Pruebas Automatizadas (Pest 4 — BD Aislada `cecap_testing`)
Ejecutar con:
```bash
php artisan test
```

| # | Suite (`tests/Feature/`) | Cobertura Verificada |
|---|---|---|
| 1 | `GovernanceAndSecurityTest` | Arranque limpio, 8 roles, `must_change_password` con **correo de recuperación obligatorio** en primer ingreso, recuperación dual (correo institucional o de recuperación), edición de usuarios con sincronización a Colaboradores, clonación segura, guardas `super_admin`, **borrado/reseteo automático a `CeCap1234*`** por Dirección / Coordinadora Académica / Asistente Administrativo y **dominio obligatorio `@proyectosuri.org`** para personal interno |
| 2 | `NoPhysicalDeletionAndAppendOnlyTest` | Bloqueo Eloquent (`PreventsPhysicalDeletion`) y triggers PostgreSQL `BEFORE DELETE` (tablas operativas) y `BEFORE UPDATE OR DELETE` (tablas inmutables append-only) |
| 3 | `AcademicAndScheduleConflictTest` | Cursos Cortos/Programas/Técnicos, edición inline, duplicación incremental, cierre con notificación, horarios anti-choque GiST por aula/profesora/turno/modalidad |
| 4 | `AdmissionsOnlineAndPresencialTest` | Parámetro de género femenino, nivel educativo mínimo, lista de espera en línea y presencial, retomar adjuntos faltantes (hasta 25 MB), rechazos/reapertura auditados y directorio confirmado |
| 5 | `AdmissionsSponsorAndScholarshipTest` | Asignación y sincronización de patrocinante (IMAS) y `%` de beca desde Admisiones hacia Finanzas |
| 6 | `AttendanceQueryTest` | Registro versionado de asistencia por materia y consultas/filtros por curso, cohorte, fecha y alumna |
| 7 | `EvaluationsAndBatchGradesTest` | Configuración de evaluaciones con tope 100%, calificación masiva y rectificación inline versionada |
| 8 | `SoftSkillsWeeklyAttendanceAndWorkshopsTest` | Control semanal transversal de Habilidades Blandas y créditos de talleres institucionales |
| 9 | `FinanceCashierAndScholarshipApprovalTest` | Cambio limpio de alumna en Caja, umbral parametrizable de beca (Dirección ≥80%), Excel 3 hojas de Pagadores, **recargo único de morosidad parametrizable** (defecto día 15 / 10%) y prelación estricta Matrícula → Mensualidad más antigua |
| 10 | `XeroPaymentImportTest` | Lectura nativa de reportes Xero `.csv` (`Account Transactions`) y `.xlsx` (`Paid Invoices`), conciliación automática/manual, prelación estricta y bloqueo anti-duplicados por `external_reference` |
| 11 | `ImasControlModuleTest` | RBAC en `/imas` (incluyendo **gestión completa para Coordinación Académica**), registro multi-rubro mensual (9 rubros incluyendo Otros con detalle obligatorio), matriz por alumna, integración opcional con Caja, anulación auditada sin borrado físico, **Cartas Mensuales de Asistencia IMAS** con los 3 firmantes seleccionables (Directora / Coordinadora Académica / Asistente Administrativo), descarga PDF individual/lote, Excel general/por alumna y branding de EMGB Campus en footer |
| 12 | `GraduationRosterAndConsecutivesTest` | Consecutivos históricos, flujo 2 pasos **al culminar cada curso (no mensual)**, 1 Acta por curso, Diploma de Excelencia SURÍ, plantillas gráficas por curso, **Diplomas del Curso PDF** (lote 1 hoja/alumna), **Carta de Habilidades Blandas** (mínimo parametrizable, firmas Directora + Coordinadora Académica y lote por curso) |
| 13 | `PanelMetricDrilldownTest` | 8 tarjetas KPI clicables en `/panel` con detalle en vivo por módulo y control de permisos |
| 14 | `TrackingFinanceGraduationAndStaffCrTest` | Integración Finanzas/Becas/Recibos/Reversos, Personal CR (dominio `@proyectosuri.org`, correo de recuperación, atestados obligatorios, Planilla vs Servicios Profesionales 50 dígitos `506...`), PWA manifest/SW y CSV UTF-8 BOM |
| 15 | `ManualsDownloadTest` | Descarga oficial de los 10 manuales en `/documentos` (PDF membretado, Word editable `.docx` OOXML válido y paquete `.zip` con control por rol) |
| 16 | `ProfessionalServicesAndStaffAttendanceTest` | Parametrización de `%` de mora y tarifas de Servicios Profesionales (hora técnica + tarifa única Habilidades Blandas), asistencia docente desde cualquier dispositivo en `/seguimiento` y validación en `/personal` por Dirección/Coordinación/Secretaría/Asistente Adm., y anexo validado anti-duplicados de **Factura Electrónica CR** (PDF/XML Hacienda) sin generar recibo |
| 17 | `MfaAndOfficeSolvencyTest` | **MFA (2FA / TOTP) parametrizable:** activo por defecto en los 6 roles internos operativos y **desactivado por defecto en `super_admin` y `alumna`**, configuración QR + 8 códigos de respaldo de un solo uso, parametrización por rol/usuario desde Dirección y Super Admin (protegiendo `super_admin`), y **Modo Solvencia Física en Oficina CeCap** cuando `finanzas` está desactivado (registro auditado por Directora, Coord. Académica, Coord. de Área, Secretaría y Asistente Administrativo) |

---

## 2. Checklist de Aceptación Funcional Módulo por Módulo (Salida a Producción)
- [ ] **Acceso, MFA y Seguridad:** Ingreso con `@proyectosuri.org`, cambio obligatorio de contraseña + correo de recuperación en primer ingreso, **verificación MFA (TOTP + 8 códigos de respaldo)** activa por defecto en roles internos y desactivada en `super_admin`/`alumna`, parametrización por rol/usuario y restablecimiento a `CeCap1234*` probado con Dirección, Coordinación Académica y Asistente Administrativo.
- [ ] **Inscripción Pública (`/inscripcion`):** Registro completo, carga de adjuntos, Planilla PDF firmada y lista de espera en grupo lleno.
- [ ] **Académico (`/academico`):** Creación de categoría, curso, materias, cohorte y horario verificando bloqueo ante choque de aula o profesora.
- [ ] **Admisiones (`/admisiones`):** Confirmación presencial, asignación de patrocinante IMAS y verificación de generación automática del plan de cobros (o sin cargos si Finanzas está apagado).
- [ ] **Seguimiento (`/seguimiento`):** Toma de lista **desde cualquier dispositivo (PC, tablet o celular)**, registro de **Mi Asistencia Docente**, registro/rectificación de notas y exportación Excel de asistencias y Habilidades Blandas.
- [ ] **Finanzas y Xero (`/finanzas`):** Cobro con prelación estricta, autorización de beca ≥80%, verificación del `%` parametrizable de recargo único de mora, reverso auditado e importación `.xlsx`/`.csv` de Xero con bloqueo de duplicados.
- [ ] **Control IMAS (`/imas`):** Gestión completa por Dirección, Coordinación Académica, Secretaría o Caja; registro multi-rubro (9 rubros); Excel mensual general y por alumna; Cartas Mensuales de Asistencia PDF (individual y lote) verificando cambio entre los 3 firmantes.
- [ ] **Graduación (`/graduacion`):** Emisión **al culminar cada curso (NO al final de cada mes)**, **Modo Solvencia Física en Oficina** verificado al apagar `finanzas`, flujo en 2 pasos, 1 Acta por curso, Diploma de Excelencia automático, impresión en **1 hoja exacta por alumna** en Diplomas del Curso PDF (carta horizontal) y Cartas de Habilidades Blandas PDF (carta vertical), más verificación pública QR (`/verificar/{token}`).
- [ ] **Colaboradores (`/personal`):** Validación de `@proyectosuri.org`, atestados profesionales obligatorios para docentes, validación de asistencia docente, cálculo automático por **hora técnica + tarifa única Habilidades Blandas**, y anexo validado anti-duplicados de **Factura Electrónica CR** (PDF/XML) en Servicios Profesionales.
- [ ] **Producción:** `php artisan test` en verde (`0` fallos), `npm run build` sin errores y `php artisan migrate:status` al día.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
