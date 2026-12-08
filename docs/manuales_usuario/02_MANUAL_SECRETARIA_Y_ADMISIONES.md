<p align="center">
  <img src="../../public/images/logo-emgb-campus.png" alt="EMGB Campus" height="58">&nbsp;&nbsp;&nbsp;&nbsp;
  <img src="../../public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="40">
</p>

# Manual de Rol 02 — Secretaría / Asistente Administrativo y Admisiones
### EMGB Campus · Excelencia, Método, Gestión y Bienestar (Edición CeCap SURÍ v3.0)
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

---

## 1. Acceso, Primer Ingreso y Verificación en Dos Pasos (MFA)
- Ingrese en `/login` con su correo institucional **`@proyectosuri.org`** y contraseña.
- En su primer ingreso deberá actualizar la clave temporal (`CeCap1234*`) y registrar su **correo electrónico de recuperación** personal en `/cambiar-contrasena`.
- **Verificación en Dos Pasos (MFA / 2FA):** al ser un rol interno, el sistema le pedirá escanear el código QR con **Google Authenticator**, **Microsoft Authenticator** o **Authy** y guardar sus **8 códigos de respaldo** (si cambia de celular, Dirección o Super Admin puede restablecer su MFA).

---

## 2. Cola de Admisiones y Revisión Documental (`/admisiones` → `Cola de Admisiones`)
1. Revise todas las preinscripciones enviadas desde `/inscripcion` (plazo provisional de 7 días).
2. **Adjuntos privados:** verifique o cargue documentos faltantes (Cédula/DIMEX, atestados académicos, comprobantes hasta 25 MB, con huella SHA-256).
3. **Patrocinante (IMAS) y Beca:** asigne el patrocinador institucional (**IMAS** u otro) y el `%` de beca desde la misma revisión.
4. **Confirmar Matrícula:** al confirmar, el sistema genera automáticamente el plan de cobros (Matrícula + Mensualidades) en Finanzas *(cuando el módulo Finanzas está activo)* y traslada a la alumna al **Directorio Confirmado**.
5. **Lista de Espera, Rechazos y Reapertura:**
   - Si el cupo está lleno, gestione la **Lista de Espera** en orden de ingreso.
   - Si una solicitud no procede, regístrela como **`Rechazada`** indicando el motivo oficial (nunca se borra físicamente); puede **Reabrirla** con respaldo de auditoría si la alumna subsana.

---

## 3. Matrícula Presencial (`/admisiones` → `Matrícula Presencial`)
1. Verifique primero la disponibilidad de cupo de la cohorte.
2. Busque si la alumna ya existe por cédula/DIMEX (el sistema impide matrícula duplicada en el mismo curso activo y permite rematrícula controlada en casos reprobados).
3. Complete datos personales, encargado legal si es menor de edad, patrocinante **IMAS** (si aplica) y adjuntos requeridos.
4. Confirme e imprima/entregue la **Planilla Oficial de Matrícula PDF**.

---

## 4. Control Mensual IMAS y Cartas de Asistencia (`/imas`)
Secretaría / Asistente Administrativo cuenta con gestión completa en **Control IMAS**:
1. **Vincular alumnas IMAS:** desde la pestaña `Matriz Mensual por Alumna`, vincule cualquier alumna activa que reciba patrocinio del IMAS.
2. **Registrar Abonos IMAS (9 Rubros):** registre en un solo paso los montos depositados por el IMAS a cuenta de SURÍ en: *Matrícula, Mensualidades, Seminarios, Talleres, Equipos, Materiales, Seguro de Accidentes, Graduación y Otros (con detalle obligatorio)*.
3. **Cartas Mensuales de Asistencia IMAS (`Cartas Mensuales de Asistencia IMAS`):**
   - Seleccione **Mes**, **Año** y el **Firmante Carta IMAS**: **Asistente Administrativo**, **Directora** o **Coordinadora Académica**.
   - Agregue observaciones institucionales (`Obs.`), marque la entrega (`Entregada`), descargue **por alumna** (`Descargar PDF` o `Excel`) o descargue el **Lote Completo del Mes (PDF · 1 hoja tamaño Carta por alumna)**.

---

## 5. Soporte de Acceso: Restablecer Claves a `CeCap1234*` (`/panel`)
- Como **Asistente Administrativo / Secretaría**, dispone en **`/panel`** del bloque **Soporte de Acceso** para borrar la clave olvidada de cualquier usuaria (alumna, profesora o colaborador no `super_admin`) y asignarle automáticamente **`CeCap1234*`** con cambio obligatorio al ingresar.

---

## 6. Solvencia en Oficina (`/graduacion`), Asistencia Docente, Talleres, Documentos y Expedientes
- **Recepción de Solvencia Física en Oficina (`/graduacion`):** cuando el módulo de Finanzas y Caja esté apagado, las alumnas a graduarse presentan su constancia de solvencia en oficina; Secretaría puede ingresar a `/graduacion`, pulsar **`Marcar Solvencia Entregada`**, anotar una referencia opcional y habilitar a la estudiante para graduación (con trazabilidad en auditoría).
- **Validación de Asistencia de Profesoras (`/personal` → `Asistencia Docente`):** revise las asistencias técnicas (por hora) y de Habilidades Blandas (tarifa única) registradas por las profesoras y pulse **`✓ Validar`** o **`Rechazar`** (con motivo auditado) para habilitarlas al pago.
- **Talleres (`/actividades`):** inscriba alumnas o externas (detecta automáticamente cobertura IMAS) y registre asistencia.
- **Documentos (`/documentos`):** suba y versione reglamentos y documentos institucionales, y descargue los **Manuales Oficiales EMGB Campus** en PDF o Word editable (`.docx`).
- **Expediente 360° (`/consultas`):** consulte en una sola pantalla toda la información académica, financiera, IMAS y documental de cualquier alumna.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
