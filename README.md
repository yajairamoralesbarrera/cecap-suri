<p align="center">
  <img src="public/images/logo-emgb-campus.png" alt="EMGB Campus" height="68">&nbsp;&nbsp;&nbsp;&nbsp;
  <img src="public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="48">
</p>

# EMGB Campus — Excelencia, Método, Gestión y Bienestar (v3.0)
### Edición Institucional: CeCap — SURÍ Proyecto Educativo (Costa Rica)

> **Propiedad Intelectual:** **EMGB Campus** (*Excelencia, Método, Gestión y Bienestar*) es un producto de software propietario desarrollado por **Soluciones EMGB, Ltda.**
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados. Ver [`LICENSE`](LICENSE).

Plataforma integral de gestión académica, admisiones, seguimiento estudiantil, finanzas y caja (con importación directa desde **Xero**), **Control Mensual IMAS (9 rubros + Cartas de Asistencia)**, graduación con verificación QR (y **Modo Solvencia Física en Oficina**), habilidades blandas, talento humano (legislación Costa Rica + Factura Electrónica Hacienda), **MFA (2FA) parametrizable** y gobernanza institucional, construida como **Aplicación Web Progresiva (PWA)** universal compatible con Windows, macOS, Linux, iOS/iPadOS y Android.

---

## Stack Tecnológico
- **Backend:** PHP 8.3 / 8.4, Laravel 13, Livewire 4 (`csp_safe = true`), Spatie Laravel Permission
- **Base de Datos:** PostgreSQL 16 (`pgcrypto`, `btree_gist`, `ON DELETE RESTRICT`, triggers `BEFORE DELETE` y append-only)
- **Documentos PDF, Word Editable (`.docx`), Excel y QR:** DomPDF (`barryvdh/laravel-dompdf`), `bacon/bacon-qr-code`, escritor nativo `.xlsx` y `.docx` (`ZipArchive` + `SimpleXML`), visor PDF modal seguro (`Blob` / `?vista=html`)
- **Frontend y PWA:** Tailwind CSS v4 (`@tailwindcss/vite`), Vite 8, `/manifest.webmanifest` dinámico, `/sw.js` con bypass para PDFs y exclusión transaccional
- **Pruebas Automatizadas:** Pest 4 (17 suites en BD aislada `cecap_testing`)

## Principios de Integridad y Seguridad
- **Sin Borrado Físico:** FKs `ON DELETE RESTRICT`, trait `PreventsPhysicalDeletion` y triggers PostgreSQL `BEFORE DELETE` en tablas operativas y `BEFORE UPDATE OR DELETE` en tablas inmutables (`audit_logs`, `financial_ledger_entries`, `student_lifecycle_events`).
- **8 Roles · 42 Permisos:** `super_admin` (único con `system.code.manage`), `direccion`, `secretaria`, `administracion_caja`, `coordinacion_academica`, `coordinador_categoria` (restringido por `user_academic_categories`), `profesora` y `alumna`.
- **Verificación en Dos Pasos (MFA / TOTP):** parametrizable por rol y por usuario desde Super Admin y Dirección (activo por defecto en los 6 roles internos operativos; desactivado por defecto en `super_admin` y `alumna`).
- **Correos Institucionales y Recuperación:** colaboradores, administrativos y profesores utilizan dominio obligatorio **`@proyectosuri.org`** (`InstitutionalEmailDomain`) y registran un **correo de recuperación** personal al ingresar por primera vez (`/cambiar-contrasena`).
- **Borrado de Clave y Clave Temporal (`CeCap1234*`):** **Dirección**, **Coordinadora Académica** y **Asistente Administrativo** pueden borrar la clave de cualquier usuario (no `super_admin`) desde `/panel` o `/direccion`, asignando automáticamente **`CeCap1234*`** con cambio obligatorio al ingresar.
- **Arranque Limpio:** `DatabaseSeeder` siembra únicamente catálogos CR, configuración institucional, patrocinante **IMAS**, permisos/roles y `superadmin@cecap.or.cr` (`Y4y4&K1k3`), sin datos ficticios.

