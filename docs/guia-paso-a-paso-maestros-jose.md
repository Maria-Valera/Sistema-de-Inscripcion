# Guía Paso a Paso: ¿Qué hace cada Maestro de José?

Esta guía explica de forma práctica y paso a paso cómo funciona cada uno de los **4 maestros de José** (ubicados bajo el menú **MAESTROS DE NOTAS → Notas**), qué problema resuelve y cómo operarlos en orden lógico.

> **Orden recomendado de configuración:**
> **1. Planes de Estudio (Pensums)** → **2. Malla Curricular** *(desde cada Pensum)* → **3. Reglas de Conversión** → **4. Menciones y Ciclos**

---

## 1. Planes de Estudio (Pensums)

**Ruta:** `MAESTROS DE NOTAS → Notas → Planes de Estudio (Pensums)` (`/admin/pensums`)

### ¿Qué hace este maestro?
Administra los **planes de estudio oficiales del MPPE** (por ejemplo, `31059` o `31060`), indicando desde qué año están vigentes, si ya caducaron o siguen activos, y sirve como punto de entrada obligatorio para gestionar la **Malla Curricular** de cada plan.

### Paso a paso
1. **Consultar y filtrar pensums:**
   - Al entrar verás el listado paginado con Código MPPE, Nombre, Vigencia (`Año inicio` y si está vigente o histórico), cantidad de asignaturas en su malla, secciones asociadas y estado.
   - Usa la barra de búsqueda (por código o nombre) y el filtro de estado (`Vigentes`, `Inactivos`, `Caducados`) para localizar un plan específico.
2. **Crear un nuevo Plan de Estudio (`+ Nuevo Plan`):**
   - Haz clic en el botón **Nuevo Plan**.
   - Ingresa:
     - **Código MPPE** *(obligatorio, exactamente 5 dígitos únicos, ej. `31059` o `31060`)*.
     - **Nombre del Plan** *(obligatorio, máx. 150 caracteres)*.
     - **Año de Inicio** *(obligatorio, año en que entró en vigencia)*.
     - **Año de Fin** *(opcional: déjalo vacío si el plan está actualmente **Vigente**; si ingresas un año, el plan pasa a ser histórico/caducado)*.
     - **Descripción o Referencia Legal** *(opcional, ej. Circular N° 01 o N° 02)*.
     - Interruptor **Plan activo** (`status`).
   - Al guardar, el sistema normaliza los espacios, interpreta `Año de Fin` vacío como `null` (vigente) y registra el pensum.
3. **Ver detalles, editar o eliminar un Pensum (menú de acciones `⋮`):**
   - **Ver detalles:** Abre el modal informativo con la descripción legal, ventana de edición (5 días hábiles), conteo de materias y acceso directo a la malla del pensum.
   - **Activar Plan (Un solo pensum activo):** Desde el menú `⋮` de un pensum inactivo puedes elegir **Activar Plan**, indicando si el cambio ocurre al **inicio de nuevo año escolar** o a **mitad del año escolar** (en este último caso, protege las inscripciones y cargas académicas existentes y exige que el nuevo plan tenga malla activa y reglas de conversión registradas). Al activarlo, los demás planes se desactivan automáticamente.
   - **Editar / Desactivar / Borrar:** Disponible únicamente dentro de los **5 días hábiles** posteriores a la creación del pensum (`created_at`) y en el año escolar actual (en años anteriores queda bloqueado en solo lectura). Vencido el plazo, el pensum pasa a **Solo lectura** (solo se pueden ver sus datos y su malla).
   - Dentro del plazo, si el pensum **no** tiene dependencias se elimina; si **ya tiene** asignaturas en su malla, secciones o reglas de conversión asociadas, el sistema lo desactiva (`status = false`) para proteger el historial académico.
4. **Ir a la Malla Curricular del Pensum:**
   - Haz clic sobre el contador de materias de la fila (`X mat.`), en **Ver Malla Curricular** dentro del menú `⋮`, o en **Ir a la Malla Curricular** dentro del modal de detalles.
   - Esto abre la vista exclusiva de la malla para ese pensum seleccionado.

---

## 2. Malla Curricular (por Pensum)

**Ruta:** Se accede **únicamente desde Planes de Estudio (Pensums)** → botón/enlace de malla de un pensum (`/admin/pensums/{pensum}/malla`).

### ¿Qué hace este maestro?
Define **qué asignaturas (Áreas de Formación) se cursan en cada grado/año escolar** dentro de un pensum específico, con su código curricular, carga horaria, escala de evaluación (`Numérica 1-20` o `Literal A-E`), nota mínima aprobatoria, componente y orden en el boletín.

