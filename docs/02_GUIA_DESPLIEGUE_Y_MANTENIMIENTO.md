<p align="center">
  <img src="../public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="44">
</p>

# 02 — Guía de Despliegue, Xero y Mantenimiento de SIGECAP (v3.0)
### Sistema Integral de Gestión Educativa y Capacitación · Edición CeCap SURÍ
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

---

## 1. Requisitos de Infraestructura para Producción
- **Servidor VPS:** Linux Ubuntu 24.04 LTS — mínimo recomendado **2 vCPU, 4 GB RAM, 40–80 GB SSD**.
- **Servidor Web + PHP:** Nginx + PHP 8.3 / 8.4-FPM con extensiones `pgsql`, `pdo_pgsql`, `mbstring`, `xml`, `dom`, `gd`, `curl`, `zip`, `bcmath`, `intl`.
  - Configurar `upload_max_filesize = 30M` y `post_max_size = 40M` en `php.ini` (y `client_max_body_size 40M;` en Nginx) para soportar adjuntos de hasta 25 MB y archivos Excel de Xero.
- **Base de Datos:** PostgreSQL 16 con `postgresql-contrib` (`pgcrypto`, `btree_gist`).
- **Node.js:** 22 LTS + NPM (compilación de Vite 8 + Tailwind CSS v4).
- **Dominio + HTTPS (Obligatorio):** Subdominio institucional (ej. `sigecap.cecap.or.cr`) con certificado TLS (Let's Encrypt con renovación automática) — indispensable para instalación PWA y verificación QR pública.
- **Correo SMTP:** Cuenta institucional (Google Workspace, Microsoft 365, Brevo, Mailgun o Postmark) configurada en `.env` (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`).

---

## 2. Preparación de PostgreSQL
```sql
CREATE USER sigecap WITH PASSWORD 'CONTRASEÑA_FUERTE_PRODUCCION';
CREATE DATABASE sigecap OWNER sigecap ENCODING 'UTF8';
\c sigecap
CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS btree_gist;
```

---

## 3. Despliegue Limpio en Producción (Día 1)
```bash
git clone https://github.com/yajairamoralesbarrera/cecap-suri.git sigecap
cd sigecap
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env
# Editar .env: APP_NAME="SIGECAP", APP_ENV=production, APP_DEBUG=false, APP_URL=https://tu-dominio.or.cr, DB_*, MAIL_*
php artisan key:generate
php artisan storage:link
php artisan migrate --force
php artisan db:seed --force   # Arranque limpio: catálogos CR, IMAS, roles y superadmin@cecap.or.cr
php artisan optimize
```

### Checklist Obligatorio del Día 1
1. Ingresar con `superadmin@cecap.or.cr` y cambiar de inmediato la clave inicial en `/cambiar-contrasena`.
2. Configurar en **Dirección → Tab 5**:
   - Datos institucionales, horario de atención y texto de inscripción provisional.
   - Parámetros financieros: **Umbral de autorización de beca (`80%`)**, **Recargo único de morosidad (`10%`)** y **Día de vencimiento (`15`)**.
   - **% Mínimo de asistencia para Carta de Habilidades Blandas (`80%`)**.
   - **Directora** y **Coordinadora Académica** (por usuario/rol o nombre manual).
3. Configurar en **Graduación → `Actualizar Consecutivos`** el **Tomo, Folio, Asiento y N.° de Acta** donde continúan los libros físicos actuales de CeCap.
4. Crear los usuarios reales en **Dirección → Tab 2** y cargar Categorías, Cursos (con su Coordinadora de Curso si aplica), Aulas y Cohortes en `/academico`.

---

## 4. Rutina Operativa de Conciliación con Xero
- **Reporte en Xero:** `Accounting → Reports → Account Transactions` (cuentas de Banco/SINPE/Caja o Ingresos) o `Business → Invoices → Paid → Export` en formato **Excel (`.xlsx`)** o **CSV**.
- **Frecuencia recomendada:**
  - **Ideal:** diario al cierre de la tarde.
  - **Mínimo:** 2 veces por semana (martes y viernes), **y siempre de forma obligatoria:**
    1. El **día 15 al cierre** (antes de evaluar morosidad).
    2. **Antes de emitir el Acta Definitiva de cualquier curso** en Graduación.
- El importador bloquea automáticamente transacciones ya aplicadas mediante `payment_receipts.external_reference`.

---

## 5. Respaldos y Mantenimiento
1. **Respaldo diario PostgreSQL (`cron`):**
   ```bash
   pg_dump -Fc -U sigecap -h 127.0.0.1 sigecap > /backups/sigecap_$(date +%Y%m%d).dump
   ```
2. **Respaldo diario de archivos privados y plantillas:**
   - `storage/app/private/attachments` (adjuntos de expedientes y contratos con validación SHA-256).
   - `storage/app/public/diploma-templates` (imágenes de fondo de diplomas por curso).
3. **Actualización de versión:**
   ```bash
   git pull origin main
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan migrate --force
   php artisan optimize:clear && php artisan optimize
   ```
4. **Monitoreo de salud:** `GET /up` retorna HTTP 200.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
