# Módulo Calidad · Gestión documental

Repositorio de documentos PDF de la organización. Cada documento tiene un radicado único, metadatos, versiones y permisos que se heredan por carpeta. El módulo extrae el texto de los PDF para buscarlos por contenido y avisa por correo cuando se acerca la fecha de vencimiento de un documento.

- URL: `/calidad`. Nombres de ruta: `calidad.*`. Tablas: `cal_*`.
- Menú: se muestra con el permiso `menu.calidad` (`resources/views/layouts/actions/calidad.blade.php`).

---

## 1. Conceptos

| Concepto | Qué es |
|---|---|
| **Área** | Un área del SGRH (`sgrh_areas`). Su `codigo` (SIS, CON, TH, RET…) forma parte del radicado. |
| **Miembro de área** | Fila de `cal_area_usuario` con el rol `consulta`, `editor` o `responsable`. Se administra en *Calidad → Usuarios por área*. |
| **Carpeta** | Árbol con una ruta guardada en `path` (`/1/5/12/`). Las carpetas raíz tienen un área dueña. |
| **Documento** | PDF con metadatos. Pertenece a un área y a una carpeta, y ninguna de las dos es opcional. El área y el tipo no se pueden cambiar porque forman el radicado. |
| **Radicado** | `{AREA}-{TIPO}-{AÑO}-{CONSECUTIVO}`, por ejemplo `SIS-MAN-2026-0001`. El consecutivo es atómico por área, tipo y año (`cal_radicado_consecutivos`, `INSERT … ON DUPLICATE KEY UPDATE`). |
| **Versión** | Cada PDF subido (`cal_versiones`). La vigente es la de número más alto. El archivo vive en el disco configurado, nunca en `public`. |
| **Fragmentos** | Texto por página de la versión vigente (`cal_fragmentos`, índice FULLTEXT). |
| **Auditoría** | `cal_auditoria`. Registra cada consulta, descarga, cambio, permiso, aviso y limpieza. Se consulta en *Calidad → Auditoría*. |

## 2. Permisos

### 2.1 Qué pantallas usa cada persona (Spatie, Matriz de Permisos)

Los permisos se definen en `App\Services\Calidad\CalidadAcceso`, que es la única fuente. `CalidadPermissionsSeeder` los crea.

| Permiso | Para qué |
|---|---|
| `menu.calidad` / `calidad.acceder` | Ver el menú y entrar al módulo (explorador y búsqueda). |
| `calidad.documentos.escribir` | Subir, editar, versionar y eliminar. Sin este permiso nadie pasa del nivel «Descargar». |
| `calidad.documentos.administrar` | **Administrador documental**: ve y gestiona todo. Sus acciones quedan marcadas como tales en la auditoría. |
| `calidad.carpetas.gestionar` | Crear carpetas raíz. |
| `calidad.catalogos.gestionar` | Tipos documentales, series y estados. |
| `calidad.areas.gestionar` | Asignar usuarios a áreas y su rol. |
| `calidad.auditoria.ver` | Consultar la auditoría. |

Roles de referencia: `calidad.admin`, `calidad.gestor`, `calidad.editor` y `calidad.usuario`. En la práctica los permisos se combinan en los perfiles desde la Matriz de Permisos.

El middleware `calidad.autorizacion` niega por defecto cualquier ruta del módulo que no esté en su mapa.

### 2.2 Qué documentos ve o modifica cada persona (herencia por carpeta)

Hay cinco niveles: **Ver** (ficha sin PDF) < **Descargar** < **Editar** < **Eliminar** < **Administrar**.

- Los permisos se asignan a un área, a un usuario o a «Todos» sobre una carpeta o un documento (`cal_permisos`).
- Las subcarpetas y los documentos **heredan** de su carpeta (`hereda_permisos`). Con «Dejar de heredar» se copian los permisos y desde ahí se editan aparte. «Restaurar herencia» vuelve a usar los de la carpeta.
- Las carpetas raíz siempre tienen permisos propios. Al crear una, su área dueña recibe «Administrar».
- **El nivel efectivo es el máximo** entre:
  - el permiso directo del usuario;
  - el permiso de cada una de sus áreas, limitado por su rol en ella: consulta hasta Descargar, editor hasta Eliminar, responsable sin límite;
  - el permiso de «Todos».
- **Mínimo del área propietaria:** sobre los documentos de su área, editores y responsables tienen al menos Editar y los de consulta al menos Descargar.
- Sin `calidad.documentos.escribir` el nivel se recorta a Descargar. El Administrador documental tiene siempre Administrar.
- El cálculo está en `Permisos\ResolvedorPermisos`, que guarda en caché el resultado por versión global e invalida la caché con los eventos de `Permiso`, `Carpeta` y `AreaUsuario`. El scope `Documento::visiblesPara()` aplica las mismas reglas en SQL, y una prueba verifica que ambos coinciden.
- En cada carpeta y documento:
  - el botón **Permisos** abre el panel;
  - **Ver acceso efectivo** explica paso a paso el nivel de una persona.
- Si al mover una carpeta o un documento alguien gana o pierde acceso, se muestra el impacto y se pide confirmación.

