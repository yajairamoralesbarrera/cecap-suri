<p align="center">
  <img src="../../public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="40">
</p>

# Manual de Usuario 05 — Profesoras y Gestión de Personal (Costa Rica)
### SIGECAP · Sistema Integral de Gestión Educativa y Capacitación (Edición CeCap SURÍ)
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

---

## 1. Operación Diaria de la Profesora (`/panel`, `/seguimiento`)
- En `/panel`, visualice el bloque **Mis Grupos Asignados como Profesora** con acceso directo a sus cohortes.
- **Asistencia móvil (`/seguimiento` → `Asistencia`):** seleccione curso/cohorte, materia/módulo y fecha, marque estado (`Presente`, `Ausente`, `Tardía`, `Justificada`) y guarde. Cualquier corrección posterior queda versionada (`v2`) con motivo de auditoría.
- **Calificaciones (`/seguimiento` → `Calificaciones`):**
  1. Configure las evaluaciones del curso/materia cuidando que la suma de ponderaciones llegue a `100%`.
  2. Registre las notas del grupo en un solo paso.
  3. Si requiere modificar una nota ya guardada, pulse **`Rectificar`** en la fila de la alumna, seleccione el motivo estandarizado y guarde la nueva versión (`v2`).
- **Habilidades Blandas (`/seguimiento` → `Habilidades Blandas`):** registre asistencia semanal por tema y evaluaciones de competencias transversales.

## 2. Registro de Colaboradores y Atestados Docentes (`/personal`)
- **Atestados obligatorios para Profesoras:** al registrar un colaborador con perfil docente (`Profesora` o `Docente y Administrativo`), el sistema exige adjuntar su archivo de atestados profesionales (almacenado en repositorio privado con huella SHA-256).

## 3. Separación Legal Costa Rica: Planilla Laboral vs Servicios Profesionales
SIGECAP mantiene separados ambos regímenes conforme a la normativa costarricense:
1. **Planilla Laboral (Relación de Dependencia):**
   - Contrato laboral y generación de pagos con cálculo automático de:
     - **Deducciones obreras:** CCSS (`10.67%`), Banco Popular (`1%`) e Impuesto sobre la Renta según tramos vigentes.
     - **Provisiones patronales:** Aguinaldo (`8.33%`) y Vacaciones.
   - Emite **Contrato PDF** y **Comprobante de Pago de Planilla PDF**.
2. **Servicios Profesionales (Facturación Electrónica):**
   - Contrato de servicios profesionales (editable o PDF adjunto).
   - Al registrar un pago, exige la **Clave Numérica de Hacienda de 50 dígitos** (bloquea claves incompletas) y calcula el **IVA** aplicable.
   - Emite **Comprobante de Pago por Servicios Profesionales PDF**.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
