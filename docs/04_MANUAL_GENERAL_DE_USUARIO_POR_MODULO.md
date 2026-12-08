<p align="center">
  <img src="../public/images/logo-emgb-campus.png" alt="EMGB Campus" height="64">
</p>

# 04 — Manual General de Usuario de EMGB Campus (Módulo por Módulo)
### Excelencia, Método, Gestión y Bienestar · Edición CeCap SURÍ (Costa Rica) v3.0
> © 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.

Este manual describe la operación completa de **EMGB Campus**, recorriendo paso a paso cada uno de los **14 módulos** del sistema. Para guías enfocadas exclusivamente en un cargo específico, consulte la carpeta [`manuales_usuario/`](manuales_usuario/).

---

## Módulo 1 — Acceso, Primer Ingreso, MFA (2FA), Correo de Recuperación y Clave Temporal (`CeCap1234*`)
- **Ingreso (`/login`):** ingrese con su correo institucional (`@proyectosuri.org` para personal interno, o correo personal para alumnas) y su contraseña.
- **Primer ingreso obligatorio (`/cambiar-contrasena`):**
  1. Todo usuario recién creado o al que se le haya restablecido la clave es redirigido automáticamente a **Actualizar Contraseña**.
  2. Debe registrar un **Correo electrónico de recuperación** personal (ej. `nombre@gmail.com`, distinto a su correo `@proyectosuri.org`), ingresar la clave temporal (ej. `CeCap1234*`) y definir una nueva contraseña de mínimo 8 caracteres.
- **Verificación en Dos Pasos — MFA / 2FA (`/mfa/configurar` y `/mfa/verificar`):**
  - Viene **activada por defecto** para los 6 roles internos operativos (*Dirección, Secretaría, Administración/Caja, Coordinación Académica, Coordinador de Área y Profesora*) y **desactivada por defecto** para **`super_admin`** y **`alumna`**.
  - En el primer acceso, escanee el código QR con **Google Authenticator**, **Microsoft Authenticator** o **Authy**, ingrese el código de 6 dígitos y guarde sus **8 códigos de respaldo** (de un solo uso).
  - Si cambia o pierde su celular, **Dirección** o **Super Admin** puede restablecer su MFA desde `/direccion` → Tab 2.
- **Recuperación Dual (`/recuperar-contrasena`):** puede recuperar acceso con su correo institucional o con su correo de recuperación mediante **Enlace por correo** o **Validación de identidad** (correo + cédula/DIMEX + teléfono).
- **Borrado y restablecimiento rápido de clave (`CeCap1234*`):** si un usuario olvida su contraseña, **Dirección**, **Coordinadora Académica** o **Asistente Administrativo** puede borrar la clave desde **`/panel`** (*Soporte de Acceso*) o **`/direccion` → Usuarios** (`Restablecer clave (CeCap1234*)`). La clave queda automáticamente en **`CeCap1234*`** con cambio obligatorio en el siguiente ingreso.

---

## Módulo 2 — Portal Público de Inscripción en Línea (`/inscripcion`) y Verificación QR (`/verificar/{token}`)
- **Inscripción en Línea 24/7:**
  1. Seleccione un curso o programa abierto y revise fechas, horario, modalidad y costos.
  2. Complete sus datos personales (el sistema valida el parámetro institucional de género, formato de cédula/DIMEX, nivel educativo mínimo y correo válido).
  3. Adjunte los documentos requeridos (PDF, JPG, PNG o WebP hasta 25 MB). Si le falta un documento, puede enviar la solicitud como **`Documentación Pendiente`** y retomar la carga más tarde con su cédula y número de solicitud.
  4. Si el grupo alcanzó su cupo máximo, la solicitud se registra automáticamente en **Lista de Espera en Línea** en estricto orden de ingreso.
  5. Al finalizar obtiene su **Número de Solicitud** y puede descargar/imprimir su **Planilla Oficial PDF** (válida durante el plazo provisional de 7 días).
- **Verificación Pública QR (`/verificar/{token}`):** cualquier empleador o institución que escanee el código QR de un Diploma emitido por CeCap SURÍ verifica al instante su autenticidad, curso, fecha, Tomo/Folio/Asiento y sello de **Excelencia Académica** (si aplica).

---

