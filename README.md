<p align="center">
  <img src="public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="48">
</p>

# SIGECAP — Sistema Integral de Gestión Educativa y Capacitación (v3.0)
### Edición Institucional: CeCap — SURÍ Proyecto Educativo (Costa Rica)

> **Propiedad Intelectual:** **SIGECAP** es un producto de software propietario desarrollado por **Soluciones EMGB, Ltda.**
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados. Ver [`LICENSE`](LICENSE).

Sistema integral de gestión académica, admisiones, seguimiento estudiantil, finanzas y caja (con importación directa desde **Xero**), graduación con verificación QR, habilidades blandas, talento humano (legislación Costa Rica) y gobernanza institucional, construido como **Aplicación Web Progresiva (PWA)** universal compatible con Windows, macOS, Linux, iOS/iPadOS y Android.

---

## Stack Tecnológico
- **Backend:** PHP 8.3 / 8.4, Laravel 13, Livewire 4 (`csp_safe = true`), Spatie Laravel Permission
- **Base de Datos:** PostgreSQL 16 (`pgcrypto`, `btree_gist`, `ON DELETE RESTRICT`, triggers `BEFORE DELETE` y append-only)
- **Documentos PDF, Excel y QR:** DomPDF (`barryvdh/laravel-dompdf`), `bacon/bacon-qr-code`, lector/escritor nativo `.xlsx` (`ZipArchive` + `SimpleXML`), visor PDF modal seguro (`Blob` / `?vista=html`)
- **Frontend y PWA:** Tailwind CSS v4 (`@tailwindcss/vite`), Vite 8, `/manifest.webmanifest` dinámico, `/sw.js` con bypass para PDFs y exclusión transaccional
- **Pruebas Automatizadas:** Pest 4 (14 suites en BD aislada `cecap_testing`) + Playwright E2E

## Principios de Integridad y Seguridad
- **Sin Borrado Físico:** FKs `ON DELETE RESTRICT`, trait `PreventsPhysicalDeletion` y triggers PostgreSQL `BEFORE DELETE` en tablas operativas y `BEFORE UPDATE OR DELETE` en tablas inmutables (`audit_logs`, `financial_ledger_entries`, `student_lifecycle_events`).
- **8 Roles de Gobernanza:** `super_admin` (único con `system.code.manage`), `direccion`, `secretaria`, `administracion_caja`, `coordinacion_academica`, `coordinador_categoria` (restringido por `user_academic_categories`), `profesora` y `alumna`.
- **Seguridad de Contraseñas:** todo usuario nuevo inicia con `must_change_password = true`; emisión de clave temporal por Administración; recuperación dual en `/recuperar-contrasena` (enlace por correo + validación de datos personales con `RateLimiter` y auditoría).
- **Arranque Limpio:** `DatabaseSeeder` siembra únicamente catálogos CR, configuración institucional, patrocinante **IMAS**, permisos/roles y `superadmin@cecap.or.cr` (`Y4y4&K1k3`), sin datos ficticios.

