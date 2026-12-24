# GAPI — Guía de arquitectura y convenciones

Referencia rápida para modificar el sistema sin repetir código. Actualizada en la
optimización del 18/09/2026.

## 1. Estructura

```
index.php            Punto de entrada: carga config, sesión, CSRF y rutas.
config/
  rutas.php          Tabla de rutas GET/POST → [Controlador, método]. Al final,
                     el buffer de salida inyecta el token CSRF en cada <form method=post>
                     y las etiquetas PWA (manifest, service worker) antes de </head>.
  helpers.php        Funciones globales (seccionCorta).
  autoload.php       Autoload de Modelos/ y Controladores/ (sin Composer).
Controladores/       Un controlador por sección. Todos extienden ControladorBase.
Modelos/             Acceso a datos (PDO). Todos extienden ModeloBase.
Vistas/              Una carpeta por sección + layouts/ compartidos.
css/gapi.css         Estilos globales y componentes compartidos.
js/gapi.js           Helpers JS compartidos (se carga en todas las vistas con menú).
lib/                 Lectura/escritura de XLSX. PlanillaOficial.php arma la hoja con el formato del colegio.
database/            Esquema y script de actualización (se ejecutan a mano en phpMyAdmin).
_obsoleto/           Código retirado, pendiente de borrar cuando se confirme que todo anda.
```

## 2. Cómo se escribe una vista

Toda vista con menú lateral usa los parciales compartidos. **No** se escribe
`<!DOCTYPE>`, `<head>`, ni se incluye `nav.php` a mano:

```php
<?php
$titulo    = 'Materias';                 // pestaña: "Materias — GAPI"
$css       = <<<'CSS'                    // opcional: CSS propio de la vista
.mi-tabla { width:100%; }
CSS;
$mainClase = 'mi-wrap';                  // opcional: clase extra en <main class="contenedor mi-wrap">
$mainAttr  = 'style="max-width:520px"';  // opcional: atributos extra en <main>
require __DIR__ . '/../layouts/cabecera.php';
?>
    <?php require __DIR__ . '/../layouts/flash.php'; ?>   <!-- mensajes flash, si aplica -->

    ... contenido ...

</main>
</div>
<script> ... JS propio de la vista ... </script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
```

- `cabecera.php` abre `<html>`, `<head>` (con `gapi.css` y `gapi.js`), `<body>`,
  el menú y `<main class="contenedor">`.
- La vista cierra su propio `</main>` y `</div>` (así puede poner paneles, modales o
  scripts después del contenido).
- `pie.php` cierra `</body></html>`.
- Excepciones que mantienen su propio HTML completo: `auth/login.php`,
  `registro/formulario.php` (páginas públicas sin menú), `errores/403.php` y
  `adiversidad/ver.php` (título con sufijo propio).

## 3. Helpers de ControladorBase (usarlos, no reescribirlos)

| Helper | Para qué |
|---|---|
| `requireAuth()`, `requirePermiso($clave)`, `requireCualquiera(...$claves)` | Control de acceso al inicio de cada acción. |
| `tienePermiso($clave)` | ¿Tiene el permiso? (ignora "ver como"). |
| `esAdmin()` | Admin con control total: `gestionar_cursos` **y no** está impersonando ("ver como"). |
| `profesorIdEfectivo()` | Id del docente impersonado si hay "ver como", si no el de la sesión. |
| `puedeAccederCurso($mcId)`, `puedeAccederEtapa($etapaId)`, `puedeAccederTarea($tareaId)` | Propiedad de la asignación (admin accede a todo). |
| `seleccionarAnio($modelo = null)` | Selector de año: `[$anios, $anioActivo, $anioId, $anioSeleccionado]` a partir de `?anio_id`. |
| `anioActivoId()` | Id del año académico activo. |
| `flash($tipo, $msj)`, `getFlash()` | Mensajes entre redirecciones. |
| `redirigir($ruta)`, `jsonRespuesta($ok, $extra)` | Respuestas. |

> Ojo: en varias vistas antiguas `$esAdmin` se calcula con `tienePermiso('gestionar_cursos')`
> (sin descontar "ver como") y en otras con `esAdmin()`. Se mantuvo tal cual para no
> cambiar comportamiento; si se unifica, hacerlo a propósito y probar "ver como".

## 4. Modelos compartidos

- `MateriaCurso::listarPorAnio($anioId, ?$profesorId)` — asignaciones de un año con
  `id, materia, grado_nombre, seccion, especialidad_nombre` (para `seccionCorta`).
  `null` = todas (admin); un id = solo ese docente. Reemplaza la consulta que estaba
  copiada en varios controladores.
- `Curso::listarAsignacionesPorAnio(...)` — versión completa (con profesor, en uso,
  última actualización) usada por Planilla.

## 5. JS compartido (`js/gapi.js`)

| Función | Uso |
|---|---|
| `gapiEsc(s)` | Escapar texto antes de insertarlo en HTML. |
| `gapiHoy()` | Fecha de hoy `YYYY-MM-DD` (hora local). |
| `gapiFechaCorta(f)` | `"2026-09-18"` → `"18/09"`. |
| `gapiPost(url, datosOFormData)` | POST AJAX con el token CSRF ya incluido; devuelve el JSON. |
| `gapiGet(url)` | GET AJAX que devuelve JSON. |
| `gapiEstado(span, 'guardando' \| true \| false)` | Indicador `… / ✓ / ✕` junto a un guardado automático. |

El token CSRF llega a JS como `window._csrf` (lo define `nav.php`).

## 6. CSS compartido (`css/gapi.css`)

Además de botones, alertas, tarjetas y layout, hay componentes para listados por curso:
`.controles-fila`, `.etapa-btns` / `.etapa-btn.activo`, `.curso-card` (+ `-header`,
`-seccion`, `-materia`, `-cant`), `.lista-vacia`, `.lista-leyenda`. Usarlos en lugar de
copiar las reglas en cada vista.

## 7. Seguridad / despliegue

- `.htaccess` bloquea `Modelos`, `Controladores`, `config`, `database`, `Vistas`, `docs`,
  `_obsoleto`, cualquier `.php` dentro de `css/`, `js/`, `img/`, y los `.zip` de respaldo.
- `.htaccess` fuerza HTTPS y envía cabeceras de seguridad (nosniff, X-Frame-Options,
  Referrer-Policy, Permissions-Policy, HSTS). Con `APP_ENV=produccion` en el `.env` del
  servidor, `index.php` oculta los errores al usuario y los manda al log.
- Login: bcrypt (costo 12), regeneración de id de sesión, verificación con hash señuelo
  (tiempo constante) y **máximo 5 intentos fallidos por IP cada 15 minutos**
  (contador en archivos temporales, sin tabla en la BD).
- `setup.php` (instalador inicial) debe **borrarse del servidor** una vez creado el admin.
- Cambios de esquema: agregar el SQL a `database/actualizar.sql` y ejecutarlo a mano.
