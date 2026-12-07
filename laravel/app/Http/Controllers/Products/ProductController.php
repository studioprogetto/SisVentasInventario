<?php

declare(strict_types=1);

namespace App\Http\Controllers\Products;

use App\Http\Controllers\Controller;
use App\Http\Requests\Products\SaveProductRequest;
use App\Models\Producto;
use App\Services\Products\ProductIdentity;
use App\Services\Products\ProductImage;
use App\Services\Products\ProductWriter;
use App\Services\Queries\BackOfficeQueries;
use Illuminate\Http\Request;

final class ProductController extends Controller
{
    public function index(Request $request, BackOfficeQueries $queries): mixed
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'id_categoria' => ['nullable', 'integer'], 'id_almacen' => ['nullable', 'integer'], 'estado' => ['nullable', 'in:activos,inactivos'], 'bajo' => ['nullable', 'boolean'], 'orden' => ['nullable', 'in:nombre,precio_asc,precio_desc,stock_asc,stock_desc'], 'per_page' => ['nullable', 'integer', 'min:4', 'max:48']]);

        return view('products.index', ['products' => $queries->products($filters), 'stats' => $queries->productStats(isset($filters['id_almacen']) ? (int) $filters['id_almacen'] : null)] + $queries->lookups());
    }

    public function duplicate(Request $request, ProductIdentity $identity): mixed
    {
        $data = $request->validate(['nombre' => 'nullable|string|max:255', 'codigo_barra' => 'nullable|string|max:100', 'except' => 'nullable|integer']);
        $row = $identity->duplicate($data, isset($data['except']) ? (int) $data['except'] : null);

        return response()->json($row ? ['id' => $row->id_producto, 'nombre' => $row->nombre] : null);
    }

    public function save(SaveProductRequest $request, ProductWriter $products, ?int $id = null): mixed
    {
        $id = $products->save((int) $request->user()->getKey(), $request->validated(), $id, $request->file('imagen'));

        return $request->expectsJson() ? response()->json(['success' => true, 'id_producto' => $id]) : to_route('products.index')->with('status', 'Producto guardado.');
    }

    public function state(Request $request, ProductWriter $products, int $id): mixed
    {
        $data = $request->validate(['activo' => ['required', 'boolean']]);
        $products->state((int) $request->user()->getKey(), $id, (bool) $data['activo']);

        return back()->with('status', 'Estado actualizado.');
    }

    public function ledger(BackOfficeQueries $queries, int $id): mixed
    {
        return view('products.ledger', $queries->ledger($id));
    }

    public function image(Producto $product, ProductImage $images): mixed
    {
        return $images->response($product);
    }
}
