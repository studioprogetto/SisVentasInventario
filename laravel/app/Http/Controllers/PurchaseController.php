<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Services\Purchases\PurchaseReceipt;
use App\Services\Queries\BackOfficeQueries;
use App\Support\SearchTerms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PurchaseController extends Controller
{
    public const STATES = ['borrador' => 'Borrador', 'pendiente_envio' => 'Pendiente de envío', 'pedido_realizado' => 'Pedido realizado',
        'solicitada' => 'Pedido realizado', 'recepcion_parcial' => 'Recepción parcial', 'recibida' => 'Recibido', 'pagada' => 'Pagado', 'cancelada' => 'Cancelado'];

    public function index(Request $request, BackOfficeQueries $lookups)
    {
        $f = $request->validate(['q' => 'nullable|string|max:100', 'proveedor' => 'nullable|integer', 'estado' => 'nullable|in:'.implode(',', array_keys(self::STATES)),
            'desde' => 'nullable|date', 'hasta' => 'nullable|date|after_or_equal:desde', 'recepcion' => 'nullable|integer', 'defectuosos' => 'nullable|boolean']);
        $query = Compra::with(['proveedor', 'almacen'])
            ->when($f['proveedor'] ?? null, fn ($q, $v) => $q->where('id_proveedor', $v))
            ->when($f['estado'] ?? null, fn ($q, $v) => $q->where('estado', $v))
            ->when($f['desde'] ?? null, fn ($q, $v) => $q->whereDate('fecha_compra', '>=', $v))
            ->when($f['hasta'] ?? null, fn ($q, $v) => $q->whereDate('fecha_compra', '<=', $v))
            ->when($f['q'] ?? null, fn ($q, $v) => $q->whereHas('detalles.producto', fn ($p) => $p->where(SearchTerms::matching($v, ['nombre', 'codigo_barra']))))
            ->when($f['recepcion'] ?? null, fn ($q, $v) => $q->whereIn('id_compra', DB::table('recepciones_compra')->where('id', $v)->select('compra')))
            ->when($f['defectuosos'] ?? false, fn ($q) => $q->whereIn('id_compra', DB::table('recepciones_compra as r')->join('lotes_compra as l', 'l.recepcion', '=', 'r.id')->where('l.defectuoso', 1)->select('r.compra')));
        $ids = (clone $query)->select('id_compra');
        $receipts = DB::table('recepciones_compra')->whereIn('compra', $ids);
        $lots = DB::table('lotes_compra')->whereIn('recepcion', (clone $receipts)->select('id'));
        $stats = ['pendientes' => (clone $query)->whereIn('estado', ['borrador', 'pendiente_envio', 'pedido_realizado', 'solicitada'])->count(),
            'parciales' => (clone $query)->where('estado', 'recepcion_parcial')->count(),
            'proximas' => (clone $query)->whereIn('estado', ['pedido_realizado', 'solicitada', 'recepcion_parcial'])->whereBetween('fecha_estimada', [today(), today()->addDays(7)])->count(),
            'recibidas' => (clone $query)->whereIn('estado', ['recibida', 'pagada'])->count(),
            'transporte' => $receipts->sum('transporte_base'), 'costo' => $lots->sum('costo_total_base'),
            'defectuosas' => (clone $lots)->where('defectuoso', 1)->sum('cantidad')];

        return view('purchases.index', ['purchases' => $query->orderByDesc('id_compra')->paginate(12)->withQueryString(), 'stats' => $stats, 'states' => self::STATES] + $lookups->lookups());
    }

    public function show(int $id)
    {
        $purchase = Compra::with(['proveedor', 'almacen', 'usuario', 'detalles.producto'])->findOrFail($id);
        $receipts = DB::table('recepciones_compra as r')->join('usuarios as u', 'u.id_usuario', '=', 'r.usuario')->where('compra', $id)->select('r.*', 'u.nombre_completo')->orderByDesc('r.id')->get();
        $lots = DB::table('lotes_compra as l')->join('productos as p', 'p.id_producto', '=', 'l.producto')->whereIn('recepcion', $receipts->pluck('id'))->select('l.*', 'p.nombre')->get();
        $received = $lots->groupBy('detalle_compra')->map(fn ($rows) => $rows->sum('cantidad'));
        $events = DB::table('auditoria_operaciones')->where(['entidad' => 'compras', 'referencia' => (string) $id])->orderByDesc('id')->get();

        $defectiveMargins = DB::table('productos')->whereIn('producto_original_id', $purchase->detalles->pluck('id_producto'))->pluck('margen_recuperacion', 'producto_original_id');

        return view('purchases.show', compact('purchase', 'receipts', 'lots', 'received', 'events', 'defectiveMargins') + ['states' => self::STATES]);
    }

    public function transition(Request $request, PurchaseReceipt $service, int $id)
    {
        $data = $request->validate(['estado' => 'required|in:pendiente_envio,pedido_realizado,cancelada', 'motivo' => 'required|string|min:5|max:255']);
        abort_if($data['estado'] === 'cancelada' && ! $request->user()->isAdministrator(), 403);
        $service->transition($request->user()->getKey(), $id, $data['estado'], $data['motivo']);

        return back()->with('status', 'Estado de compra actualizado.');
    }
}
