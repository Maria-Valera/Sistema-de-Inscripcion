# Documentación de los Maestros de José

Este documento resume todos los archivos creados y modificados para implementar y ajustar los **4 maestros curriculares asignados a José** dentro del módulo de Notas (`MAESTROS DE NOTAS`):

1. **Planes de Estudio (Pensums)**
2. **Malla Curricular**
3. **Reglas de Conversión**
4. **Menciones y Ciclos**

---

## 1. Arquitectura Modular e Integración en el Sistema

Para evitar conflictos entre integrantes del equipo, la configuración de los maestros de José se aisló en archivos propios que son cargados automáticamente desde los archivos globales del proyecto:

| Capa | Archivo de José | Archivo global que lo carga |
| :--- | :--- | :--- |
| **Menú lateral** | `config/maestros/menu/jose.php` | `config/adminlte.php` |
| **Módulos y permisos** | `config/maestros/modulos/jose.php` | `config/modulos.php` |
| **Asignación de roles** | `config/maestros/roles/jose.php` | `config/roles_modulos.php` |
| **Rutas HTTP (`admin.*`)** | `routes/maestros/jose.php` | `routes/web.php` |
| **Breadcrumbs** | `routes/breadcrumbs/jose.php` | `routes/breadcrumbs.php` |
| **Vistas Blade** | `resources/views/admin/maestros/jose/...` | Controladores de José |

### Permisos y Roles Configurados
- **Módulos y permisos** (`config/maestros/modulos/jose.php`):
  - `pensums`: `pensums.ver`, `pensums.gestionar`
  - `malla_curricular`: `malla_curricular.ver`, `malla_curricular.gestionar`
  - `conversion_reglas`: `conversion_reglas.ver`, `conversion_reglas.gestionar`
  - `menciones`: `menciones.ver`, `menciones.gestionar`
- **Roles con acceso total (`*`)** (`config/maestros/roles/jose.php`): `Admin` y `Subdirectora`.
- **Menú lateral** (`config/maestros/menu/jose.php`): bajo la sección `'notas'` muestra **Planes de Estudio (Pensums)**, **Reglas de Conversión** y **Menciones y Ciclos** *(la entrada directa a Malla Curricular fue retirada del menú para obligar a entrar desde un Pensum específico)*.

---

## 2. Base de Datos (Migraciones y Tablas)

### Tablas nuevas y extensiones
1. **`pensums`** — `database/migrations/2026_11_06_100000_create_pensums_table.php`
   - `id`, `codigo` (`string(5)`, único — código oficial MPPE como `31059`, `31060`), `nombre` (`string(150)`), `descripcion` (`text`, nullable), `anio_inicio` (`unsignedSmallInteger`), `anio_fin` (`unsignedSmallInteger`, nullable — `null` indica pensum vigente), `status` (`boolean`).
2. **`grado_area_formacions` (Malla Curricular)** — `database/migrations/2026_11_06_110000_add_pensum_and_details_to_grado_area_formacions_table.php`
   - Se respaldó el índice de `grado_id`, se eliminó el índice único anterior `(grado_id, area_formacion_id)` y se agregaron:
     - `pensum_id` (`foreignId` hacia `pensums`, `cascadeOnDelete`)
     - `horas` (`unsignedTinyInteger`, nullable)
     - `nota_aprobatoria` (`decimal(4,2)`, default `10.00`)
     - `escala` (`enum('numerica', 'literal')`, default `'numerica'`)
     - `componente` (`string(100)`, nullable)
     - `orden` (`unsignedSmallInteger`, default `1`)
   - Nuevo índice único compuesto: `gaf_pensum_grado_area_unique` sobre `(pensum_id, grado_id, area_formacion_id)`.
