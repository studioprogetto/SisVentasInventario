<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Usuario;
use App\Services\Notifications\Inbox;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class RecordSystemActivity
{
    private const IGNORED_ROUTES = [
        'logout',
        'notifications.index',
        'notifications.update',
        'notifications.preference',
        'notifications.bulk',
        'sales.quote',
        'pos.customer-display.publish',
        'pos.customer-display.close',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $actor = $request->user();
        $routeName = (string) ($request->route()?->getName() ?? '');
        $response = $next($request);

        if (! $actor instanceof Usuario
            || ! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            || in_array($routeName, self::IGNORED_ROUTES, true)
            || $response->getStatusCode() < 200
            || $response->getStatusCode() >= 400
            || $request->session()->get('errors')?->any()
            || $request->session()->has('error')) {
            return $response;
        }

        $title = $this->title($routeName, $request);
        if ($title === null) {
            return $response;
        }
        $message = $request->session()->get('status');
        $message = is_string($message) && trim($message) !== '' ? trim($message) : $title.'.';
        $type = $this->type($routeName, $message, $request);
        $key = 'activity-'.Str::uuid();

        try {
            $inbox = app(Inbox::class);
            $inbox->send((int) $actor->getKey(), $key, $title, $message);

            $auditAlreadyNotifiedAdmins = (bool) $request->attributes->get('audit_activity_notified', false);
            $alreadyHasSpecificAdminNotice = $routeName === 'returns.request';
            if ((! $auditAlreadyNotifiedAdmins || $actor->isAdministrator()) && ! $alreadyHasSpecificAdminNotice) {
                $inbox->admins($key, $title, $actor->nombre_completo.' · '.$message);
            }

            $request->session()->flash('system_toast', [
                'type' => $type,
                'title' => $title,
                'message' => $message,
            ]);
        } catch (Throwable $exception) {
            report($exception);
            $request->session()->flash('system_toast', [
                'type' => $type,
                'title' => $title,
                'message' => $message,
            ]);
        }

        return $response;
    }

    private function title(string $routeName, Request $request): string
    {
        $known = [
            'sales.store' => 'Venta registrada',
            'sales.exchange' => 'Cambio de producto registrado',
            'sales.return' => 'Saldo del cliente actualizado',
            'returns.request' => 'Solicitud enviada para revisión',
            'returns.decide' => 'Solicitud de cambio resuelta',
            'products.store' => 'Producto creado',
            'products.update' => 'Producto actualizado',
            'products.state' => ((string) $request->input('activo') === '0' ? 'Producto desactivado' : 'Producto activado'),
            'inventory.adjust' => 'Inventario ajustado',
            'purchases.store' => 'Orden de compra creada',
            'purchases.transition' => 'Orden de compra actualizada',
            'purchases.receive' => 'Compra recibida',
            'transfers.store' => 'Transferencia creada',
            'transfers.transition' => 'Transferencia actualizada',
            'cash.open' => 'Turno de caja abierto',
            'cash.close' => 'Turno de caja cerrado',
            'cash.movement' => 'Movimiento de caja registrado',
            'expenses.store' => 'Gasto registrado',
            'expenses.update' => 'Gasto actualizado',
            'expenses.cancel' => 'Gasto anulado',
            'expenses.category' => 'Categoría de gasto creada',
            'expenses.category.update' => 'Categoría de gasto actualizada',
            'expenses.category.state' => $request->boolean('activo') ? 'Categoría de gasto activada' : 'Categoría de gasto desactivada',
            'categorias.store' => 'Categoría creada',
            'categorias.update' => 'Categoría actualizada',
            'categorias.state' => ((string) $request->input('activo') === '0' ? 'Categoría desactivada' : 'Categoría activada'),
            'categorias.publication' => 'Visibilidad web de categoría actualizada',
            'users.store' => 'Usuario creado',
            'users.update' => 'Usuario actualizado',
            'users.state' => ((string) $request->input('activo') === '0' ? 'Usuario desactivado' : 'Usuario activado'),
            'roles.permissions' => 'Permisos actualizados',
            'profile.details' => 'Perfil actualizado',
            'profile.password' => 'Contraseña actualizada',
            'profile.save' => 'Preferencias del perfil actualizadas',
            'profile.logo' => 'Foto de perfil actualizada',
            'settings.currency' => 'Moneda predeterminada actualizada',
            'settings.business.save' => 'Configuración actualizada',
            'settings.business.logo' => 'Logo del negocio actualizado',
            'rates.store' => 'Tipo de cambio registrado',
            'backups.create' => 'Copia de seguridad generada',
            'tickets.attachForm' => 'Comprobante vinculado al ticket',
            'tickets.manage' => 'Entrega del ticket actualizada',
            'clients.balance' => 'Saldo del cliente actualizado',
        ];

        if (isset($known[$routeName])) {
            return $known[$routeName];
        }

        if (str_starts_with($routeName, 'masters.')) {
            $master = (string) $request->route('maestro', 'registro');
            $label = config('masters.'.$master.'.label', Str::headline($master));
            return match ($routeName) {
                'masters.store' => $label.' creado',
                'masters.update' => $label.' actualizado',
                'masters.state' => $label.((string) $request->input('activo') === '0' ? ' desactivado' : ' activado'),
                default => null,
            };
        }

        // Unknown endpoints are intentionally not converted into vague notification spam.
        return null;
    }

    private function type(string $routeName, string $message, Request $request): string
    {
        $text = Str::lower($routeName.' '.$message);
        $stateInactive = str_ends_with($routeName, '.state') && (string) $request->input('activo') === '0';
        $cancelledPurchase = str_starts_with($routeName, 'purchases.')
            && in_array(Str::lower((string) $request->input('estado')), ['cancelada', 'anulada'], true);

        return $request->isMethod('DELETE')
            || $stateInactive
            || $cancelledPurchase
            || Str::contains($text, ['desactiv', 'elimin', 'borrad', 'anulad', 'cancelad', 'rechazad', 'delete', 'destroy'])
                ? 'danger'
                : 'success';
    }
}
