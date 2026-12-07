<?php

namespace App\Services\Notifications;

use App\Models\Usuario;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class NotificationFeed
{
    public function forUser(Usuario $user): array
    {
        $items = [];
        $add = function ($title, $message, $url = null) use (&$items) {
            $items[] = compact('title', 'message', 'url');
        };
        if ($user->fecha_nacimiento) {
            $birth = \Carbon\Carbon::parse($user->fecha_nacimiento);
            for ($days = 0; $days <= 7; $days++) {
                if (today()->addDays($days)->format('m-d') === $birth->format('m-d')) {
                    $add($days ? '¡Prepárate para tu cumpleaños!' : '¡Feliz cumpleaños!',
                        $days ? "Tu cumpleaños es en $days ".($days === 1 ? 'día.' : 'días.') : 'Tu equipo te desea un feliz día.', route('profile.index'));
                    break;
                }
            }
        }
        if ($user->can('compras_ver_lista')) {
            $orders = DB::table('compras')->whereIn('estado', ['solicitada', 'pedido_realizado', 'recepcion_parcial'])->pluck('id_compra');
            foreach ($orders as $id) {
                $items[] = ['key' => 'compra-pendiente-'.$id, 'title' => 'Compra por recibir',
                    'message' => "La orden #{$id} tiene productos pendientes de recepción.", 'url' => route('purchases.show', $id)];
            }
        }
        if ($user->can('transferencias_crear')) {
            $transfers = DB::table('transferencias')->where('estado', 'enviada')->pluck('id');
            foreach ($transfers as $id) {
                $items[] = ['key' => 'transferencia-enviada-'.$id, 'title' => 'Transferencia en tránsito',
                    'message' => "La transferencia #{$id} espera recepción.", 'url' => route('transfers.index')];
            }
        }
        if ($user->can('caja_gestionar') && DB::table('turnos_caja')->where('id_usuario',$user->getKey())->where('estado','abierto')->where('fecha_apertura','<',today())->exists()) {
            $add('Turno anterior abierto', 'Revisa el efectivo y el cierre de tu turno.', route('cash.index'));
        }
        if ($user->can('backups_gestionar') && DB::table('auditoria_operaciones')->whereIn('accion',['backup_fallido','backup_cierre','crear_backup'])->orderByDesc('id')->value('accion') === 'backup_fallido') {
            $add('Falló la copia de seguridad', 'Verifica las copias recientes.', route('backups.index'));
        }
        if ($user->isAdministrator() && is_array($notice = Cache::store('file')->get('server-incident'))) {
            $items[] = ['key'=>$notice['key'], 'title'=>IncidentCause::TITLE, 'message'=>$notice['message'], 'url'=>null];
        }
        return $items;
    }
}