### Paso a paso
1. **Revisar la malla de un Pensum:**
   - Al abrir la malla desde un pensum, el **Plan de Estudio queda bloqueado** a ese pensum para evitar confusiones entre planes.
   - Si deseas consultar otro pensum, haz clic en **Volver a Pensums** y selecciona el otro plan.
   - Las materias aparecen agrupadas por grado (`1er Año`, `2do Año`, etc.) y ordenadas según el campo **Orden**.
   - Para materias con escala **Literal (A-E)**, la columna **Mínima** muestra **`C`**; para las numéricas muestra el puntaje (ej. **`10 pts`**).
2. **Filtrar dentro de la malla:**
   - Filtra por **Grado / Año Escolar** o busca por nombre/siglas del área de formación.
3. **Crear un Área de Formación nueva sin salir de la malla (opcional):**
   - Si al ir a asignar una materia ves que todavía no existe en el catálogo de **Áreas de Formación**, abre `+ Nueva Asignatura` y haz clic en **`+ Nueva Área`**.
   - Se abrirá el modal **Nueva Área de Formación** (Nombre, Código numérico, Siglas, Bloques Semanales y Aula opcional).
   - Al guardar, el área queda registrada como activa y regresas automáticamente a la malla del mismo pensum para poder seleccionarla.
4. **Asignar una nueva asignatura a la malla (`+ Nueva Asignatura`):**
   - El campo **Plan de Estudio (Pensum)** viene preseleccionado y bloqueado al pensum actual.
   - Selecciona:
     - **Nivel Académico (Grado)** *(obligatorio)*.
     - **Área de Formación** *(obligatorio; no puede repetirse la misma área en el mismo pensum y grado)*.
     - **Horas / Bloques** *(carga horaria semanal, 1–20; si se deja vacío al guardar, el controlador toma `bloques_semanales` del Área de Formación)*.
     - **Escala Evaluativa** *(Numérica `1-20` o Literal `A-E`)*.
       > **Regla MPPE validada automáticamente:** La escala **Literal** solo se permite para **Orientación y Convivencia (`OC`)**, **Grupos de Creación, Recreación y Producción (`PGCRP`/`GCRP`)** y **Orientación Vocacional (`OV`)**. Si se intenta usar escala literal en otra materia, el sistema rechaza el guardado con un mensaje explicativo.
     - **Nota Aprobatoria** *(por defecto toma la configurada en `Configuración de Evaluación`, ej. `10.00`)*.
     - **Orden en Boletín** *(1–100)* y **Componente Curricular** *(ej. `Formación General`)*.
   - Al guardar, se genera automáticamente el `codigo` interno si está vacío y regresa a la vista de malla de ese mismo pensum.
5. **Ver, editar o remover una asignatura (`⋮`) — Regla de 5 días hábiles:**
   - **Ver detalles:** Muestra la ficha completa de la materia (en escala literal muestra `C (Literal)` como nota aprobatoria y el estado de la ventana de edición).
   - **Ventana de 5 días hábiles:** Tanto la creación de asignaturas en la malla como la edición o remoción de las existentes solo están habilitadas durante los **5 días hábiles** posteriores a la creación (del pensum y de la asignatura). Pasado ese plazo, la malla pasa a **modo solo lectura** (únicamente consulta).
   - **Editar (dentro del plazo):** Permite ajustar grado, área, horas, escala, nota aprobatoria, componente, orden y estado manteniendo bloqueado el pensum.
   - **Remover (dentro del plazo):** Si la asignatura ya está vinculada a registros de prosecución de estudiantes (`prosecucion_areas`), el sistema la **desactiva** (`status = false`) para no romper el historial; de lo contrario, la elimina de la malla.

---

## 3. Reglas de Conversión entre Pensums

**Ruta:** `MAESTROS DE NOTAS → Notas → Reglas de Conversión` (`/admin/conversion-reglas`)

### ¿Qué hace este maestro?
Configura las **tablas de equivalencia y homologación entre un Pensum de Origen y un Pensum de Destino** (por ejemplo, transición de `31059` → `31060` según Circular N° 01 de enero 2024), indicando cómo se transforman o convalidan las calificaciones de un estudiante que cambia de plan de estudio.

