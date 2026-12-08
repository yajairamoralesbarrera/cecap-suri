<p align="center">
  <img src="../../public/images/logo-emgb-campus.png" alt="EMGB Campus" height="58">
</p>

# Manual de Rol 04 — Coordinación Académica y Coordinador de Área / Categoría
### EMGB Campus · Excelencia, Método, Gestión y Bienestar (Edición CeCap SURÍ v3.0)
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

---

## 1. Diferencia de Alcance, Acceso y MFA (2FA)
- **Coordinación Académica (`coordinacion_academica`):** visión global de todas las categorías académicas, oferta formativa, seguimiento, graduación (incluyendo registro de solvencia física entregada en oficina), talleres, **gestión completa de Control IMAS (ver y gestionar)**, firma de Cartas de Habilidades Blandas / Cartas IMAS y permiso para **restablecer claves a `CeCap1234*`** desde `/panel`.
- **Coordinador de Área / Categoría (`coordinador_categoria`):** opera estrictamente sobre las categorías académicas asignadas a su cuenta en `user_academic_categories` y cuenta con permiso en `/graduacion` para **marcar solvencia física entregada en oficina** cuando Finanzas y Caja está apagado.
- Ambos perfiles ingresan con su correo institucional **`@proyectosuri.org`**, registran su **correo de recuperación** personal en su primer ingreso (`/cambiar-contrasena`) y configuran su **Verificación en Dos Pasos (MFA)** con Google Authenticator, Microsoft Authenticator o Authy (guardando sus 8 códigos de respaldo).

---

## 2. Gestión Académica (`/academico`)
1. **Categorías:** organice áreas formativas (ej. Gastronomía, Administración, Estética) y verifique coordinadores asignados.
2. **Cursos, Programas y Técnicos:**
   - Cree cursos indicando tipo (`Curso Corto`, `Programa`, `Curso Técnico`), nota mínima de aprobación, `%` mínimo de asistencia, escolaridad mínima, documentos obligatorios y materias/módulos.
   - **Coordinadora del Curso:** asigne la coordinadora firmante de Actas y Diplomas por curso (si se deja vacía, el sistema resuelve automáticamente la Coordinadora de Área o la Coordinadora Académica).
   - **Edición inline, Duplicación incremental y Cierre institucional:** edite datos manteniendo el código inmutable, duplique cursos con código consecutivo automático o cierre un curso/cohorte enviando notificación institucional por correo.
3. **Cohortes / Ediciones, Horarios Anti-Choque y Clases de Reposición (1 Fecha):**
   - Defina fechas, turno, modalidad, aula, profesora, cupo máximo, matrícula, mensualidad y número de cuotas.
   - Al cargar horarios regulares, PostgreSQL `EXCLUDE USING gist` bloquea automáticamente cualquier choque de aula o profesora en el mismo día y franja horaria.
   - **Clase de Reposición (1 Fecha):** cuando una profesora falta, utilice el botón **`Clase Reposición (1 Fecha)`** en `/academico → Horarios Anti-Choque` para reservar aula y profesora en una **única fecha puntual fuera del horario habitual**, sin extender ni modificar las fechas del curso (con bloqueo anti-choque físico contra todos los turnos y aviso inmediato en `/seguimiento` para la docente).

---

## 3. Seguimiento Académico y Habilidades Blandas (`/seguimiento`)
- **Asistencia por Materia:** revise, tome o rectifique asistencias versionadas (`Presente`, `Tardía`, `Justificada`, `Ausente`) y exporte a **Excel (`.xlsx`)**.
- **Evaluaciones y Calificaciones:** configure evaluaciones con tope estricto `100%`, supervise la calificación por lote y audite **Rectificaciones inline**.
- **Habilidades Blandas:** gestione la asistencia semanal transversal por alumna (las semanas marcadas sin sesión no afectan el promedio), acredite talleres equivalentes, registre evaluaciones de competencias y exporte a **Excel (`.xlsx`)**.

---