## Módulos Principales de SIGECAP
| Ruta | Módulo |
|---|---|
| `/inscripcion` | Preinscripción pública en línea (plazo 7 días, género femenino configurable, nivel educativo mínimo, lista de espera en línea, retomar adjuntos faltantes hasta 25 MB, Planilla PDF firmada) |
| `/verificar/{token}` | Verificación pública QR de diplomas oficiales (incluye sello de **Excelencia Académica**) |
| `/panel` | Panel Principal con **8 tarjetas KPI clicables** (despliegan detalle en vivo por módulo) y Portal de Alumnas |
| `/academico` | Categorías, Cursos Cortos/Programas/Técnicos (duplicación incremental, edición inline con código inmutable, cierre institucional con notificación, **Coordinadora por curso**), Ediciones y Horarios anti-choque PostgreSQL `EXCLUDE USING gist` |
| `/admisiones` | Cola de admisiones, matrícula presencial paso a paso, **Patrocinante (IMAS)** y `%` de beca, sobrecupo/lista de espera/rechazos auditados, adjuntos privados SHA-256 y edición controlada |
| `/seguimiento` | Asistencia móvil por materia/módulo versionada, evaluaciones y calificaciones por lote con **Rectificación inline**, y **Asistencia Semanal y Evaluaciones de Habilidades Blandas** (con exportación Excel) |
| `/finanzas` | Planes de cobro, becas con **umbral parametrizable de autorización de Dirección** (defecto 80%), **Pagadores/Patrocinantes** con reporte Excel de 3 hojas, **Morosidad parametrizable** (día 15 y 10% una sola vez), Caja con **prelación estricta** (`1.º Matrícula → 2.º Mensualidad más antigua`), reversos auditados e **Importador nativo de Xero (`.xlsx` / `.csv`)** con vista previa y control anti-duplicados |
| `/imas` | **Control Mensual IMAS:** seguimiento mensual por alumna patrocinada de los abonos IMAS a cuenta SURÍ en **9 rubros** (Matrícula, Mensualidades, Seminarios, Talleres, Equipos, Materiales, Seguro de Accidentes, Graduación y Otros con detalle), aplicación opcional a Finanzas y Caja, anulación auditada (cero borrado físico), exportación Excel (`.xlsx`) de 3 hojas y **Cartas Mensuales de Asistencia IMAS** en PDF individual o en lote (1 hoja tamaño Carta por alumna) |
| `/graduacion` | Flujo en 2 pasos (**Aprobar por alumna en borrador → Envío Definitivo**), **1 Acta oficial por curso/cohorte** con **1 Asiento único por alumna**, consecutivos históricos manuales, **Diploma de Excelencia Académica** automático al mejor promedio (colores SURÍ), **Plantillas gráficas por curso**, **Diplomas del Curso PDF** (1 hoja por alumna), y **Carta de Habilidades Blandas** (individual y en lote por curso, 1 hoja por alumna, con `%` mínimo parametrizable y firmas de Directora + Coordinadora Académica) |
| `/personal` | Atestados profesionales obligatorios para Profesoras, separación legal CR Planilla Laboral (CCSS/BP/Renta/Aguinaldo/Vacaciones) vs Servicios Profesionales (clave Hacienda 50 dígitos + IVA), contratos y comprobantes PDF |
| `/actividades` | Talleres institucionales, inscripción de alumnas/externas y control de asistencia |
| `/documentos` | Repositorio documental versionado privado con SHA-256 |
| `/consultas` | Ventanilla Única 360° (Expediente integral de alumnas) |
| `/direccion` | Tablero KPIs, CSV UTF-8 BOM, Usuarios/8 Roles/Edición inline/Clonación segura, Auditoría, Picklists CR y Tab 5 Configuración Institucional (firmantes oficiales, parámetros financieros y módulos globales) |

## Instalación Rápida
```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan serve --host=0.0.0.0 --port=8000
```

### Ejecución de Pruebas
```bash
./vendor/bin/pest
```

## Documentación Oficial SIGECAP v3.0
- [01 — Manual Técnico](docs/01_MANUAL_TECNICO.md)
- [02 — Guía de Despliegue, Xero y Mantenimiento](docs/02_GUIA_DESPLIEGUE_Y_MANTENIMIENTO.md)
- [03 — Plan de Pruebas del Sistema](docs/03_PLAN_DE_PRUEBAS_SISTEMA.md)
- Manuales de Usuario por Rol:
  1. [Super Administrador y Dirección](docs/manuales_usuario/01_MANUAL_SUPERADMIN_Y_DIRECCION.md)
  2. [Secretaría y Admisiones](docs/manuales_usuario/02_MANUAL_SECRETARIA_Y_ADMISIONES.md)
  3. [Administración, Caja e Importación Xero](docs/manuales_usuario/03_MANUAL_ADMINISTRACION_Y_CAJA.md)
  4. [Coordinación Académica y de Categoría](docs/manuales_usuario/04_MANUAL_COORDINACION_ACADEMICA_Y_CATEGORIA.md)
  5. [Profesoras y Personal CR](docs/manuales_usuario/05_MANUAL_PROFESORAS_Y_PERSONAL.md)
  6. [Alumnas e Inscripción en Línea](docs/manuales_usuario/06_MANUAL_ALUMNAS_E_INSCRIPCION_EN_LINEA.md)

---
<p align="center">
  <strong>SIGECAP</strong> · Desarrollado por <strong>Soluciones EMGB, Ltda.</strong><br>
  © 2026 Soluciones EMGB, Ltda. Todos los derechos reservados.
</p>