3. **`conversion_reglas`** — `database/migrations/2026_11_06_120000_create_conversion_reglas_table.php`
   - `pensum_origen_id`, `pensum_destino_id` (FK a `pensums`), `grado_destino_id` (FK a `grados`), `area_destino_id` (FK nullable a `area_formacions`), `tipo_regla` (`enum('directa', 'promedio', 'exonerada', 'no_cuenta')`), `observacion` (`string(255)`, nullable), `status` (`boolean`).
   - Restricción única `conv_regla_destino_unique` sobre `(pensum_origen_id, pensum_destino_id, grado_destino_id, area_destino_id)`.
4. **`conversion_regla_origens`** — `database/migrations/2026_11_06_130000_create_conversion_regla_origens_table.php`
   - `conversion_regla_id` (FK a `conversion_reglas`, `cascadeOnDelete`), `grado_origen_id` (FK a `grados`), `area_origen_id` (FK a `area_formacions`).
   - Restricción única `conv_regla_origen_unique` sobre `(conversion_regla_id, grado_origen_id, area_origen_id)`.
5. **`menciones`** — `database/migrations/2026_11_06_140000_create_menciones_table.php`
   - `codigo` (`string(10)`, único), `nombre` (`string(100)`), `ciclo` (`string(20)`, default `'50'`), `status` (`boolean`).
6. **`seccions` (extensión)** — `database/migrations/2026_11_06_150000_add_pensum_and_mencion_to_seccions_table.php`
   - Se agregaron las llaves foráneas `pensum_id` (nullable, `cascadeOnDelete`) y `mencion_id` (nullable, `nullOnDelete`).

---

## 3. Modelos, Servicios y Relaciones (`app/Models/`, `app/Services/Academico/`)

- **`PensumMallaService.php` (`app/Services/Academico/PensumMallaService.php`)**:
  - `activarPensum(Pensum $pensum, string $momentoCambio)`: garantiza que **solo exista un pensum activo a la vez** (`DB::transaction`), bloquea cambios en años escolares de solo lectura y valida que un cambio a **mitad de año** (`mitad_anio`) tenga malla activa y reglas de conversión vigentes cuando existen cargas académicas o inscripciones activas.
  - `validarMallaUnicaActivaAlInscribir(int $gradoId)`: verifica en inscripción/prosecución que exista exactamente **un único pensum activo** y una malla curricular activa para el grado.
  - `guardarAreaEnMalla(array $data, ?GradoAreaFormacion $registro)`: valida año escolar activo y ventana de 5 días hábiles dentro de transacción.
- **`Pensum.php`**:
  - Relaciones: `mallas()` (`HasMany` a `GradoAreaFormacion`), `secciones()`, `conversionesOrigen()`, `conversionesDestino()`.
  - Método estático `activoActual()` y atributo calculado `es_vigente` (`status && is_null($this->anio_fin)`).
  - Scopes: `vigentes()` y `buscar()`.
  - Control de edición (5 días hábiles): constante `DIAS_HABILES_EDICION = 5` y métodos `fechaLimiteEdicion()` / `puedeEditarse()` basados en `created_at->addWeekdays(5)`.
- **`GradoAreaFormacion.php`**:
  - Campos fillable: `codigo`, `pensum_id`, `grado_id`, `area_formacion_id`, `horas`, `nota_aprobatoria`, `escala`, `componente`, `orden`, `status`.
  - Relaciones: `pensum()`, `grado()`, `area_formacion()`.
  - Scopes: `delPensum()`, `delGrado()`, `ordenados()`.
  - Generación automática de `codigo` al crear/actualizar si viene vacío.
  - Control de edición (5 días hábiles): constante `DIAS_HABILES_EDICION = 5` y métodos `fechaLimiteEdicion()` / `puedeEditarse()` (verifica tanto su propio `created_at` como que su `pensum` padre siga dentro de los 5 días hábiles).
- **`ConversionRegla.php` y `ConversionReglaOrigen.php`**:
  - Relaciones: `pensumOrigen()`, `pensumDestino()`, `gradoDestino()`, `areaDestino()`, `origenes()` (`HasMany` a `ConversionReglaOrigen`, con `gradoOrigen()` y `areaOrigen()`).
  - Atributo `nombre_tipo_regla` y scope `entrePlanes()`.