## Módulo 3 — Panel Principal Interactivo (`/panel`)
- **8 Tarjetas KPI Clicables:** *Alumnas Registradas*, *Admisiones Pendientes*, *Matrículas Activas*, *Recaudación del Mes*, *Cohortes Abiertas/Curso*, *Cargos en Morosidad*, *Graduadas Emitidas* y *Colaboradores Activos*. Al hacer clic en cualquier tarjeta se despliega debajo el listado real de registros y el acceso directo al módulo.
- **Soporte de Acceso (`CeCap1234*`):** tarjeta exclusiva para **Dirección**, **Coordinación Académica** y **Asistente Administrativo** que permite seleccionar cualquier usuario activo (excepto `super_admin`) y restablecer su clave a **`CeCap1234*`**.
- **Portal de Alumnas:** si el usuario tiene perfil exclusivo de `alumna`, visualiza únicamente sus matrículas, notas, asistencia, recibos de pago y descarga de Planilla/Constancias PDF.

---

## Módulo 4 — Módulo Académico (`/academico`)
- **Categorías Académicas:** cree y organice áreas de formación y asigne coordinadores de categoría.
- **Cursos, Programas y Técnicos:** cree cursos (`Curso Corto`, `Programa`, `Curso Técnico`), defina nota mínima, `%` asistencia mínima, nivel educativo requerido, documentos obligatorios, materias/módulos y la **Coordinadora del Curso** (firmante de Actas y Diplomas). Soporta **edición inline** (conservando código inmutable), **duplicación incremental** y **cierre institucional con notificación por correo**.
- **Cohortes / Ediciones y Horarios Anti-Choque:** configure fechas, cupo máximo, matrícula, mensualidad, número de cuotas, aula y profesora. El motor PostgreSQL `GiST` bloquea automáticamente cualquier choque de horario en la misma aula o con la misma profesora.

---

## Módulo 5 — Admisiones y Matrícula (`/admisiones`)
- **Cola de Admisiones:** revise preinscripciones en línea, verifique o suba adjuntos privados (con verificación SHA-256), asigne **Patrocinante (IMAS)** y `%` de beca, confirme la matrícula (generando automáticamente el plan de cobros en Finanzas **cuando el módulo Finanzas está activo**), gestione **Lista de Espera** o registre **Rechazos / Reaperturas** con motivo auditado.
- **Matrícula Presencial:** asistente paso a paso con verificación previa de disponibilidad de cupo, validación de duplicidad por cédula y emisión inmediata de Planilla PDF.
- **Directorio Confirmado de Alumnas:** listado oficial de alumnas confirmadas/activas con edición controlada.

---

## Módulo 6 — Seguimiento Académico (`/seguimiento`)
- **Asistencia Versionada por Materia (Cualquier Dispositivo):** las profesoras pueden pasar lista **desde cualquier dispositivo (computadora, tablet o celular)** por fecha, curso, cohorte y materia (`Presente`, `Tardía`, `Justificada`, `Ausente`). Todo cambio posterior crea una nueva versión auditada (sin sobrescribir historial) y permite exportar a **Excel (`.xlsx`)**.
- **Mi Asistencia Docente:** las profesoras registran sus clases técnicas (con cantidad de horas) o sesiones de Habilidades Blandas (tarifa única) desde cualquier dispositivo; quedan en estado **Pendiente** hasta ser validadas por Dirección, Coordinación, Secretaría o Asistente Administrativa.
- **Evaluaciones y Notas:** configure los rubros de evaluación (con tope estricto de `100%`), califique por lote a todo el grupo y aplique **Rectificaciones inline** auditadas cuando sea necesario.
- **Habilidades Blandas (Semanal y Evaluaciones):** lleve la asistencia semanal transversal por alumna (las semanas sin sesión no penalizan), acredite talleres equivalentes, registre evaluaciones de competencias y exporte a **Excel (`.xlsx`)**.

---

