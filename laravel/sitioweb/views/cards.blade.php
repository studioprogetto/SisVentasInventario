<div class="product-grid">
@forelse($products as $product)
@php
 $stockTotal = max(0, (int) ($product->stock_total ?? 0));
 $hasPhoto = filled($product->imagen_path) || filled($product->imagen_url);
@endphp
<article class="product-card" data-product-id="{{ $product->id_producto }}" data-product-slug="{{ $product->catalogSlug() }}" data-product-name="{{ $product->nombre }}" data-product-price="{{ $product->precio_venta }}" data-product-stock="{{ min(99, $stockTotal) }}" data-product-category="{{ $product->categoria->nombre }}">
<div class="product-media {{ $hasPhoto ? 'has-photo' : 'without-photo' }}">
<a href="{{ route('catalog.product', $product->catalogSlug()) }}" aria-label="Ver {{ $product->nombre }}">
@if($hasPhoto)<img src="{{ route('catalog.image', $product->id_producto) }}" alt="{{ $product->nombre }}" width="440" height="440" loading="lazy" decoding="async">
@else<div class="product-placeholder" aria-hidden="true"><span class="placeholder-mark">S<span>&</span>P</span><span class="placeholder-line"></span><span class="placeholder-category">{{ $product->categoria->nombre }}</span></div>@endif
</a>
<span class="stock-tag {{ $stockTotal > 0 ? 'is-available' : 'is-empty' }}">{{ $stockTotal > 0 ? 'Disponible' : 'Agotado' }}</span>
<div class="card-tools"><button class="tool-btn" type="button" data-save="{{ $product->id_producto }}" aria-label="Guardar {{ $product->nombre }}" aria-pressed="false"><svg><use href="#i-heart"/></svg></button><button class="tool-btn" type="button" data-quick="{{ $product->catalogSlug() }}" aria-label="Vista rápida de {{ $product->nombre }}"><svg><use href="#i-eye"/></svg></button></div>
</div>
<div class="product-info"><span class="product-category">{{ $product->categoria->nombre }}</span><a href="{{ route('catalog.product', $product->catalogSlug()) }}" class="product-name">{{ $product->nombre }}</a><div class="product-bottom"><strong class="product-price">S/ {{ number_format((float) $product->precio_venta, 2) }}</strong>
@if($stockTotal > 0)<button type="button" class="add-btn" data-add="{{ $product->id_producto }}" aria-label="Agregar {{ $product->nombre }} al carrito"><svg><use href="#i-plus"/></svg><span>Agregar</span></button>@else<a class="notify-link" href="https://wa.me/{{ preg_replace('/[^0-9]/', '', config('business.phone')) }}?text={{ rawurlencode('Hola, avísenme cuando esté disponible '.$product->nombre) }}" target="_blank" rel="noopener">Consultar disponibilidad ↗</a>@endif
</div></div></article>
@empty
<div class="empty-state"><h2>No encontramos productos</h2><p>Prueba otra búsqueda o explora todas las categorías.</p><a class="btn btn-dark" href="{{ route('catalog.index') }}">Ver catálogo</a></div>
@endforelse
</div>
