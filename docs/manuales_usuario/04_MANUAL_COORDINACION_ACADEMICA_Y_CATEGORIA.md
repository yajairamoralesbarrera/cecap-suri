<p align="center">
  <img src="../../public/images/logo-emgb.png" alt="Soluciones EMGB, Ltda." height="40">
</p>

# Manual de Usuario 04 — Coordinación Académica y de Categoría
### SIGECAP · Sistema Integral de Gestión Educativa y Capacitación (Edición CeCap SURÍ)
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

---

## 1. Gestión Académica (`/academico`)
- **Alcance por rol:** `coordinacion_academica` gestiona todas las categorías; `coordinador_categoria` gestiona únicamente las categorías asignadas en su perfil.
- **Cursos Cortos, Programas (por módulos) y Cursos Técnicos (por materias):**
  - Al crear o editar un curso puede definir su **Coordinadora del Curso** (seleccionando un usuario por rol o digitando nombre y cargo manual), quien aparecerá como segunda firmante en las **Actas y Diplomas** de ese curso.
  - **Editar inline:** el código del curso es inmutable; cambiar la capacidad máxima por defecto sincroniza automáticamente sus cohortes abiertas/planificadas.
  - **Duplicar curso:** genera un código incremental automático y precarga todas las materias/módulos para ajustarlos en segundos.
  - **Eliminar vs Cerrar Curso:** solo cursos con `0` matrículas permiten eliminación lógica; si tienen alumnas inscritas, use **`Cerrar Curso`** (inline) con motivo institucional y mensaje automático por correo a las alumnas.
- **Cohortes (Ediciones) y Horarios Anti-Choque:**
  - Al elegir un curso, se autollenan capacidad, matrícula, mensualidad y cuotas.
  - En **Horarios**, PostgreSQL (`EXCLUDE USING gist`) impide asignar la misma aula o la misma profesora en bloques horarios superpuestos.

## 2. Seguimiento Académico y Habilidades Blandas (`/seguimiento`)
- **Asistencia por materia/módulo:** registro rápido móvil con historial versionado (`v1`, `v2` con motivo) y exportación a Excel.
- **Evaluaciones y Calificaciones:** defina evaluaciones con tope máximo de `100%`, registre calificaciones en lote y utilice el botón **`Rectificar`** inline (con motivo estandarizado) cuando deba corregir una nota ya guardada.
- **Habilidades Blandas Semanales:** abra semanas de sesión (indicando tema/habilidad), marque asistencia transversal de todas las alumnas activas y descargue el reporte Excel.

## 3. Graduación, Actas Consolidadas, Diplomas y Cartas (`/graduacion`)
### A. Actualización de Consecutivos Históricos
- Use el botón superior **`Actualizar Consecutivos (Tomo / Folio / Asiento / Acta)`** para fijar el punto de continuación de sus libros físicos existentes antes de SIGECAP.

### B. Flujo Oficial en 2 Pasos (1 Acta por Curso / 1 Asiento por Alumna)
1. **Paso 1 — Aprobar por alumna (Borrador):** filtre por Curso/Cohorte, revise nota sobre `/ 100` (con indicador claro de mínimo requerido), asistencia `%` y solvencia. Pulse **`Aprobar para Acta`** en cada alumna elegible (o **`Aprobar por Excepción`** si Dirección autoriza saldo pendiente).
2. **Paso 2 — Envío Definitivo del Curso:** en el bloque verde de Borrador (que ya destaca el **Mejor Promedio**), pulse **`Envío Definitivo del Acta`**, confirme Tomo, Folio, Asiento inicial, N.° de Acta y Plantilla del curso, y confirme:
   - Se genera **1 sola Acta Oficial del Curso** con **1 Asiento consecutivo único** por alumna.
   - Se asigna automáticamente el **Diploma de Excelencia Académica** (con colores oficiales de SURÍ) a la alumna con mejor promedio del curso.

### C. Impresión en Lote (1 Hoja por Alumna) e Individual
En el **Libro Oficial de Graduaciones**, cada curso muestra tres botones de impresión directa:
- **`Acta PDF del Curso (N)`:** acta oficial consolidada con todas las graduadas del curso (firmada por Directora + Coordinadora del Curso).
- **`Diplomas del Curso PDF (N)`:** descarga **un único PDF horizontal** con todos los diplomas del curso (**1 hoja carta horizontal exacta por diploma**, incluyendo el **Diploma de Excelencia Académica**).
- **`Cartas Hab. Blandas PDF (N)`:** descarga **un único PDF vertical** con todas las **Cartas Oficiales de Habilidades Blandas Cursadas** de las alumnas que cumplen el `%` mínimo de asistencia (**1 hoja carta vertical por alumna**, firmadas siempre por **Directora + Coordinadora Académica**).

### D. Plantillas Gráficas por Curso y Carta de Habilidades Blandas
- En **`Plantillas Gráficas por Curso`**, cree plantillas específicas por curso (tanto de **Egreso** como de **★ Excelencia Académica**) y suba su diseño de fondo en PNG/JPG.
- En **`Carta Habilidades Blandas`**, ajuste el `%` mínimo de asistencia parametrizable, verifique qué alumnas cumplen el mínimo y descargue cartas individuales o por curso completo.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