## Módulo 7 — Finanzas y Caja (`/finanzas`)
- **Caja y Abonos (Prelación Estricta):** al cobrar, EMGB Campus aplica siempre **`1.º Matrícula completa → 2.º Mensualidad más antigua`**. Use **`Distribuir por Prelación`** para repartir cualquier monto parcial o total y emitir el recibo oficial **`REC-YYYY-NNNNN`** en PDF.
- **Importar Informe de Xero (`Importar Xero`):** cargue archivos **`.xlsx`** o **`.csv`** exportados desde **Xero** (`Account Transactions` o `Paid Invoices`), revise la vista previa conciliada (con asignación manual para filas sin nombre y bloqueo automático de duplicados) y confirme para emitir todos los recibos en lote.
- **Becas con Umbral de Dirección:** las becas nunca alteran el Monto Bruto; si superan el umbral parametrizado (defecto `≥ 80%`), quedan pendientes de autorización inline de **Dirección**.
- **Pagadores / Patrocinantes:** gestione IMAS, empresas o terceros y exporte el **Excel de 3 hojas**.
- **Morosidad y Reversos:** vencimiento parametrizable (defecto día **15**) con recargo único de morosidad **parametrizable en Dirección (defecto `10%`, `0%` desactiva mora)** sobre mes vencido (no acumulativo y nunca sobre matrícula). Los recibos nunca se borran: solo se **Reversan** con motivo formal.

---

## Módulo 8 — Control IMAS (`/imas`)
- **Matriz Mensual por Alumna × 9 Rubros:** gestione mensualmente (habilitado para Dirección, Coordinación Académica, Secretaría y Administración/Caja) los abonos del IMAS en la cuenta de SURÍ por alumna en los **9 rubros**:
  1. Matrícula · 2. Mensualidades · 3. Seminarios · 4. Talleres · 5. Equipos · 6. Materiales · 7. Seguro de Accidentes · 8. Graduación · 9. **Otros** *(detalle obligatorio)*.
- **Registro Rápido Multi-Rubro:** cargue varios rubros de una misma transferencia bancaria en un solo paso, con opción de aplicar Matrícula/Mensualidad automáticamente a Caja (o dejar desmarcado si ya vino de Xero).
- **Historial y Anulación Auditada:** política de cero borrado físico (solo **`Anular`** con motivo).
- **Excel Mensual (General y por Alumna):** descargue el reporte `.xlsx` de 3 hojas para todo el mes o individual para una alumna específica.
- **Cartas Mensuales de Asistencia IMAS:** calcule automáticamente el nivel mensual de asistencia (regular + Habilidades Blandas), elija quién firma (**Directora**, **Coordinadora Académica** o **Asistente Administrativo**), agregue observaciones, marque como **`Entregada`** y descargue **por alumna** (`Descargar PDF`) o en **Lote Completo del Mes** (**1 hoja tamaño Carta por alumna**).

---

## Módulo 9 — Graduación y Diplomas (`/graduacion`)
> **Momento de emisión:** las **Actas Oficiales y los Diplomas se emiten al culminar cada curso o cohorte**, **no** al final de cada mes *(únicamente las Cartas de Asistencia IMAS son mensuales)*.
- **Modo Solvencia Física en Oficina CeCap (cuando Finanzas y Caja está desactivado):** si la institución apaga el módulo `finanzas` en Configuración, las alumnas a graduarse entregan su constancia física de solvencia en oficina de CeCap. **Directora, Coordinadora Académica, Coordinadora de Área, Secretaría o Asistente Administrativo** pueden pulsar **`Marcar Solvencia Entregada`** (con referencia opcional y trazabilidad en auditoría) directamente en el Paso 1 para habilitarlas a graduación.
- **Consecutivos Históricos:** ajuste **Tomo**, **Folio**, **Asiento** y **N.° de Acta** según los libros físicos actuales de CeCap.
- **Flujo en 2 Pasos (1 Acta por Curso al Culminar la Cohorte):**
  - **Paso 1 (`Borrador`):** al culminar el curso, revise elegibilidad (nota, asistencia y solvencia en Caja o en oficina) y apruebe individualmente a cada alumna (con opción de **Excepción de Solvencia** exclusiva de Dirección).
  - **Paso 2 (`Envío Definitivo del Acta del Curso`):** consolida todas las aprobadas de la cohorte bajo **1 sola Acta oficial** con **1 Asiento único por alumna** y marca automáticamente **Excelencia Académica** al promedio más alto.
- **Plantillas Gráficas por Curso:** cargue fondos personalizados por curso para Diplomas de Egreso y Excelencia.
- **Descarga en Lote por Curso (1 Hoja por Alumna):**
  - **Diplomas del Curso PDF** (carta horizontal: 1 hoja por diploma de egreso + 1 hoja de Excelencia en colores SURÍ).
  - **Cartas de Habilidades Blandas** (individual y en lote por curso, carta vertical 1 hoja por alumna, mínimo parametrizable, firmadas siempre por **Directora + Coordinadora Académica**).

