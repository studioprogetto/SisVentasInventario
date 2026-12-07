<nav class="module-actions expense-navigation" aria-label="Secciones de gastos externos">
    @unless(request()->routeIs('expenses.index'))
        <a class="btn btn-secondary" href="{{ route('expenses.index', $filters ?? []) }}">Ver gráficos</a>
    @endunless
    @unless(request()->routeIs('expenses.list'))
        <a class="btn btn-primary" href="{{ route('expenses.list', $filters ?? []) }}">Ver gastos</a>
    @endunless
    @if(auth()->user()->isAdministrator() && !request()->routeIs('expenses.categories'))
        <a class="btn btn-primary" href="{{ route('expenses.categories') }}">Ver categorías</a>
    @endif
</nav>
