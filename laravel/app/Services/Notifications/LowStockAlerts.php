<?php

namespace App\Services\Notifications;

use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class LowStockAlerts
{
    public const STATE_KEY = 'stock-bajo-estado';

    public function count(): int
    {
        return Producto::query()->where('activo', true)->lowStock()->count();
    }

    public function sync(Usuario $user, Inbox $inbox): void
    {
        $this->removeProductNotifications($user, $inbox);
        if (! $user->can('productos_ver_lista')) {
            return;
        }

        DB::transaction(function () use ($user, $inbox): void {
            // One snapshot per user also prevents duplicate alerts across open tabs.
            Usuario::whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            $products = Producto::query()->where('activo', true)->lowStock()
                ->orderBy('id_producto')->pluck('id_producto')
                ->map(static fn ($id): int => (int) $id)->all();
            $state = DB::table('avisos_usuario')->where('usuario', $user->getKey())
                ->where('clave', self::STATE_KEY)->lockForUpdate()->first();

            $newProducts = [];
            if ($state) {
                $previous = json_decode($state->mensaje, true);
                $previous = is_array($previous) ? array_map('intval', $previous) : [];
                $newProducts = array_values(array_diff($products, $previous));
            }

            $timestamp = now();
            $snapshot = json_encode($products, JSON_THROW_ON_ERROR);
            if ($state) {
                DB::table('avisos_usuario')->where('id', $state->id)->update(['mensaje' => $snapshot]);
            } else {
                DB::table('avisos_usuario')->insertOrIgnore([
                    'usuario' => $user->getKey(),
                    'clave' => self::STATE_KEY,
                    'titulo' => 'Estado interno de alertas de inventario',
                    'mensaje' => $snapshot,
                    'url' => null,
                    'created_at' => $timestamp,
                ]);
            }

            if ($state && $newProducts !== []) {
                $count = count($products);
                $newCount = count($newProducts);
                $countLabel = $count === 1 ? 'producto' : 'productos';
                $newCountLabel = $newCount === 1 ? 'producto nuevo' : 'productos nuevos';
                $title = $newCount === 1 ? 'Nuevo producto con bajo stock' : 'Nuevos productos con bajo stock';
                $url = $user->can('reportes_ver_stock_bajo')
                    ? route('reports.show', ['type' => 'stock-bajo'])
                    : route('products.index', ['bajo' => 1, 'estado' => 'activos']);

                $inbox->send(
                    (int) $user->getKey(),
                    'stock-nuevos-'.Str::uuid(),
                    $title,
                    "Tienes {$count} {$countLabel} con bajo stock. Se detectaron {$newCount} {$newCountLabel}.",
                    $url,
                );
            }
        }, 3);
    }

    private function removeProductNotifications(Usuario $user, Inbox $inbox): void
    {
        $inbox->mine($user)
            ->where(fn ($query) => $query->where('clave', 'like', 'stock-bajo-%')
                ->where('clave', '<>', self::STATE_KEY)
                ->orWhere('clave', 'like', 'stock-historial-%'))
            ->delete();
    }
}
