<p align="center">
  <img src="../public/images/logo-emgb-campus.png" alt="EMGB Campus" height="64">
</p>

# 02 — Guía de Despliegue a Producción, Operación Xero/IMAS y Mantenimiento
### EMGB Campus · Excelencia, Método, Gestión y Bienestar (Edición CeCap SURÍ v3.0)
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

---

## 1. Requisitos que Necesita SURÍ para Pasar a Producción

### 1.1 Infraestructura y Dominio
- **Servidor VPS (Linux Ubuntu 24.04 LTS):**
  - Mínimo recomendado: **2 vCPU, 4 GB RAM, 40–80 GB SSD** (DigitalOcean, Hetzner, AWS Lightsail o servidor institucional).
- **Subdominio + Certificado HTTPS (Obligatorio):**
  - Ej.: `campus.proyectosuri.org` o `cecap.proyectosuri.org` apuntando a la IP del servidor.
  - Certificado SSL gratuito con **Let's Encrypt (`certbot`)** con renovación automática — obligatorio para instalación PWA en celulares/PC y verificación QR pública de diplomas.
- **Software Base:**
  - Nginx + PHP 8.3 / 8.4-FPM con extensiones: `pgsql`, `pdo_pgsql`, `mbstring`, `xml`, `dom`, `gd`, `curl`, `zip`, `bcmath`, `intl`.
  - Límites de subida para adjuntos (hasta 25 MB) y archivos de Xero:
    - `php.ini`: `upload_max_filesize = 30M`, `post_max_size = 40M`, `memory_limit = 256M`.
    - Nginx: `client_max_body_size 40M;`.
  - **PostgreSQL 16** con paquete `postgresql-contrib` (`pgcrypto` y `btree_gist`).
  - **Node.js 22 LTS** + NPM (compilación de Vite 8 y Tailwind CSS v4).

### 1.2 Correos Electrónicos (`@proyectosuri.org` y SMTP)
- **Cuentas institucionales `@proyectosuri.org`:** todo colaborador, administrativo y profesora deberá contar con su cuenta de correo `@proyectosuri.org` (Google Workspace / Microsoft 365 / servidor de correo de SURÍ).
- **Credenciales SMTP para `.env`:** cuenta emisora (ej. `notificaciones@proyectosuri.org` o `info@proyectosuri.org`) para envío de correos de inscripción, cierre de cohortes y enlaces de recuperación de contraseña.

### 1.3 Información Operativa que SURÍ Debe Tener Lista el Día 1
1. Nombres completos de los **3 firmantes institucionales**:
   - **Directora General**
   - **Coordinadora Académica**
   - **Asistente Administrativo**
2. Consecutivos actuales de los libros físicos de graduación: **Tomo**, **Folio**, **Asiento** y **N.° de Acta**.
3. Catálogo inicial de **Categorías**, **Cursos** (con su Coordinadora por curso si aplica), **Aulas**, **Cohortes/Ediciones** y **Colaboradores** (con correo `@proyectosuri.org` y atestados en PDF).
4. Plantillas gráficas de diplomas (imágenes de fondo opcionales por curso) y acceso al reporte de **Xero** (`Account Transactions` o `Paid Invoices`).

---

## 2. Preparación de Base de Datos PostgreSQL 16
```sql
CREATE USER emgb_campus WITH PASSWORD 'CLAVE_SEGURA_PRODUCCION';
CREATE DATABASE emgb_campus OWNER emgb_campus ENCODING 'UTF8';
\c emgb_campus
CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS btree_gist;
```

---

## 3. Instalación y Despliegue Limpio (Día 1)
> **Confidencialidad y Propiedad Intelectual:** Este documento y el acceso al repositorio privado de código fuente son de uso exclusivo del **Super Administrador (Soluciones EMGB, Ltda.)** y no están visibles para usuarios operativos en `/documentos`.

```bash
git clone <REPOSITORIO_PRIVADO_SOLUCIONES_EMGB> /var/www/emgb-campus
cd /var/www/emgb-campus

composer install --no-dev --optimize-autoloader
npm ci && npm run build

cp .env.example .env
# Configurar en .env:
#   APP_NAME="EMGB Campus"
#   APP_ENV=production
#   APP_DEBUG=false
#   APP_URL=https://campus.proyectosuri.org
#   DB_CONNECTION=pgsql
#   DB_HOST=127.0.0.1
#   DB_PORT=5432
#   DB_DATABASE=emgb_campus
#   DB_USERNAME=emgb_campus
#   DB_PASSWORD=CLAVE_SEGURA_PRODUCCION
#   MAIL_MAILER=smtp
#   MAIL_HOST=...
#   MAIL_PORT=587
#   MAIL_USERNAME=...
#   MAIL_PASSWORD=...
#   MAIL_FROM_ADDRESS="notificaciones@proyectosuri.org"
#   MAIL_FROM_NAME="EMGB Campus — CeCap SURÍ"

php artisan key:generate
php artisan storage:link
php artisan migrate --force
php artisan db:seed --force   # Siembra limpia: catálogos CR, IMAS, 8 roles y superadmin@cecap.or.cr
php artisan optimize
```