- **`Mencion.php`**:
  - Relaciones: `secciones()`.
  - Scopes: `activas()` y `buscar()`.
- **`Seccion.php` (modificado)**:
  - Se añadieron `pensum_id` y `mencion_id` en `$fillable`, relaciones `pensum()` y `mencion()`, y atributos auxiliares como `nombre_mencion_boletin` (devuelve `'*****'` si no hay mención) y el ciclo por defecto `'50'`.

---

## 4. Validaciones (`app/Http/Requests/`)

- **`PensumRequest.php`**: Normaliza espacios y convierte `anio_fin` vacío en `null` (pensum vigente); exige código de 5 dígitos único.
- **`MallaCurricularRequest.php`**:
  - Valida unicidad de `(pensum_id, grado_id, area_formacion_id)`.
  - Regla de negocio MPPE en `after()`: la escala `literal` únicamente se permite para áreas cuya sigla o nombre corresponda a **Orientación y Convivencia (OC)**, **Grupos de Creación, Recreación y Producción (PGCRP/GCRP)** u **Orientación Vocacional (OV)**.
- **`ConversionReglaRequest.php`**:
  - Exige que `pensum_origen_id` y `pensum_destino_id` sean distintos.
  - `area_destino_id` es obligatorio salvo cuando `tipo_regla === 'no_cuenta'`.
  - Los campos `origenes.*.grado_origen_id` y `origenes.*.area_origen_id` se validan como `nullable` (para no fallar cuando las filas ocultas del formulario envían valores vacíos) y el bloque `after()` verifica la cantidad exacta según la regla: `directa` = 1 origen, `promedio` = 2 o más orígenes, `exonerada` / `no_cuenta` = 0 orígenes.
- **`MencionRequest.php`**: Limpia espacios y valida código único (máx. 10 caracteres), nombre y ciclo.

---

## 5. Controladores y Rutas

### Rutas (`routes/maestros/jose.php`, prefijadas con `admin.` desde `routes/web.php`)
- **Maestro J1 (`PensumController`)**:
  - `GET pensums` → `admin.pensums.index` (`permission:pensums.ver`)
  - Resource `pensums` (`store`, `update`, `destroy`) (`permission:pensums.gestionar`)
- **Maestro J2 y J2b (`MallaCurricularController`)**:
  - `GET malla-curricular` → `admin.malla-curricular.index` (`permission:malla_curricular.ver`)
  - Resource `malla-curricular` (`store`, `update`, `destroy`) (`permission:malla_curricular.gestionar`)
  - `GET pensums/{pensum}/malla` → `admin.pensums.malla` (`permission:malla_curricular.ver`) — **vista dedicada por pensum**
  - `POST pensums/{pensum}/malla/store-area` → `admin.pensums.malla.storeArea` (`permission:malla_curricular.gestionar`) — **creación rápida de Área de Formación desde la malla**
- **Maestro J3 (`ConversionReglaController`)**:
  - `GET conversion-reglas` → `admin.conversion-reglas.index` (`permission:conversion_reglas.ver`)
  - Resource `conversion-reglas` (`store`, `update`, `destroy`) (`permission:conversion_reglas.gestionar`)
- **Maestro J4 (`MencionController`)**:
  - `GET menciones` → `admin.menciones.index` (`permission:menciones.ver`)
  - Resource `menciones` (`store`, `update`, `destroy`) (`permission:menciones.gestionar`)
  - `PUT secciones/{seccion}/asignar-mencion` → `admin.secciones.asignar-mencion` (`permission:menciones.gestionar`)

