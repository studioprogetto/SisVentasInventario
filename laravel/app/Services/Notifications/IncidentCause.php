<?php

namespace App\Services\Notifications;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

final class IncidentCause
{
    public const TITLE = 'Error reciente del servidor';
    public const UNKNOWN = 'El registro disponible no identifica una causa más precisa.';
    private static bool $recording = false;

    public static function describe(string $message): string
    {
        // Match diagnostic facts only. Exception text may contain SQL, bindings or credentials.
        $view = match (true) {
            str_contains($message, 'transfers') => 'la pantalla de transferencias',
            str_contains($message, 'dashboard') => 'el dashboard',
            str_contains($message, 'auth.login') => 'la pantalla de inicio de sesión',
            default => 'una pantalla del sistema',
        };
        return match (true) {
            str_contains($message, 'Undefined variable $globalToast') =>
                'El layout intentó mostrar el aviso de operación antes de preparar sus datos. Eso impedía cargar Inventario y otras páginas; se corrigió el bloque PHP y se recompilaron las vistas.',
            str_contains($message, 'Database file at path') && str_contains($message, 'does not exist') =>
                'La aplicación intentó abrir una base de datos SQLite y el archivo configurado no existía.',
            str_contains($message, 'No application encryption key') =>
                'Faltaba la clave de cifrado de la aplicación, necesaria para proteger las sesiones.',
            str_contains($message, 'Schema operations are restricted') =>
                'Se intentó modificar la estructura de la base de datos con un comando reservado para pruebas. La protección del sistema bloqueó la operación.',
            str_contains($message, 'unexpected token "endif"') =>
                'No se pudo mostrar '.$view.' porque la plantilla contenía un cierre de condición inesperado.',
            str_contains($message, 'syntax error') => 'No se pudo interpretar '.(str_contains($message, '(View:') ? 'la plantilla de '.$view : 'una instrucción del sistema').'.',
            str_contains($message, 'View [') && str_contains($message, 'not found') => 'Faltaba la plantilla necesaria para mostrar '.$view.'.',
            str_contains($message, 'Missing required parameter for [Route: masters.index]') => 'No se pudo abrir el listado porque el formulario de búsqueda omitió el nombre del módulo requerido por el enlace. Se corrigió para enviar el módulo actual en cada búsqueda.',
            str_contains($message, 'Missing required parameter') => 'No se pudo preparar un enlace interno porque faltó un dato obligatorio de la dirección. El diagnóstico registra qué ruta y plantilla generaron el enlace.',
            str_contains($message, 'Route [') && str_contains($message, 'not defined') => 'La aplicación intentó abrir un enlace interno que no estaba registrado.',
            str_contains($message, 'Unknown column') => 'La consulta pidió un campo que no existe en la tabla de la base de datos.',
            str_contains($message, 'Base table or view not found') => 'La base de datos no tenía la tabla o vista que necesitaba la consulta.',
            str_contains($message, 'no permitido por sus permisos') => 'El sistema operativo bloqueó el intento de conexión por falta de permisos.',
            str_contains($message, 'Access denied for user') => 'El servidor de base de datos rechazó las credenciales de conexión.',
            str_contains($message, 'Connection refused'), str_contains($message, 'actively refused') => 'El servidor de destino rechazó la conexión.',
            str_contains($message, 'SQLSTATE[HY000] [2002]') => 'No se pudo establecer la conexión con el servidor de base de datos.',
            str_contains($message, 'must be present and writable') => 'La aplicación necesitaba una carpeta que debía existir y permitir escritura.',
            str_contains($message, 'Permission denied') => 'El sistema operativo denegó el permiso necesario para realizar la operación.',
            str_contains($message, 'No space left on device') => 'El dispositivo se quedó sin espacio para escribir los datos.',
            str_contains($message, 'Allowed memory size') => 'La operación superó la memoria disponible para la aplicación.',
            str_contains($message, 'timed out'), str_contains($message, 'Maximum execution time') => 'La operación superó el tiempo de espera permitido.',
            str_contains($message, 'Target class [active]') => 'La aplicación no pudo cargar la comprobación de usuario activo.',
            str_contains($message, 'Class "'), str_contains($message, 'Target class [') => 'No se encontró un componente necesario para ejecutar la operación.',
            str_contains($message, 'Command "') && str_contains($message, 'not defined') => 'Se solicitó un comando de mantenimiento que no está instalado.',
            str_contains($message, 'Undefined variable') => 'La aplicación intentó usar un dato que no se había preparado.',
            str_contains($message, 'Backup requires a MySQL/MariaDB') => 'La copia de seguridad requiere una conexión con MySQL o MariaDB.',
            default => self::UNKNOWN,
        };
    }