### Checklist Obligatorio de Puesta en Marcha
1. Ingresar con `superadmin@cecap.or.cr`, cambiar la contraseña inicial y registrar su **correo de recuperación** en `/cambiar-contrasena`.
2. Configurar en **Dirección → Configuración Institucional (Tab 5)**:
   - Datos institucionales, horario de atención, plazo provisional de preinscripción (7 días) y mensaje de género.
   - Parámetros financieros y de honorarios: **Umbral de beca (`80%`)**, **% de Recargo único por morosidad parametrizable (defecto `10%`, `0%` desactiva mora)**, **Día de vencimiento (`15`)**, **Tarifa por hora de clase técnica (Servicios Profesionales)** y **Tarifa única por sesión de Habilidades Blandas (Servicios Profesionales)**.
   - **% Mínimo de asistencia de Habilidades Blandas (`80%`)**.
   - **Verificación en Dos Pasos (MFA / 2FA):** parametrizable globalmente y por rol (por defecto **activo en los 6 roles internos operativos** y **desactivado en `super_admin` y `alumna`**). Compatible con Google Authenticator, Microsoft Authenticator y Authy.
   - **Módulos globales (ej. Finanzas y Caja):** si CeCap decide desactivar temporalmente el módulo `finanzas`, las nuevas matrículas dejan de generar cargos en Caja y **Graduación (`/graduacion`)** cambia automáticamente a **Modo Solvencia Física en Oficina CeCap** (donde Directora, Coordinadora Académica, Coordinadora de Área, Secretaría o Asistente Administrativo marcan la entrega de solvencia).
   - Firmantes: **Directora**, **Coordinadora Académica** y **Asistente Administrativo**.
3. Cargar colaboradores en `/personal` (con correo `@proyectosuri.org` y correo de recuperación personal) y luego crear sus cuentas de acceso en `/direccion` → Tab 2 (con clave inicial `CeCap1234*`, cambio obligatorio y activación de MFA en primer ingreso para los roles configurados).
4. Actualizar los consecutivos históricos en `/graduacion` → **`Actualizar Consecutivos`**.

---

## 4. Rutina Operativa Mensual: Xero e IMAS

### 4.1 Sincronización con Xero (`/finanzas` → `Importar Xero`)
- **Reporte recomendado en Xero:** `Accounting → Reports → Account Transactions` (cuentas de Banco / SINPE / Caja o Ingresos) → **`Export → Excel (.xlsx)`** o **`CSV`**. *(Alternativa: `Business → Invoices → Paid → Export`.)*
- **Frecuencia recomendada para evitar atrasos:**
  - **Ideal:** 1 vez al día al cierre de la tarde (toma menos de 2 minutos).
  - **Mínimo operativo:** 2 veces por semana (martes y viernes), **y obligatorio en dos fechas clave:**
    1. **Día 15 al cierre**, antes de aplicar recargos de morosidad.
    2. **Antes del Envío Definitivo de Actas de Graduación** de cualquier curso.
- El importador bloquea automáticamente pagos repetidos mediante `payment_receipts.external_reference`.

### 4.2 Cierre Mensual de Control IMAS (`/imas`)
1. Registrar los depósitos bancarios del IMAS del mes por alumna y rubro (los **9 rubros**: Matrícula, Mensualidades, Seminarios, Talleres, Equipos, Materiales, Seguro de Accidentes, Graduación y Otros).
   - *Regla anti-duplicado:* si la Matrícula/Mensualidad ya fue importada desde Xero, **dejar desmarcada** la casilla *"Aplicar Matrícula y Mensualidades en Finanzas y Caja"*.
2. Exportar el libro mensual **`Descargar Excel Mensual (.xlsx)`** (3 hojas) como respaldo contable/administrativo.
3. En la pestaña **`Cartas Mensuales de Asistencia IMAS`**, elegir el firmante (**Directora**, **Coordinadora Académica** o **Asistente Administrativo**) y descargar el lote PDF (**1 hoja por alumna**) o cada carta individual para entrega a las estudiantes patrocinadas.

---

## 5. Respaldos, Actualizaciones y Salud del Sistema
1. **Respaldo diario PostgreSQL (`cron` 2:00 a.m.):**
   ```bash
   pg_dump -Fc -U emgb_campus -h 127.0.0.1 emgb_campus > /backups/emgb_campus_$(date +%Y%m%d).dump
   ```
2. **Respaldo diario de almacenamiento privado y plantillas:**
   - `storage/app/private/attachments` (expedientes y contratos verificados con SHA-256).
   - `storage/app/public/diploma-templates` (fondos gráficos de diplomas por curso).
3. **Procedimiento seguro de actualización de código:**
   ```bash
   cd /var/www/emgb-campus
   git pull origin main
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan migrate --force
   php artisan optimize:clear && php artisan optimize
   ```
4. **Monitoreo de salud:** `GET /up` retorna `HTTP 200`.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