### Comportamiento clave de los Controladores (`app/Http/Controllers/`)
- **`PensumController.php`**: Filtros por búsqueda y estado (`vigentes`, `inactivos`, `caducados`), conteo de mallas y secciones; si un pensum tiene mallas, secciones o conversiones asociadas, al eliminar se desactiva (`status = false`) en lugar de borrarse.
- **`MallaCurricularController.php`**:
  - `showMalla(Pensum $pensum)`: Carga la malla filtrada exclusivamente para ese pensum, además de los grados, áreas de formación activas (`AreaFormacion`), aulas activas (`Aula`) y la configuración de evaluación activa (`obtenerConfigEvaluacionActiva()` sobre `ConfiguracionEvaluacion` para `notaAprobatoriaDefault`, `notaMinimaEval`, `notaMaximaEval`).
  - `store()`, `update()`, `destroy()`: Soportan `_redirect_to` para mantener al usuario dentro de `admin.pensums.malla`; si `horas` viene vacío, toman `bloques_semanales` desde `AreaFormacion`; en `destroy()`, si la asignatura está en uso en `prosecucion_areas`, la desactiva en lugar de eliminarla.
  - `storeAreaFormacion()`: Valida y crea una nueva `AreaFormacion` activa directamente desde la vista de malla y redirige de vuelta a `admin.pensums.malla`.
- **`ConversionReglaController.php`**: CRUD transaccional (`DB::transaction`) que guarda la regla en `conversion_reglas` y sincroniza sus orígenes en `conversion_regla_origens` cuando `tipo_regla` es `directa` o `promedio`.
- **`MencionController.php`**: CRUD de menciones (protección ante borrado si tiene secciones asignadas) y método `asignarSeccion()` para vincular `pensum_id` y `mencion_id` a una sección.

---

## 6. Vistas y Ajustes de Interfaz (`resources/views/admin/maestros/jose/`)

### Estructura de vistas
- **`pensums/`**: `index.blade.php` y `modales/{createModal, editModal, showModal}.blade.php`.
  - Tanto la tabla de `pensums/index.blade.php` como el modal `pensums/modales/showModal.blade.php` enlazan directamente a `route('admin.pensums.malla', $pensum)`.
- **`malla_curricular/`**:
  - `show.blade.php`: Vista dedicada de la malla de un pensum específico (sin selector para cambiar a otro pensum y con botón **Volver a Pensums**).
  - `index.blade.php`: Vista general conservada para compatibilidad de rutas y pruebas.
  - `modales/createModal.blade.php`: Soporta `$lockedPensum` (bloquea el pensum y envía `_redirect_to`), incluye el botón **Nueva Área** para abrir `modalCrearAreaFormacionDesdeMalla` y carga las áreas activas desde `AreaFormacion`.
  - `modales/editModal.blade.php`: Soporta `$lockedPensum` bloqueado y `_redirect_to`.
  - `modales/showModal.blade.php`: Muestra el detalle de la asignatura (mostrando `C (Literal)` como nota aprobatoria en escala literal).
  - `modales/createAreaFormacionModal.blade.php`: Modal verde integrado en `show.blade.php` para crear un `AreaFormacion` sin salir de la malla del pensum.
  - En las tablas de `show.blade.php` e `index.blade.php`: se dejó únicamente el nombre del grado en los separadores (`1er Año`, `2do Año`, etc.), se muestra `C` en la columna **Mínima** para asignaturas literales y se ocultó la columna **Estado** de la tabla.
- **`conversion_reglas/`**: `index.blade.php` y `modales/{createModal, editModal, showModal}.blade.php`.
  - En `createModal.blade.php` se añadió un bloque de alerta para renderizar errores de validación (`$errors->any()`) cuando se reabre el modal tras un envío inválido.
- **`menciones/`**: `index.blade.php` y `modales/{createModal, editModal, showModal}.blade.php`.

---

## 7. Seeders y Pruebas Automatizadas

### Seeders (`database/seeders/`)
- `PensumSeeder.php`
- `MallaCurricularSeeder.php`
- `ConversionReglasSeeder.php`
- `MencionSeeder.php`

### Pruebas Feature (`tests/Feature/`)
- `PensumTest.php`
- `MallaCurricularTest.php`
- `ConversionReglaTest.php`
- `MencionTest.php`