## 4. Graduación, Solvencia en Oficina, Diplomas y Cartas de Habilidades Blandas (`/graduacion`)
> **Momento de emisión:** las **Actas Oficiales y los Diplomas se emiten al culminar cada curso/cohorte**, **no** al final de cada mes *(las Cartas de Asistencia IMAS sí se emiten mensualmente)*.
- **Modo Solvencia Física en Oficina (cuando Finanzas y Caja está apagado):** si el módulo `finanzas` se encuentra desactivado, tanto **Coordinación Académica** como **Coordinadora de Área** pueden recibir la constancia física de solvencia de la alumna en oficina y pulsar **`Marcar Solvencia Entregada`** en el Paso 1 (con referencia opcional y registro en auditoría) para habilitarla a graduación.
1. **Actualizar Consecutivos:** coordine con Dirección el **Tomo**, **Folio**, **Asiento** y **N.° de Acta** vigentes del libro físico.
2. **Flujo en 2 Pasos (1 Acta Oficial por Curso al Culminar la Cohorte):**
   - **Paso 1 (`Borrador`):** al culminar el curso, seleccione la cohorte, revise elegibilidad de nota, asistencia y solvencia (en Caja o en oficina), y apruebe individualmente cada alumna elegible. *(Excepciones de solvencia son exclusivas de Dirección).*
   - **Paso 2 (`Envío Definitivo del Acta del Curso`):** emite **1 sola Acta oficial para toda la cohorte**, asigna **1 Asiento único por alumna** y otorga automáticamente el **Diploma de Excelencia Académica** (colores SURÍ) al mejor promedio del curso.
3. **Plantillas Gráficas por Curso:** suba fondos personalizados por curso para Diplomas de Egreso y Excelencia.
4. **Impresión en Lote (1 Hoja Exacta por Alumna):**
   - **`Diplomas del Curso PDF`:** genera todos los diplomas de la cohorte en un solo PDF carta horizontal (**1 hoja por diploma**, incluyendo el de Excelencia).
   - **`Cartas Habilidades Blandas (por curso o individual)`:** valida el `%` mínimo institucional (defecto `80%`), imprime en **1 hoja carta vertical por alumna** y lleva siempre las **2 firmas fijas: Directora + Coordinadora Académica**.

---

## 5. Control IMAS Completo, Validación de Asistencia Docente y Soporte de Claves (`CeCap1234*`) *(Coordinación Académica)*
Coordinación Académica cuenta con acceso completo (**ver y gestionar**) en **Control IMAS (`/imas`)** y validación docente en **`/personal`**:
1. **Vincular Alumnas IMAS:** desde la pestaña `Matriz Mensual por Alumna`, vincule cualquier alumna activa que reciba patrocinio del IMAS.
2. **Registrar Abonos Mensuales IMAS (9 Rubros):** cargue en una sola operación los abonos depositados por el IMAS en los **9 rubros** (*Matrícula, Mensualidades, Seminarios, Talleres, Equipos, Materiales, Seguro de Accidentes, Graduación y Otros con detalle obligatorio*), con opción de aplicar Matrícula/Mensualidad automáticamente a Caja o dejarlo solo en control IMAS si ya vino de Xero.
3. **Historial y Anulación Auditada:** consulte cada depósito y, en caso de error, utilice **`Anular`** con motivo obligatorio (sin borrado físico).
4. **Excel Mensual (General y por Alumna):** descargue el libro `.xlsx` de 3 hojas (`Matriz Mensual IMAS`, `Detalle de Abonos`, `Resumen por Rubro`) para todo el mes o individual para una alumna.
5. **Cartas Mensuales de Asistencia IMAS:** seleccione **`Coordinadora Académica`** (o Directora / Asistente Administrativo) como firmante, registre observaciones y entrega, y descargue la carta individual (`Descargar PDF`) o el **Lote Completo del Mes** (1 hoja Carta por alumna).
6. **Validación de Asistencia Docente (`/personal` → `Asistencia Docente`):** revise las asistencias técnicas (horas) y de Habilidades Blandas (tarifa única) reportadas por las profesoras y pulse **`✓ Validar`** o **`Rechazar`** (con motivo auditado).
7. **Soporte de Acceso (`/panel`):** borre la clave olvidada de cualquier alumna, profesora o usuario no `super_admin` y asígnele automáticamente **`CeCap1234*`**.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
