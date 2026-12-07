<?php

declare(strict_types=1);

namespace App\Http\Controllers\Products;

use App\Http\Controllers\Controller;
use App\Models\Almacen;
use App\Models\Categoria;
use App\Models\Producto;
use App\Services\Products\LabelSheet;
use App\Support\SearchTerms;
use Illuminate\Http\Request;

final class LabelController extends Controller
{
    public function __invoke(Request $request, LabelSheet $labels): mixed
    {
        $data = $request->validate([
            'ids' => ['sometimes', 'array', 'min:1', 'max:120'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'q' => ['nullable', 'string', 'max:100'],
            'id_categoria' => ['nullable', 'integer', 'exists:categorias,id_categoria'],
            'id_almacen' => ['nullable', 'integer', 'exists:almacenes,id'],
            'existencia' => ['nullable', 'in:disponibles,bajo'],
        ]);

        if ($request->filled('ids')) {
            return view('products.labels', ['labels' => $labels->labels($data['ids'])]);
        }

        $warehouseId = isset($data['id_almacen']) ? (int) $data['id_almacen'] : null;
        $products = Producto::query()->with(['categoria', 'almacen'])
            ->withSum('existencias as stock_etiquetas', 'stock')
            ->when($warehouseId, fn ($query) => $query->whereHas('existencias', fn ($stock) => $stock->where('id_almacen', $warehouseId))
                ->withSum(['existencias as stock_etiquetas' => fn ($stock) => $stock->where('id_almacen', $warehouseId)], 'stock'))
            ->where('activo', 1)
            ->when($data['q'] ?? '', fn ($query, $term) => $query->where(SearchTerms::matching($term, ['nombre', 'descripcion', 'codigo_barra'])))
            ->when($data['id_categoria'] ?? null, fn ($query, $id) => $query->where('id_categoria', $id))
            ->when(($data['existencia'] ?? '') === 'disponibles', fn ($query) => $query->whereHas('existencias', fn ($stock) => $stock->when($warehouseId, fn ($scope) => $scope->where('id_almacen', $warehouseId))->where('stock', '>', 0)))
            ->when(($data['existencia'] ?? '') === 'bajo', fn ($query) => $query->lowStock($warehouseId))
            ->orderBy('nombre')->paginate(24)->withQueryString();

        return view('products.labels-select', [
            'products' => $products,
            'categories' => Categoria::query()->where('activo', 1)->orderBy('nombre')->get(),
            'warehouses' => Almacen::query()->where('activo', 1)->orderBy('nombre')->get(),
        ]);
    }
}