## 3. Indexación y búsqueda

1. Al registrar un documento o subir una versión se dispara `DocumentoRegistrado`. El listener `DespacharIndexacion` encola `ProcesarDocumentoJob` en la cola `CALIDAD_DOC_COLA`.
2. `IndexadorDocumentos` extrae el texto por página con `smalot/pdfparser`.
   - Para páginas escaneadas usa OCR (`pdftoppm` + `tesseract`) solo si `CALIDAD_DOC_OCR=true` y ambos programas están instalados en el contenedor.
3. Estados de `estado_indexacion`: `pendiente → procesando → indexado | error`.
   - Un PDF ilegible es un error permanente y no se reintenta.
   - Si un reproceso falla, se conserva el índice anterior.
   - Al terminar se dispara `DocumentoIndexado`.
4. La búsqueda (`Busqueda\BuscadorMysql`, detrás de la interfaz `BuscadorDocumentos`) combina metadatos y contenido con MATCH … AGAINST, resalta los resultados y exporta a Excel.
   - Para cambiar de motor (Meilisearch, embeddings…) se cambia el *binding* en `AppServiceProvider`.

> **Sin worker encendido los documentos se quedan en «pendiente».** El worker debe escuchar la cola configurada (por defecto `default`).

## 4. Comandos Artisan

| Comando | Cuándo |
|---|---|
| `calidad:alertas-vencimiento` | **Automático**: de lunes a viernes a las 07:00, hora de Bogotá (`routes/console.php`). |
| `calidad:reindexar` | A mano, cuando haga falta. |
| `calidad:limpiar-huerfanos` | A mano, como mantenimiento. Primero con `--dry-run`. |

Todos aceptan `--dry-run` para ver qué harían sin cambiar nada.

### `calidad:alertas-vencimiento`

Avisa por correo los documentos que se acercan a su `fecha_vencimiento`.

- **Hitos:** `CALIDAD_DOC_ALERTA_HITOS`, por defecto `30,7,0` días antes. El hito 0 cubre los que vencen hoy o ya vencieron.
  - Cada hito se avisa **una sola vez** por documento. Lo enviado queda en `cal_alertas_vencimiento`.
  - Si cambia la fecha de vencimiento, los hitos vuelven a contar.
  - Si el comando no corrió algún día (fin de semana, caída), al volver avisa el hito más urgente alcanzado, sin enviar los atrasados.
- **Qué documentos:** los no eliminados, con fecha de vencimiento, y en un estado marcado como vigente (`es_vigente`). Los obsoletos o anulados no se avisan.
- **Destinatarios:** responsables y editores del área dueña que tengan `calidad.documentos.escribir`. Si el área no tiene ninguno, el Administrador documental.
- **Envío:** un solo correo resumen por persona (`App\Mail\Calidad\DocumentosPorVencerMail`). Un aviso que no llegó a nadie por error de envío se reintenta al día siguiente.
- **Rastro:** por cada aviso registra `documento.alerta_vencimiento` en la auditoría y dispara el evento `App\Events\Calidad\DocumentoPorVencer`. El evento sirve para conectar otros canales, como una notificación en la aplicación.
- `--fecha=AAAA-MM-DD` calcula como si hoy fuera esa fecha, para pruebas.

### `calidad:reindexar`

```bash
php artisan calidad:reindexar SIS-MAN-2026-0001 CON-INF-2026-0003  # documentos puntuales (radicado o id)
php artisan calidad:reindexar --pendientes     # pendientes, con error o atascados en «procesando» (> 60 min)
php artisan calidad:reindexar --todos --area=SIS
php artisan calidad:reindexar --pendientes --sync   # procesa aquí mismo, sin worker
```

- Por defecto encola un trabajo por documento.
- Cada reindexación queda en la auditoría (`documento.reindexar`, con origen «consola»).

### `calidad:limpiar-huerfanos`

Limpia:
- Archivos PDF del disco que ninguna versión referencia, por ejemplo cargas que fallaron a medias.
  - Las versiones de documentos en la papelera sí cuentan como referencia, así que sus archivos se conservan.
- Permisos cuyo usuario, área, carpeta o documento ya no existe.
- Etiquetas que ningún documento usa.

Solo **reporta**, y termina con código 1, las versiones cuyo archivo falta en el disco.

Salvaguardas:
- No toca archivos ni etiquetas de las últimas `--horas` (24 por defecto).
- Si fuera a borrar más de la mitad de los archivos del disco, se detiene sin borrar ninguno, salvo que se pase `--forzar`. Esto protege, por ejemplo, contra una base restaurada que no corresponde a ese disco.

> ⚠️ Antes de correrlo en un entorno cuya base se restauró desde otro, revisa que `CALIDAD_DOC_DISCO` apunte al almacenamiento de **esa** base.

## 5. Configuración (`config/documentos.php`)

