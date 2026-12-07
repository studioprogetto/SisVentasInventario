<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveExpenseRequest;
use App\Services\Operations\AuditTrail;
use App\Services\Operations\Idempotency;
use App\Services\Reports\ReportQuery;
use App\Support\SearchTerms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        return $this->page($request, false);
    }

    public function listing(Request $request)
    {
        return $this->page($request, true);
    }

    public function categories(Request $request)
    {
        abort_unless($request->user()->isAdministrator(), 403);

        return view('expenses.categories', [
            'categories' => DB::table('categorias_gasto')->orderBy('nombre')->get(),
        ]);
    }

    private function page(Request $request, bool $listing)
    {
        $f = $request->validate(['q' => 'nullable|string|max:100', 'desde' => 'nullable|date_format:Y-m-d', 'hasta' => 'nullable|date_format:Y-m-d|after_or_equal:desde', 'categoria' => 'nullable|integer', 'estado' => 'nullable|in:activo,anulado']);
        $since = $f['desde'] ?? today()->startOfMonth()->toDateString();
        $until = $f['hasta'] ?? today()->toDateString();
        $query = DB::table('gastos_externos as g')->join('categorias_gasto as c', 'c.id', '=', 'g.categoria')->join('usuarios as u', 'u.id_usuario', '=', 'g.responsable')
            ->whereBetween('g.fecha', [$since, $until])->when($f['q'] ?? null, fn ($q, $v) => $q->where(SearchTerms::matching($v, ['g.nombre', 'g.descripcion', 'g.establecimiento', 'g.comprobante'])))
            ->when($f['categoria'] ?? null, fn ($q, $v) => $q->where('g.categoria', $v))->where('g.estado', $f['estado'] ?? 'activo');
        $filters = array_filter(array_intersect_key($f, array_flip(['desde', 'hasta', 'categoria'])));
        $data = [
            'categories' => DB::table('categorias_gasto')->orderBy('nombre')->get(),
            'since' => $since, 'until' => $until, 'filters' => $filters,
        ];

        if ($listing) {
            return view('expenses.list', $data + [
                'rows' => $query->select('g.*', 'c.nombre as categoria_nombre', 'u.nombre_completo')->orderBy('g.nombre')->orderBy('g.fecha')->paginate(12)->withQueryString(),
                'users' => DB::table('usuarios')->where('activo', 1)->get(['id_usuario', 'nombre_completo']),
            ]);
        }

        $daily = (clone $query)->where('g.estado', 'activo')->select('g.fecha')->selectRaw('SUM(g.importe) as importe')->groupBy('g.fecha')->orderBy('g.fecha')->get();
        $distribution = (clone $query)->where('g.estado', 'activo')->select('c.nombre')->selectRaw('SUM(g.importe) as importe')->groupBy('c.nombre')->orderByDesc('importe')->get();
        $totals = [];
        foreach (['Hoy' => today(), 'Semana' => today()->startOfWeek(), 'Mes' => today()->startOfMonth(), 'Año' => today()->startOfYear()] as $label => $start) {
            $totals[$label] = DB::table('gastos_externos')->where('estado', 'activo')->whereBetween('fecha', [$start->toDateString(), today()->toDateString()])->sum('importe');
        }

        return view('expenses.index', $data + [
            'daily' => $daily, 'distribution' => $distribution, 'totals' => $totals,
            'profit' => app(ReportQuery::class)->financialSummary($since, $until),
        ]);
    }

    public function save(SaveExpenseRequest $request, ?int $id = null)
    {
        $data = $request->safe()->except(['sustento', 'version', 'idempotency_key']);
        $path = $request->file('sustento')?->store('gastos', 'local');
        $usedPath = false;
        try {
            $persist = function () use ($request, $id, $data, $path, &$usedPath): array {
                return DB::transaction(function () use ($request, $id, $data, $path, &$usedPath) {
                    $user = $request->user()->getKey();
                    $row = $id ? DB::table('gastos_externos')->where('id', $id)->lockForUpdate()->firstOrFail() : null;
                    if ($row && ($row->estado !== 'activo' || $row->version !== (int) $request->input('version'))) {
                        throw ValidationException::withMessages(['gasto' => 'El gasto cambió o está anulado. Recarga antes de editar.']);
                    }
                    if ($path) {
                        $data['sustento'] = $path;
                    }
                    if (! $id) {
                        $data['id_turno'] = $data['metodo_pago'] === 'efectivo'
                            ? DB::table('turnos_caja')->where(['id_usuario' => $user, 'estado' => 'abierto'])->value('id_turno') : null;
                    }
                    $data['siguiente_fecha'] = $data['periodicidad'] === 'diaria' ? \Carbon\Carbon::parse($data['fecha'])->addDay()->toDateString()
                        : ($data['periodicidad'] === 'mensual' ? \Carbon\Carbon::parse($data['fecha'])->addMonthNoOverflow()->toDateString() : null);
                    $data += ['modificado_por' => $user, 'updated_at' => now()];
                    if ($id) {
                        DB::table('gastos_externos')->where('id', $id)->update($data + ['version' => $row->version + 1]);
                    } else {
                        $id = DB::table('gastos_externos')->insertGetId($data + ['creado_por' => $user, 'created_at' => now()]);
                    }
                    app(AuditTrail::class)->record($user, $row ? 'editar' : 'crear', 'gastos_externos', $id, ['antes' => $row, 'despues' => $data]);
                    $usedPath = $path !== null;

                    return ['id' => $id];
                }, 3);
            };
            if ($id) {
                $persist();
            } else {
                $fingerprint = $data + ['sustento_sha256' => $request->file('sustento') ? hash_file('sha256', $request->file('sustento')->getRealPath()) : null];
                app(Idempotency::class)->execute((int) $request->user()->getKey(), 'gasto_externo', $request->input('idempotency_key'), $fingerprint, $persist);
            }
            if ($path && ! $usedPath) {
                Storage::disk('local')->delete($path);
            }
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            } throw $e;
        }

        return redirect()->route('expenses.list')->with('status', 'Gasto externo guardado en soles.');
    }

    public function cancel(Request $request, int $id)
    {
        $data = $request->validate(['motivo' => 'required|string|min:5|max:255']);
        DB::transaction(function () use ($request, $id, $data) {
            $row = DB::table('gastos_externos')->where('id', $id)->lockForUpdate()->firstOrFail();
            if ($row->estado !== 'activo') {
                throw ValidationException::withMessages(['gasto' => 'Este gasto ya está anulado.']);
            }
            DB::table('gastos_externos')->where('id', $id)->update(['estado' => 'anulado', 'version' => $row->version + 1, 'modificado_por' => $request->user()->getKey(), 'updated_at' => now()]);
            app(AuditTrail::class)->record($request->user()->getKey(), 'anular', 'gastos_externos', $id, $data);
        }, 3);

        return back()->with('status', 'Gasto anulado. Se conserva su historial.');
    }

    public function category(Request $request)
    {
        abort_unless($request->user()->isAdministrator(), 403);
        $data = $request->validate(['nombre' => 'required|string|max:100|unique:categorias_gasto,nombre']);
        DB::transaction(function () use ($request, $data) {
            $id = DB::table('categorias_gasto')->insertGetId($data);
            app(AuditTrail::class)->record($request->user()->getKey(), 'crear', 'categorias_gasto', $id, $data);
        });

        return back()->with('status', 'Categoría de gasto creada.');
    }

    public function updateCategory(Request $request, int $id)
    {
        abort_unless($request->user()->isAdministrator(), 403);
        $data = $request->validate(['nombre' => 'required|string|max:100|unique:categorias_gasto,nombre,'.$id]);
        DB::table('categorias_gasto')->where('id', $id)->update($data);
        app(AuditTrail::class)->record($request->user()->getKey(), 'editar', 'categorias_gasto', $id, $data);

        return back()->with('status', 'Categoría de gasto actualizada.');
    }

    public function categoryState(Request $request, int $id)
    {
        abort_unless($request->user()->isAdministrator(), 403);
        $data = $request->validate(['activo' => 'required|boolean']);
        DB::table('categorias_gasto')->where('id', $id)->update(['activo' => (bool) $data['activo']]);
        app(AuditTrail::class)->record($request->user()->getKey(), $data['activo'] ? 'activar' : 'desactivar', 'categorias_gasto', $id);

        return back()->with('status', $data['activo'] ? 'Categoría activada.' : 'Categoría desactivada.');
    }

    public function attachment(int $id)
    {
        $path = DB::table('gastos_externos')->where('id', $id)->value('sustento');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }
}