---

## Módulo 10 — Colaboradores (`/personal`)
- **Registro con Dominio `@proyectosuri.org` y Correo de Recuperación:** todo colaborador (Profesora, Administrativo o Mixto) debe registrarse con su correo institucional **`@proyectosuri.org`**, su correo de recuperación personal, identificación obligatoria y, para docentes, **Atestados Profesionales obligatorios**.
- **Contratos y Tarifas Parametrizables (Planilla vs Servicios Profesionales CR):**
  - **Planilla Laboral CR:** CCSS 10.67%, BP 1%, Renta, Aguinaldo, Vacaciones y emisión de **Comprobante PDF**.
  - **Servicios Profesionales CR:** soporta **tarifa parametrizable por hora de Clase Técnica** y **tarifa única parametrizable por sesión de Habilidades Blandas** (valores globales en Dirección y personalizables por contrato).
- **Asistencia Docente y Validación:** pestaña **`Asistencia Docente`** donde **Dirección, Coordinación Académica, Secretaría o Asistente Administrativa** validan o rechazan (con motivo auditado) las asistencias de profesoras. Al liquidar un pago de Servicios Profesionales, **`Cargar Asistencias Validadas`** suma automáticamente horas técnicas + sesiones de Habilidades Blandas.
- **Anexo Obligatorio de Factura Electrónica CR (Sin Generar Recibo):** en Servicios Profesionales **no se genera recibo institucional**; se adjunta la **Factura Electrónica CR emitida por la profesora** (PDF y/o XML Hacienda). El sistema valida clave numérica de 50 dígitos (`506...`), XML y `TotalComprobante` (si se sube XML) y **bloquea facturas duplicadas** (por clave, consecutivo y hash SHA-256).

---

## Módulo 11 — Talleres y Actividades (`/actividades`)
- Cree talleres, seminarios o charlas institucionales, defina créditos equivalentes para Habilidades Blandas, inscriba alumnas o externas (detectando automáticamente cobertura **IMAS**) y registre asistencia.

---

## Módulo 12 — Repositorio Documental (`/documentos`)
- **Manuales Oficiales EMGB Campus v3.0:** descargue los **7 manuales oficiales de usuario** (Manual General + 6 Manuales por Rol) en **PDF**, **Word Editable (`.docx`)** o paquete completo **`.zip`**. *(Los 3 manuales técnicos/despliegue/pruebas están reservados exclusivamente para Super Administrador como protección de propiedad intelectual; las alumnas ven únicamente su manual estudiantil).*
- **Documentos Institucionales:** biblioteca privada de documentos institucionales y reglamentos con versionado, huella criptográfica SHA-256 y descarga protegida por sesión.

---

## Módulo 13 — Expediente Alumnas 360° (`/consultas`)
- Ventanilla única para buscar cualquier alumna por nombre, cédula o código y consultar en una sola vista sus matrículas, asistencia, calificaciones, habilidades blandas, estado de cuenta, recibos, diplomas y adjuntos privados.

---

## Módulo 14 — Dirección y Gobernanza (`/direccion`)
- **Tab 1 (KPIs y CSV):** tablero ejecutivo y exportaciones CSV UTF-8 BOM.
- **Tab 2 (Usuarios y 8 Roles):** alta de usuarios desde Colaboradores, edición inline (con sincronización), **política individual de MFA** (`Heredar del rol` / `Obligatorio` / `Exento`), botón **`Restablecer MFA`**, permisos personalizados, clonación segura y **`Restablecer clave (CeCap1234*)`**.
- **Tab 3 (Auditoría):** bitácora inmutable *append-only* filtrable por módulo.
- **Tab 4 (Picklists CR):** administración de listas desplegables sin tocar código.
- **Tab 5 (Configuración Institucional):** datos generales, parámetros financieros (**umbral de beca**, **`%` parametrizable de recargo único de mora**, día de vencimiento), **tarifas parametrizables de Servicios Profesionales** (hora clase técnica y tarifa única Habilidades Blandas), **`%` Habilidades Blandas**, **Verificación en Dos Pasos (MFA) parametrizable por rol** (defecto activo en los 6 roles internos; desactivado en `super_admin` y `alumna`), firmantes (**Directora**, **Coordinadora Académica**, **Asistente Administrativo**) y activación global de módulos.

---
© 2026 **Soluciones EMGB, Ltda.** Todos los derechos reservados.