| Variable `.env` | Defecto | Uso |
|---|---|---|
| `CALIDAD_DOC_DISCO` | `FILESYSTEM_DISK` o `local` | Disco de los PDF. **En producción: `s3`.** |
| `CALIDAD_DOC_CARPETA` | `calidad/documentos` | Carpeta base en el disco. Ruta física: `{área}/{año}/{uuid}.pdf`. |
| `CALIDAD_DOC_TAMANO_MAX_MB` | `20` | Tamaño máximo del PDF. |
| `CALIDAD_DOC_URL_MINUTOS` | `10` | Validez de las URL firmadas de vista previa y descarga. |
| `CALIDAD_DOC_COLA` | `default` | Cola de indexación (el worker debe escucharla). |
| `CALIDAD_DOC_OCR` / `CALIDAD_DOC_OCR_IDIOMA` | `false` / `spa` | OCR de PDF escaneados. Requiere tesseract en el contenedor. |
| `CALIDAD_DOC_ALERTA_DIAS` | `30` | Ventana del filtro «por vencer» en la búsqueda. |
| `CALIDAD_DOC_ALERTA_HITOS` | `30,7,0` | Hitos de los avisos por correo. |
| `CALIDAD_DOC_OCULTAR_VACIAS` | `false` | Ocultar en el explorador las carpetas sin documentos visibles. |

## 6. Despliegue

1. **Respaldo** de la base.
2. `composer install`, para traer `smalot/pdfparser`.
3. `php artisan migrate --pretend` para revisar el SQL y luego `php artisan migrate`. Las migraciones del módulo son:
   - `2026_11_27_100000_add_codigo_to_sgrh_areas_table`: solo agrega una columna a `sgrh_areas`.
   - `2026_11_27_100100_create_modulo_calidad_tables`: crea las tablas `cal_*`.
   - `2026_12_01_100000_create_cal_alertas_vencimiento_table`.
4. Seeders, que se pueden correr varias veces sin duplicar nada:
   - `php artisan db:seed --class=CalidadPermissionsSeeder`
   - `php artisan db:seed --class=CalidadCatalogosSeeder`. Este último crea tipos y estados, llena `codigo` solo en las áreas que no lo tienen y precarga los miembros de área desde el SGRH.
5. **Revisar los códigos de área** en *Calidad → Usuarios por área* **antes del primer documento**, porque quedan impresos en los radicados.
6. En la Matriz de Permisos:
   - dar los permisos de `calidad.admin` al perfil del Administrador documental;
   - dar `calidad.acceder` y `calidad.documentos.escribir` a los perfiles que suben documentos.
7. `.env`: `CALIDAD_DOC_DISCO=s3`.
8. `php artisan queue:restart` y verificar que el worker escuche la cola de indexación.
9. Crear las carpetas raíz con su área dueña y completar los miembros de cada área.
10. El scheduler (Cloud Scheduler → `schedule:run`) ya incluye `calidad:alertas-vencimiento`, y el correo usa la configuración `MAIL_*` de la aplicación.

## 7. Código

```
app/Console/Commands/Calidad/     AlertasVencimiento, Reindexar, LimpiarHuerfanos
app/Events/Calidad/               DocumentoRegistrado, DocumentoIndexado, DocumentoPorVencer
app/Http/Controllers/Calidad/     Inicio, Carpeta (explorador), Documento, Permiso, Busqueda,
                                  Catalogo, AreaUsuario, Auditoria
app/Http/Middleware/CalidadAutorizacion.php
app/Http/Requests/Calidad/        validaciones en español; autorizan antes de validar
app/Jobs/Calidad/ProcesarDocumentoJob.php
app/Listeners/Calidad/DespacharIndexacion.php
app/Mail/Calidad/DocumentosPorVencerMail.php
app/Models/Calidad/               Documento, Version, Carpeta, Permiso, AreaUsuario, Auditoria, …
app/Policies/Calidad/             DocumentoPolicy, CarpetaPolicy (delegan en el resolvedor)
app/Services/Calidad/             CalidadAcceso, DocumentoService, CarpetaService, RadicadoService,
                                  IndexadorDocumentos, AlertasVencimiento, CatalogoService,
                                  Permisos/{Nivel, ResolvedorPermisos, PermisosService},
                                  Busqueda/{BuscadorDocumentos, BuscadorMysql, …}
config/documentos.php
database/seeders/Calidad{Permissions,Catalogos}Seeder.php
resources/views/calidad/          explorador, documentos, permisos, búsqueda, catálogos, áreas, auditoría
resources/views/emails/calidad/
tests/Feature/Calidad/
```

## 8. Pruebas

```bash
php artisan test tests/Feature/Calidad
```

- Corren contra la base **`testing`**: `phpunit.xml` fuerza esa conexión y `tests/TestCase.php` aborta si apunta a otra. **No usar `RefreshDatabase`.**
- `CalidadTestCase` envuelve cada prueba en una transacción.
- `CalidadDatosConfirmadosTestCase` confirma los datos y los borra al final. Lo usa la búsqueda, porque FULLTEXT no ve filas sin confirmar.
- `RadicadoConcurrenciaTest` lanza procesos PHP en paralelo para comprobar que no se repiten radicados.
- Si cambian las migraciones del módulo, hay que aplicarlas también en `testing`: `DB_DATABASE=testing php artisan migrate`.
