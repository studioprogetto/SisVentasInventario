{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>{{ route('catalog.index') }}</loc></url>@foreach(['home','nosotros','contacto','preguntasFrecuentes','terminosCondiciones','politicasPrivacidad'] as $page)<url><loc>{{ route('store.'.$page) }}</loc></url>@endforeach
@foreach($products as $product)<url><loc>{{ route('catalog.product',$product->catalogSlug()) }}</loc></url>@endforeach</urlset>
