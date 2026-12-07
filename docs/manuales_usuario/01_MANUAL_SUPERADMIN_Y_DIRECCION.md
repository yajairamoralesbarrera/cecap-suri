<p align="center">
  <img src="../../public/images/logo-sigecap.png" alt="SIGECAP" height="58">&nbsp;&nbsp;&nbsp;&nbsp;
  <img src="../../public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="40">
</p>

# Manual de Rol 01 — Super Administrador y Dirección
### SIGECAP · Sistema Integral de Gestión Educativa y Capacitación (Edición CeCap SURÍ v3.0)
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

---

## 1. Alcance de los Roles
- **Super Administrador (`super_admin`):** control absoluto del sistema (41/41 permisos). Es el **único** perfil con permiso `system.code.manage`, el único exento de expediente en Colaboradores y de dominio `@proyectosuri.org`, y el único autorizado para crear, editar o restablecer la clave de otro `super_admin`.
- **Dirección / Administrador (`direccion`):** administración operativa integral de todos los módulos, autorizaciones exclusivas (becas de alto porcentaje y excepciones de solvencia), usuarios, configuración institucional, validación de asistencia docente, firmantes y reportes ejecutivos.

---

## 2. Panel Principal Interactivo (`/panel`)
1. **8 Tarjetas KPI en vivo (clicables):** *Alumnas Registradas*, *Admisiones Pendientes*, *Matrículas Activas*, *Recaudación del Mes (₡)*, *Cohortes Abiertas/Curso*, *Cargos en Morosidad*, *Graduadas Emitidas* y *Colaboradores Activos*.
   - Haga clic en cualquier tarjeta para desplegar el detalle real de registros y acceder directamente al módulo.
2. **Soporte de Acceso (`Borrar Clave y Asignar CeCap1234*`):**
   - Seleccione cualquier usuario activo (no `super_admin`) y pulse **`Borrar Clave y Asignar CeCap1234*`**.
   - El sistema borra la clave anterior, asigna automáticamente **`CeCap1234*`** y obliga al usuario a cambiarla en su próximo ingreso (`/cambiar-contrasena`).

---

## 3. Gobernanza, Usuarios y Política de Correos (`/direccion` → Tab 2)
- **Dominio obligatorio `@proyectosuri.org`:** todo colaborador, administrativo o profesora debe tener correo institucional **`@proyectosuri.org`**.
- **Correo de recuperación (`recovery_email`):** capturable desde Colaboradores o Usuarios y **obligatorio en el primer ingreso** del usuario (`/cambiar-contrasena`) para habilitar la recuperación dual.
- **Crear Usuario:** seleccione la persona desde Colaboradores (autollena nombre, correo `@proyectosuri.org`, correo de recuperación, cédula y teléfono), asigne uno o varios roles y cree el acceso con clave inicial `CeCap1234*` (`must_change_password = true`).
- **Editar / Accesos inline:** actualice nombre, correo institucional, correo de recuperación, teléfono (con sincronización opcional hacia Colaboradores), roles, categorías académicas y permisos personalizados por persona.
- **Clonación Segura de Permisos:** copie el perfil de permisos de un usuario modelo a una persona nueva registrada en Colaboradores.
- **Restablecer clave (`CeCap1234*`):** botón directo en cada fila de usuario.

---

## 4. Autorizaciones Exclusivas de Dirección
1. **Becas de alto porcentaje (`/finanzas` → `Becas`):**
   - Toda beca `≥ umbral configurado` (defecto **80%**) queda en **`Pendiente de Autorización de Dirección`**.
   - Dirección revisa inline y pulsa **`Autorizar`** (aplica descuento preservando el monto bruto) o **`Rechazar`** (con motivo auditado).
2. **Excepción de solvencia en Graduación (`/graduacion`):**
   - Si una alumna cumple nota y asistencia al culminar su curso pero presenta saldo pendiente, solo Dirección / Super Admin puede pulsar **`Aprobar por Excepción`** con motivo formal de auditoría.

---

## 5. Configuración Institucional y Firmantes (`/direccion` → Tab 5)
Configure y guarde:
- **Datos generales:** nombre institucional, nombre corto PWA, teléfono, correo, dirección, horario de atención, plazo provisional de preinscripción (7 días) y mensaje de parámetro de género.
- **Parámetros financieros y de honorarios (todos parametrizables):**
  - Umbral de autorización de beca (defecto `80%`).
  - **% de Recargo único por morosidad sobre mes vencido** (parametrizable de `0%` a `100%`, defecto `10%`).
  - Día de vencimiento de mensualidad (defecto `15`).
  - **Tarifa por hora — Clase Técnica (Servicios Profesionales, CRC)** y **Tarifa única por sesión — Habilidades Blandas (Servicios Profesionales, CRC)**.
- **Habilidades Blandas:** `%` mínimo de asistencia para Carta Oficial (defecto `80%`).
- **Firmantes Oficiales (por usuario/rol o nombre manual):**
  - **Directora General**, **Coordinadora Académica** y **Asistente Administrativo**.
  - *Reglas de firma y emisión:* **Actas y Diplomas** (emitidos **al culminar cada curso, no al final de cada mes**) = **Directora + Coordinadora del Curso/Área**; **Carta de Habilidades Blandas** = **Directora + Coordinadora Académica**; **Carta Mensual IMAS** (emisión mensual) = **1 firma seleccionable** entre **Directora**, **Coordinadora Académica** o **Asistente Administrativo**.
- **Módulos Globales:** habilite o deshabilite módulos del sistema (el módulo Dirección nunca se bloquea).

---

## 6. Supervisión Transversal (`/imas`, `/personal`, `/direccion` Tabs 1, 3 y 4)
- **Control IMAS (`/imas`):** supervise la matriz mensual por alumna en los 9 rubros, exporte el Excel consolidado o por alumna y emita/descargue Cartas Mensuales de Asistencia IMAS.
- **Validación de Asistencia Docente (`/personal` → `Asistencia Docente`):** valide o rechace (con motivo auditado) las clases técnicas y sesiones de Habilidades Blandas reportadas por las profesoras antes de su liquidación.
- **KPIs y CSV UTF-8 BOM (`/direccion` → Tab 1):** exporte Alumnas, Matrículas, Recibos, Pagos de Personal y Auditoría.
- **Auditoría Inmutable (`/direccion` → Tab 3):** consulte el historial *append-only* filtrable por módulo.
- **Picklists CR (`/direccion` → Tab 4):** administre listas desplegables sin código.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