## Módulos Principales de EMGB Campus
| Ruta | Módulo |
|---|---|
| `/inscripcion` | Preinscripción pública en línea (plazo 7 días, género femenino configurable, nivel educativo mínimo, lista de espera en línea, retomar adjuntos faltantes hasta 25 MB, Planilla PDF firmada) |
| `/verificar/{token}` | Verificación pública QR de diplomas oficiales (incluye sello de **Excelencia Académica**) |
| `/panel` | Panel Principal con **8 tarjetas KPI clicables**, **Soporte de Restablecimiento de Clave (`CeCap1234*`)** y Portal de Alumnas |
| `/academico` | Categorías, Cursos Cortos/Programas/Técnicos (duplicación incremental, edición inline con código inmutable, cierre institucional con notificación, **Coordinadora por curso**), Ediciones y Horarios anti-choque PostgreSQL `EXCLUDE USING gist` |
| `/admisiones` | Cola de admisiones, matrícula presencial paso a paso, **Patrocinante (IMAS)** y `%` de beca, sobrecupo/lista de espera/rechazos auditados, adjuntos privados SHA-256 y edición controlada |
| `/seguimiento` | Asistencia desde cualquier dispositivo por materia/módulo versionada, **Mi Asistencia Docente**, evaluaciones y calificaciones por lote con **Rectificación inline**, y **Asistencia Semanal y Evaluaciones de Habilidades Blandas** (con exportación Excel) |
| `/finanzas` | Planes de cobro, becas con **umbral parametrizable de autorización de Dirección** (defecto 80%), **Pagadores/Patrocinantes** con reporte Excel de 3 hojas, **Morosidad parametrizable** (día 15 y `%` parametrizable una sola vez), Caja con **prelación estricta** (`1.º Matrícula → 2.º Mensualidad más antigua`), reversos auditados e **Importador nativo de Xero (`.xlsx` / `.csv`)** con vista previa y control anti-duplicados |
| `/imas` | **Control Mensual IMAS:** seguimiento mensual por alumna patrocinada de los abonos IMAS a cuenta SURÍ en **9 rubros** (Matrícula, Mensualidades, Seminarios, Talleres, Equipos, Materiales, Seguro de Accidentes, Graduación y Otros con detalle), gestión completa para Dirección/Coordinación Académica/Secretaría/Caja, aplicación opcional a Finanzas y Caja, anulación auditada, exportación Excel (`.xlsx`) general y por alumna, y **Cartas Mensuales de Asistencia IMAS** (firmante seleccionable Directora / Coordinadora Académica / Asistente Administrativo, descarga individual o lote PDF 1 hoja por alumna) |
| `/graduacion` | Emisión al culminar cada curso (no mensual), **Modo Solvencia Física en Oficina** cuando Finanzas está apagado, flujo en 2 pasos (**Aprobar por alumna en borrador → Envío Definitivo**), **1 Acta oficial por curso/cohorte** con **1 Asiento único por alumna**, consecutivos históricos manuales, **Diploma de Excelencia Académica** automático al mejor promedio (colores SURÍ), **Plantillas gráficas por curso**, **Diplomas del Curso PDF** (1 hoja por alumna), y **Carta de Habilidades Blandas** (individual y en lote por curso, 1 hoja por alumna, con `%` mínimo parametrizable y firmas de Directora + Coordinadora Académica) |
| `/personal` | Dominio institucional **`@proyectosuri.org`** + correo de recuperación, atestados profesionales obligatorios para Profesoras, validación de asistencia docente, separación legal CR Planilla Laboral (CCSS/BP/Renta/Aguinaldo/Vacaciones) vs **Servicios Profesionales** (tarifas parametrizables por hora técnica y tarifa única Habilidades Blandas + **anexo validado anti-duplicados de Factura Electrónica Hacienda CR**) |
| `/actividades` | Talleres institucionales, cobertura IMAS, inscripción de alumnas/externas y control de asistencia |
| `/documentos` | Repositorio documental versionado privado con SHA-256 + **Centro de Descarga de los 10 Manuales Oficiales EMGB Campus en PDF y Word Editable (`.docx`)** |
| `/consultas` | Ventanilla Única 360° (Expediente integral de alumnas) |
| `/direccion` | Tablero KPIs, CSV UTF-8 BOM, Usuarios/8 Roles/MFA Individual/Clonación segura/Restablecer `CeCap1234*`, Auditoría, Picklists CR y Tab 5 Configuración Institucional (MFA por rol, firmantes, parámetros financieros/honorarios y módulos globales) |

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
php artisan test
```

## Documentación Oficial EMGB Campus v3.0 *(Descargable en PDF y Word Editable `.docx` desde `/documentos`)*
1. [01 — Manual Técnico](docs/01_MANUAL_TECNICO.md)
2. [02 — Manual de Despliegue a Producción, Xero, IMAS y Mantenimiento](docs/02_GUIA_DESPLIEGUE_Y_MANTENIMIENTO.md)
3. [03 — Manual y Plan de Pruebas del Sistema](docs/03_PLAN_DE_PRUEBAS_SISTEMA.md)
4. [04 — Manual General de Usuario (Módulo por Módulo)](docs/04_MANUAL_GENERAL_DE_USUARIO_POR_MODULO.md)
5. Manuales de Usuario por Rol:
   - [Rol 01 — Super Administrador y Dirección](docs/manuales_usuario/01_MANUAL_SUPERADMIN_Y_DIRECCION.md)
   - [Rol 02 — Secretaría / Asistente Administrativo y Admisiones](docs/manuales_usuario/02_MANUAL_SECRETARIA_Y_ADMISIONES.md)
   - [Rol 03 — Administración, Caja, Xero e IMAS](docs/manuales_usuario/03_MANUAL_ADMINISTRACION_Y_CAJA.md)
   - [Rol 04 — Coordinación Académica y de Categoría](docs/manuales_usuario/04_MANUAL_COORDINACION_ACADEMICA_Y_CATEGORIA.md)
   - [Rol 05 — Profesoras y Expediente de Colaboradores (CR)](docs/manuales_usuario/05_MANUAL_PROFESORAS_Y_PERSONAL.md)
   - [Rol 06 — Alumnas e Inscripción en Línea](docs/manuales_usuario/06_MANUAL_ALUMNAS_E_INSCRIPCION_EN_LINEA.md)

---
<p align="center">
  <strong>EMGB Campus</strong> — <em>Excelencia, Método, Gestión y Bienestar</em> · Desarrollado por <strong>Soluciones EMGB, Ltda.</strong><br>
  © 2026 Soluciones EMGB, Ltda. Todos los derechos reservados.
</p>
