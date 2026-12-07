<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Support\SearchTerms;
use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class CatalogQuery
{
    /** @return Builder<Producto> */
    public function published(): Builder
    {
        return Producto::query()->where('activo', 1)->where('publicado', 1)->where('precio_venta', '>', 0)->whereHas('categoria', fn ($query) => $query->where('activo', 1)->where('publicado', 1))->with('categoria')->withSum('existencias as stock_total', 'stock');
    }

    public function categories(): mixed
    {
        return Categoria::query()->where(['activo' => 1, 'publicado' => 1])->orderBy('nombre')->get(['id_categoria', 'nombre', 'slug']);
    }

    public function bestSellers(int $limit = 8): mixed
    {
        $sold = DB::table('detalle_ventas as d')
            ->join('ventas as v', 'v.id_venta', '=', 'd.id_venta')
            ->where('v.estado', 'completada')
            ->where('d.tipo_item', 'producto')
            ->whereNotNull('d.id_producto')
            ->groupBy('d.id_producto')
            ->select('d.id_producto')
            ->selectRaw('SUM(d.cantidad) as unidades');

        return $this->published()->joinSub($sold, 'popular', fn ($join) => $join->on('popular.id_producto', '=', 'productos.id_producto'))
            ->orderByDesc('popular.unidades')->limit($limit)->get();
    }

    public function search(array $filters): mixed
    {
        $order = match ($filters['orden'] ?? 'nombre') {
            'precio_asc' => ['precio_venta', 'asc'], 'precio_desc' => ['precio_venta', 'desc'],
            'nuevos' => ['id_producto', 'desc'], default => ['nombre', 'asc']
        };

        return $this->published()->when($filters['q'] ?? '', fn ($query, $term) => $query->where(SearchTerms::matching($term, ['nombre','descripcion','codigo_barra'])))
            ->when($filters['categoria'] ?? null, fn ($query, $id) => $query->where('id_categoria', $id))
            ->when(isset($filters['minimo']), fn ($query) => $query->where('precio_venta', '>=', $filters['minimo']))
            ->when(isset($filters['maximo']), fn ($query) => $query->where('precio_venta', '<=', $filters['maximo']))
            ->when(($filters['disponibilidad'] ?? '') === 'disponibles', fn ($query) => $query->whereHas('existencias', fn ($stock) => $stock->where('stock', '>', 0)))
            ->when(($filters['disponibilidad'] ?? '') === 'agotados', fn ($query) => $query->whereDoesntHave('existencias', fn ($stock) => $stock->where('stock', '>', 0)))
            ->orderBy(...$order)->paginate(config('business.pagination'))->withQueryString();
    }
}
