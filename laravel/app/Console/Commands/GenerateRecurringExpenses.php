<?php

namespace App\Console\Commands;

use App\Services\Notifications\Inbox;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class GenerateRecurringExpenses extends Command
{
    protected $signature = 'expenses:generate-recurring';
    protected $description = 'Registra los gastos diarios y mensuales que hayan vencido.';

    public function handle(Inbox $inbox): int
    {
        DB::transaction(function () use ($inbox): void {
            $templates = DB::table('gastos_externos')->where('estado', 'activo')->whereIn('periodicidad', ['diaria', 'mensual'])
                ->whereNotNull('siguiente_fecha')->whereDate('siguiente_fecha', '<=', today())->lockForUpdate()->get();
            foreach ($templates as $template) {
                while ($template->siguiente_fecha && $template->siguiente_fecha <= today()->toDateString()) {
                    $date = $template->siguiente_fecha;
                    $inserted = DB::table('gastos_externos')->insertOrIgnore([
                        'nombre' => $template->nombre, 'categoria' => $template->categoria, 'descripcion' => $template->descripcion,
                        'importe' => $template->importe, 'fecha' => $date, 'responsable' => $template->responsable,
                        'establecimiento' => $template->establecimiento, 'metodo_pago' => $template->metodo_pago,
                        'comprobante' => null, 'sustento' => null, 'estado' => 'activo', 'creado_por' => $template->creado_por,
                        'modificado_por' => $template->modificado_por, 'version' => 1, 'created_at' => now(), 'updated_at' => now(),
                        'periodicidad' => 'unica', 'gasto_recurrente_id' => $template->id, 'fecha_programada' => $date,
                    ]);
                    if ($inserted) {
                        $inbox->admins("gasto-recurrente-{$template->id}-{$date}", 'Gasto recurrente registrado',
                            "{$template->nombre} · {$date}", route('expenses.list', ['desde' => $date, 'hasta' => $date]));
                    }
                    $template->siguiente_fecha = $template->periodicidad === 'diaria'
                        ? \Carbon\Carbon::parse($date)->addDay()->toDateString()
                        : \Carbon\Carbon::parse($date)->addMonthNoOverflow()->toDateString();
                }
                DB::table('gastos_externos')->where('id', $template->id)->update(['siguiente_fecha' => $template->siguiente_fecha]);
            }
        }, 3);

        return self::SUCCESS;
    }
}
