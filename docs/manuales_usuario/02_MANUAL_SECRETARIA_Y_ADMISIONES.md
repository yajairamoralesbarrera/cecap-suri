<p align="center">
  <img src="../../public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="40">
</p>

# Manual de Usuario 02 — Secretaría y Admisiones
### SIGECAP · Sistema Integral de Gestión Educativa y Capacitación (Edición CeCap SURÍ)
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

---

## 1. Cola de Admisiones (`/admisiones` → Tab 1)
Aquí ingresan todas las solicitudes recibidas desde el portal público (`/inscripcion`) y las presenciales pendientes:
- **Estados:** `PREINSCRITA` (documentos completos), `DOCUMENTACIÓN PENDIENTE` (faltan requisitos), `LISTA ESPERA` (cohorte llena), `CONFIRMADA`, `RECHAZADA`.
- **Todas las acciones abren inline debajo de la fila:**
  - **`Confirmar`:** verifica documentos obligatorios del curso; si falta alguno, permite confirmar únicamente mediante **Excepción Documental Auditada** (motivo + fecha compromiso). Al confirmar, se genera automáticamente el plan de cobros en Finanzas.
  - **`Adjuntos`:** suba o consulte documentos privados (PDF/JPG/PNG hasta 25 MB). Al completar el checklist, el estado se actualiza automáticamente a `Completo`.
  - **`Editar`:** edite datos de la solicitud, asigne **Pagador / Patrocinante** (ej. **IMAS**), **% de Beca** y **Oficio/Detalle** (se sincroniza automáticamente con Finanzas).
  - **`Rechazar`:** seleccione motivo del catálogo + observaciones → cambia a `RECHAZADA`, envía correo automático a la solicitante y **libera el cupo** inmediatamente.
  - **`Reabrir`:** en una solicitud rechazada, permite reactivarla con motivo de auditoría sin duplicar registros.

## 2. Matrícula Presencial Paso a Paso (`/admisiones` → Tab 2)
1. **Paso 1 — Curso/Cohorte y Disponibilidad:** seleccione primero la cohorte para ver cupos libres en vivo.
   - Si hay cupo: elija *Inscribir / Matricular*, *Crear en Lista de Espera* o *Rechazar y notificar*.
   - Si el cupo está lleno (`CUPO MÁXIMO ALCANZADO`): seleccione decisión del catálogo (*Lista de Espera*, *Autorizar Sobrecupo con justificación*, *Trasladar a otra cohorte* o *Rechazar por cupo agotado*).
2. **Paso 2 — Datos de la Alumna, Patrocinante y Beca:** complete identificación (validación de formato por tipo CR/DIMEX/Pasaporte), datos de contacto, nivel educativo mínimo requerido por el curso y, si aplica, **Patrocinante (IMAS)** y **% de Beca**.
3. **Planilla PDF:** imprima o descargue la Planilla de Inscripción desde el visor modal seguro.

## 3. Directorio de Alumnas y Edición Controlada (`/admisiones` → Tab 3)
- Muestra únicamente alumnas con matrícula confirmada/activa/graduada.
- **`+ Adjunto`:** agrega documentos al expediente privado (SHA-256) y actualiza automáticamente el checklist de sus matrículas.
- **Visor de adjuntos:** haga clic en cualquier PDF o imagen para verlo en el modal o descargarlo; use **`Archivar`** / **`Restaurar`** (nunca borrado físico).
- **`Edición Controlada`:** modifica datos personales, patrocinante o beca exigiendo motivo formal de auditoría.

## 4. Ventanilla Única 360° (`/consultas`) y Talleres (`/actividades`)
- En `/consultas`, busque por **cédula, nombre, código `MAT-...` o recibo `REC-...`** para consultar en una sola pantalla matrículas, notas, asistencias, patrocinante/beca, recibos PDF, Carta de Habilidades Blandas y diplomas.
- En `/actividades`, inscriba alumnas o participantes externas en talleres institucionales y registre su asistencia.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
