<div class="cards">
    @forelse($products as $product)
        @php($stockTotal = (int) ($product->stock_total ?? 0))
        <article class="card">
            <a href="{{ route('catalog.product', $product->catalogSlug()) }}"><img src="{{ route('catalog.image', $product->id_producto) }}" alt="{{ $product->nombre }}" width="320" height="240" loading="lazy" style="width:100%;object-fit:contain"><h2>{{ $product->nombre }}</h2></a>
            <p>{{ $product->categoria->nombre }}</p>
            <p><strong>S/ {{ $product->precio_venta }}</strong></p>
            <p>{{ $stockTotal > 0 ? 'Disponible' : 'Agotado' }}</p>
        <button type="button" data-save="{{ $product->id_producto }}">♡ Guardar</button>
        </article>
    @empty
        <p>No hay productos publicados que coincidan con la búsqueda.</p>
    @endforelse
</div>
