# Diagnóstico de errores del sistema

## Incidente confirmado: error 500 en listados maestros

El registro de Laravel del 7 de diciembre de 2026 a las 12:07 identificó esta causa:

> `Missing required parameter for [Route: masters.index] ... [Missing parameter: maestro]`

La vista `resources/views/masters/index.blade.php` enviaba el formulario de búsqueda a `masters.index` sin incluir el parámetro obligatorio `maestro`. La ruta representa varios módulos (clientes, proveedores, almacenes y servicios), por lo que Laravel no podía construir la URL y respondía con error 500. El formulario ahora incluye el módulo actual en la ruta; la búsqueda conserva sus filtros y deja de generar ese error.

## Avisos genéricos repetidos

El middleware `app/Http/Middleware/RecordSystemActivity.php` asignaba el título «Acción completada» a cualquier solicitud de escritura que no tuviera un nombre reconocido. Esto produjo notificaciones sin contexto y también podía registrar llamadas técnicas de la pantalla del POS. Ahora solo se notifican acciones de negocio identificadas, las acciones técnicas del POS y las acciones de la bandeja de notificaciones se excluyen, y se añadieron nombres para cambios de publicación y estado de registros maestros.

Las notificaciones genéricas que ya existían son históricas. Se pueden mover juntas a **Eliminadas** con la acción masiva de la bandeja; las nuevas ya no se generan por estas rutas.

## Diagnóstico de incidentes futuros

Cada incidente web que alcance el nivel de error se registra en `storage/logs/laravel.log`. Junto al error completo, el sistema añade una línea `Diagnóstico de incidente INC-XXXXXXXXXX` con:

- nombre de ruta y método HTTP;
- identificador del usuario, si inició sesión;
- tipo de excepción y archivo/línea de origen;
- explicación en lenguaje claro y referencia `INC-...`.

La notificación para administración incluye esa explicación y la misma referencia. Los errores equivalentes se agrupan en la bandeja durante una hora para evitar duplicados; el registro normal de Laravel conserva cada excepción.

### Cómo revisar una referencia en Windows/XAMPP

Desde la raíz del proyecto, ejecutar en PowerShell:

```powershell
Select-String -Path storage/logs/laravel.log -Pattern 'INC-XXXXXXXXXX' -Context 2,8
```

Reemplazar `INC-XXXXXXXXXX` por la referencia de la notificación. Revisar el bloque `Diagnóstico de incidente` y el `local.ERROR` cercano para ver la traza completa. No compartir públicamente la traza sin revisarla: Laravel puede incluir rutas locales o datos de consultas.

Si no aparece la referencia, revisar las entradas más recientes del registro:

```powershell
Get-Content storage/logs/laravel.log -Tail 250
```

Comprobar que `storage/logs` tenga permisos de escritura. El sistema no registra errores ejecutados desde Artisan como incidentes de usuario; los errores de esos comandos siguen apareciendo en la salida de consola o en el registro normal.
