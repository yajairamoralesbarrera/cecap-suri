<p align="center">
  <img src="../../public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="40">
</p>

# Manual de Usuario 01 — Super Administrador y Dirección
### SIGECAP · Sistema Integral de Gestión Educativa y Capacitación (Edición CeCap SURÍ)
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

---

## 1. Panel Principal Interactivo (`/panel`)
- Muestra **8 tarjetas KPI en tiempo real**: *Alumnas Registradas*, *Admisiones Pendientes*, *Matrículas Activas*, *Recaudación del Mes (CRC)*, *Cohortes Abiertas/Curso*, *Cargos en Morosidad*, *Graduadas Emitidas* y *Colaboradores Activos*.
- **Tarjetas clicables:** haga clic en cualquier tarjeta para desplegar inmediatamente debajo el listado real de registros que componen ese indicador y acceder con un clic al módulo correspondiente.

## 2. Gobernanza, Usuarios, Clave Temporal (`CeCap1234*`) y 8 Roles (`/direccion` → Tab 2 y `/panel`)
- **Dominio institucional obligatorio (`@proyectosuri.org`):** todo colaborador, administrativo o profesora debe registrarse con correo institucional **`@proyectosuri.org`** (las alumnas y el Super Administrador quedan exentos).
- **Correo de recuperación en el primer ingreso:** al registrar un colaborador/usuario —y de forma obligatoria al ingresar por primera vez en `/cambiar-contrasena`— debe registrarse un **correo electrónico de recuperación** personal distinto al institucional, el cual funciona en ambos métodos de `/recuperar-contrasena`.
- **Borrado de clave y clave temporal automática (`CeCap1234*`):** **Dirección**, **Coordinadora Académica** y **Asistente Administrativo** (Secretaría / Administración) pueden borrar la clave de cualquier usuario desde **`/panel`** (*Soporte de Acceso*) o desde **`/direccion` → Usuarios** (`Restablecer clave (CeCap1234*)`). El sistema borra la clave anterior, asigna automáticamente **`CeCap1234*`** y obliga al usuario a cambiarla en su siguiente ingreso.
- **Editar datos y accesos inline:** pulse **`Editar / Accesos`** debajo del usuario para modificar nombre, correo `@proyectosuri.org`, correo de recuperación, cédula, teléfono (con sincronización opcional al expediente de colaborador), roles o permisos personalizados por persona.
- **Clonación segura de permisos:** permite copiar roles/permisos a un usuario nuevo exigiendo datos personales únicos.
- **Restricción crítica:** únicamente `super_admin` posee `system.code.manage` y puede asignar/revocar o restablecer otro `super_admin`.

## 3. Autorizaciones Exclusivas de Dirección
1. **Becas de alto porcentaje (`/finanzas` → `Becas`):**
   - Toda beca igual o superior al umbral parametrizable (defecto **80%**) entra en estado **`Pendiente de Autorización de Dirección`**.
   - Dirección revisa inline y pulsa **`Autorizar`** (aplica el descuento sin alterar el monto bruto) o **`Rechazar`** (con motivo auditado).
2. **Excepción de solvencia en Graduación (`/graduacion`):**
   - Si una alumna cumple nota mínima y asistencia pero mantiene saldo pendiente, únicamente **Dirección / Super Admin** puede pulsar **`Aprobar por Excepción`**, indicando el motivo formal de auditoría (ej. arreglo de pago).

## 4. Configuración Institucional y Firmantes (`/direccion` → Tab 5)
Configure y guarde desde un solo lugar:
- **Datos generales:** Nombre de la institución, nombre corto PWA, teléfono, correo, dirección, horario de atención, plazo provisional de preinscripción (7 días) y mensaje del parámetro de género en `/inscripcion`.
- **Parámetros Financieros:**
  - **% Mínimo de Beca para Autorización de Dirección** (defecto `80%`).
  - **% de Recargo por Morosidad (una sola vez sobre mes vencido)** (defecto `10%`).
  - **Día de Vencimiento de Mensualidad** (1 al 28, defecto día `15`).
- **Graduación, Habilidades Blandas y Firmantes Oficiales:**
  - **% Mínimo de Asistencia para Carta de Habilidades Blandas** (defecto `80%`).
  - **Directora** (selección por usuario con rol `direccion` o nombre/cargo manual).
  - **Coordinadora Académica** (selección por usuario con rol `coordinacion_academica` o nombre/cargo manual).
  - *Nota:* La **Carta de Habilidades Blandas** la firman siempre **Directora + Coordinadora Académica**; las **Actas y Diplomas** los firman **Directora + Coordinadora del Curso / Área**.
- **Módulos Globales:** active o desactive módulos institucionales (el módulo de Dirección nunca puede desactivarse).

## 5. Auditoría, Picklists CR y Exportaciones (`/direccion` → Tabs 1, 3 y 4)
- **Tab 1 (KPIs y CSV):** descargue reportes en **CSV UTF-8 BOM** (abre directamente en Excel conservando tildes y el símbolo `₡`).
- **Tab 3 (Auditoría):** historial inmutable (*append-only*) de toda operación crítica filtrable por módulo.
- **Tab 4 (Picklists CR):** administre catálogos sin código (niveles educativos, tipos de identificación, métodos de pago, motivos de rechazo, decisiones de cupo lleno, etc.).

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
