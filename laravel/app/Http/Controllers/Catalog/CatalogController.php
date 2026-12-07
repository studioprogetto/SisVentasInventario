<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\CatalogProductResource;
use App\Services\Catalog\CatalogQuery;
use App\Services\Products\ProductImage;
use Illuminate\Http\Request;

final class CatalogController extends Controller
{
    public function legacy(Request $request): mixed
    {
        $filters = $request->only(['q', 'categoria', 'orden', 'minimo', 'maximo', 'page']);
        foreach (['min_price' => 'minimo', 'max_price' => 'maximo'] as $old => $new) {
            if (is_numeric($request->query($old))) {
                $filters[$new] = $request->query($old);
            }
        }
        $category = collect((array) $request->query('cat'))->first();
        if (is_numeric($category)) {
            $filters['categoria'] = (int) $category;
        }
        if ($request->has('order')) {
            $filters['orden'] = match ($request->query('order')) {
                'price-asc' => 'precio_asc', 'price-desc' => 'precio_desc', default => 'nombre',
            };
        }

        return redirect()->route('catalog.index', $filters);
    }

    public function home(CatalogQuery $catalog): mixed
    {
        return view('store::home', [
            'categories' => $catalog->categories(),
            'products' => $catalog->published()->whereHas('existencias', fn ($stock) => $stock->where('stock', '>', 0))->orderByDesc('id_producto')->limit(8)->get(),
            'popularProducts' => $catalog->bestSellers(),
        ]);
    }

    public function selection(Request $request, CatalogQuery $catalog): mixed
    {
        $data = $request->validate(['ids' => ['required','array','max:40'], 'ids.*' => ['integer','min:1']]);

        return CatalogProductResource::collection($catalog->published()->whereKey($data['ids'])->get());
    }

    public function index(Request $request, CatalogQuery $catalog): mixed
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'categoria' => ['nullable', 'integer'], 'orden' => ['nullable', 'in:nombre,precio_asc,precio_desc,nuevos'], 'disponibilidad' => ['nullable', 'in:disponibles,agotados'], 'minimo' => ['nullable', 'numeric', 'min:0', 'max:99999999'], 'maximo' => ['nullable', 'numeric', 'min:0', 'max:99999999']]);
        $products = $catalog->search($filters);
        if ($request->routeIs('catalog.api.products')) {
            return CatalogProductResource::collection($products);
        }

        return view('catalog.index', ['products' => $products, 'categories' => $catalog->categories()]);
    }

    public function show(Request $request, CatalogQuery $catalog, string $slug): mixed
    {
        $product = $catalog->published()->where('slug', $slug)->first();
        if (! $product && preg_match('/^item-([0-9]+)$/D', $slug, $matches)) {
            $product = $catalog->published()->find($matches[1]);
            abort_unless($product && $product->catalogSlug() === $slug, 404);
        }
        abort_unless($product, 404);

        return $request->routeIs('catalog.api.product') ? new CatalogProductResource($product) : view('catalog.product', [
            'product' => $product,
            'relatedProducts' => $catalog->published()->where('id_categoria', $product->id_categoria)->where('productos.id_producto', '!=', $product->id_producto)->limit(4)->get(),
        ]);
    }

    public function categories(CatalogQuery $catalog): mixed
    {
        return response()->json(['data' => $catalog->categories()]);
    }

    public function image(CatalogQuery $catalog, ProductImage $images, int $id): mixed
    {
        return $images->response($catalog->published()->findOrFail($id));
    }

    public function sitemap(CatalogQuery $catalog): mixed
    {
        return response()->view('catalog.sitemap', ['products' => $catalog->published()->select('productos.id_producto', 'productos.slug')->cursor()], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