### Tipos de regla disponibles
1. **`directa` (Homologación Directa):** Una única asignatura del pensum origen pasa su nota idéntica a la asignatura destino (**exige exactamente 1 área de origen**).
2. **`promedio` (Promedio de Asignaturas):** Dos o más asignaturas del pensum origen se promedian para obtener la nota de la asignatura destino (**exige al menos 2 áreas de origen**).
3. **`exonerada` (Exonerada — `EX`):** La materia destino se marca como exonerada sin tomar notas del pensum origen (**0 áreas de origen**).
4. **`no_cuenta` (No se toma en cuenta):** Aplica a materias del origen que no tienen equivalencia o no computan en el destino (ej. PGCRP); en este caso la materia destino puede quedar vacía y lleva **0 áreas de origen**.

### Paso a paso
1. **Explorar la matriz de conversión:**
   - Al entrar, se muestra la matriz filtrada por la transición activa (por defecto `31059 → 31060`, si existen en BD).
   - Usa el buscador rápido en vivo de la tabla o el botón **Filtrar** (panel lateral *Offcanvas*) para cambiar `Plan Origen`, `Plan Destino`, `Grado Destino` o `Tipo de Regla`.
2. **Crear una nueva Regla (`+ Nueva Regla`):**
   - **Sección Planes y Grado:** Selecciona `Plan Origen`, `Plan Destino` *(obligatorio que sean distintos)* y `Grado Destino`.
   - **Sección Materias y Regla:**
     - Selecciona la **Asignatura Resultante (Destino)** *(obligatoria salvo cuando el tipo es `No se toma en cuenta`)*. No puede duplicarse la misma combinación `(plan origen, plan destino, grado destino, área destino)`.
     - Selecciona el **Tipo de Regla**. Según el tipo elegido, el bloque **Asignaturas del Plan de Origen que aportan** muestra 1 fila (`directa`), 2 filas (`promedio`) o ninguna (`exonerada` / `no_cuenta`).
   - **Sección Base Legal:** Coloca la cita o referencia normativa (por defecto trae `"Equivalencia según Circular N° 01 del MPPE (enero 2024)"`) y marca si la regla está activa.
   - Al guardar, se ejecuta una transacción en BD que crea la regla en `conversion_reglas` y sus materias de origen en `conversion_regla_origens`.
3. **Ver, editar o eliminar (`⋮`):**
   - **Ver detalles:** Muestra la equivalencia completa (origen → destino, tipo de regla y base legal).
   - **Editar:** Actualiza la regla y reemplaza/sincroniza sus materias de origen dentro de una transacción.
   - **Eliminar:** Elimina la regla y en cascada sus registros de origen asociados.

---

## 4. Menciones y Ciclos

**Ruta:** `MAESTROS DE NOTAS → Notas → Menciones y Ciclos` (`/admin/menciones`)

### ¿Qué hace este maestro?
Administra el **catálogo oficial de Menciones y Códigos de Ciclo del MPPE** (Circular N° 02) que se asignan a las secciones para boletines, certificaciones y hojas de registro de título.

> **Regla MPPE destacada en pantalla:** Toda sección debe estar asociada a un Pensum. Si una sección **no** tiene mención asignada, el sistema imprime automáticamente asteriscos (`*****`) en certificaciones y registros de título, y usa el ciclo por defecto `50`.

### Paso a paso
1. **Consultar y buscar menciones:**
   - Lista todas las menciones registradas con su `Código`, `Nombre`, `Ciclo`, cantidad de secciones asociadas y estado.
   - Puedes filtrar usando el buscador por código, nombre o ciclo.
2. **Registrar una nueva Mención (`+ Nueva Mención`):**
   - Haz clic en **Nueva Mención**.
   - Completa:
     - **Código Mención** *(obligatorio, único, máx. 10 caracteres, ej. `01`, `02`)*.
     - **Código Ciclo** *(obligatorio, máx. 20 caracteres, por defecto `50` para Media General)*.
     - **Nombre de la Mención** *(obligatorio, máx. 100 caracteres, ej. `Educación Media General`)*.
     - Interruptor **Mención habilitada en el sistema** (`status`).
3. **Ver, editar o eliminar (`⋮`):**
   - **Ver detalles:** Muestra la ficha de la mención y cuántas secciones la utilizan.
   - **Editar:** Permite modificar código, ciclo, nombre y estado.
   - **Eliminar / Desactivar:** Si la mención **tiene secciones asociadas**, el sistema **no la elimina**: la desactiva (`status = false`) para preservar los boletines y certificados ya emitidos; si no tiene secciones, la elimina definitivamente.
4. **Asignación a Secciones:**
   - El controlador `MencionController::asignarSeccion()` (ruta `PUT admin/secciones/{seccion}/asignar-mencion`) permite vincular o actualizar el `pensum_id` (obligatorio) y la `mencion_id` (opcional) de una sección.