    public static function fromException(Throwable $exception): string
    {
        $root = $exception;
        for ($current = $exception; $current; $current = $current->getPrevious()) {
            $root = $current;
            $reason = self::describe($current->getMessage());
            if ($reason !== self::UNKNOWN) return $reason;
        }

        return match (true) {
            $root instanceof \Illuminate\Database\ConnectionException,
            $root instanceof \PDOException => 'No se pudo completar la operación porque la conexión con la base de datos falló. El registro técnico incluye el componente y el punto donde ocurrió.',
            $root instanceof \Illuminate\Database\QueryException => 'La base de datos rechazó una consulta necesaria para completar la operación. El registro técnico conserva la consulta y el punto de origen para revisarlos.',
            $root instanceof \Illuminate\Routing\Exceptions\UrlGenerationException => 'No se pudo abrir la página porque un enlace interno se generó sin todos sus datos requeridos.',
            $root instanceof \Illuminate\View\ViewException => 'No se pudo mostrar la página porque ocurrió un error al preparar su vista.',
            $root instanceof \Illuminate\Database\Eloquent\ModelNotFoundException => 'El registro solicitado ya no existe o no está disponible para esta operación.',
            $root instanceof \TypeError => 'La operación recibió datos con un formato distinto al que esperaba el sistema.',
            $root instanceof \ParseError => 'El sistema encontró un error de sintaxis en una instrucción necesaria para cargar esta página.',
            $root instanceof \Error => 'La aplicación encontró un fallo interno mientras procesaba la solicitud. Se guardó el punto de origen para localizar la corrección.',
            default => 'La aplicación no pudo completar la solicitud por un fallo interno. Se registraron la ruta, el componente y el punto de origen para diagnosticarlo sin mostrar datos sensibles.',
        };
    }

    public static function record(Throwable $exception): void
    {
        // Artisan/maintenance errors are not failures encountered by a user in the web app.
        if (app()->runningInConsole() || self::$recording) return;
        self::$recording = true;

        try {
            $reason = self::fromException($exception);
            $source = basename($exception->getFile()).':'.$exception->getLine();
            $fingerprint = hash('sha256', get_class($exception).'|'.$reason.'|'.$source);
            $incidentId = 'INC-'.strtoupper(substr($fingerprint, 0, 10));
            $bucket = intdiv(now()->timestamp, 3600);
            $dedupeKey = 'server-incident-seen-'.$fingerprint;
            $cache = Cache::store('file');
            if ($cache->has($dedupeKey)) return;

            $request = app()->bound('request') ? app('request') : null;
            $routeName = $request?->route()?->getName();
            $method = $request?->method();
            $userId = $request?->user()?->getAuthIdentifier();
            $message = now()->format('d/m/Y H:i').' · '.$reason.' Referencia: '.$incidentId.'.';

            // A concise, searchable diagnostic complements Laravel's full exception stack trace.
            Log::warning('Diagnóstico de incidente '.$incidentId, [
                'incident_ref' => $incidentId,
                'route' => $routeName ?: '(ruta no identificada)',
                'method' => $method ?: '(método no identificado)',
                'user_id' => $userId,
                'exception' => get_class($exception),
                'source' => $source,
                'cause' => $reason,
            ]);

            $notice = [
                'key' => 'incidente-'.substr($fingerprint, 0, 24).'-'.$bucket,
                'message' => $message,
            ];
            // The file cache remains available if the database itself caused the failure.
            $cache->put('server-incident', $notice, now()->addDay());
            app(Inbox::class)->admins($notice['key'], self::TITLE, $notice['message']);
            $cache->put($dedupeKey, true, now()->addHour());
        } finally {
            self::$recording = false;
        }
    }
}
