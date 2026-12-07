<?php

namespace App\Services\Notifications;

use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

class Inbox
{
    public function __construct(private LowStockAlerts $stock) {}

    public function mine(Usuario $user)
    {
        return DB::table('avisos_usuario')->where('usuario', $user->getKey())
            ->where('clave', '<>', LowStockAlerts::STATE_KEY);
    }

    public function sync(Usuario $user): void
    {
        $this->mine($user)->where('eliminado', '<=', now()->subDays(30))->delete();
        $this->stock->sync($user, $this);
        $date = now();
        $rows = array_map(fn (array $item) => [
            'usuario' => $user->getKey(),
            'clave' => $item['key'] ?? hash('sha256', $item['title'].$item['message'].$date->format('Y-m')),
            'titulo' => $item['title'],
            'mensaje' => $item['message'],
            'url' => $item['url'],
            'created_at' => $date,
        ], app(NotificationFeed::class)->forUser($user));

        foreach (array_chunk($rows, 100) as $batch) {
            $existing = $this->mine($user)->whereIn('clave', array_column($batch, 'clave'))->pluck('clave')->flip();
            $new = array_filter($batch, fn (array $row) => ! $existing->has($row['clave']));
            if ($new) {
                DB::table('avisos_usuario')->insertOrIgnore($new);
            }
        }
    }

    public function send(int $user, string $key, string $title, string $message, ?string $url = null): void
    {
        DB::table('avisos_usuario')->insertOrIgnore([
            'usuario'=>$user,'clave'=>$key,'titulo'=>$title,'mensaje'=>$message,'url'=>$url,'created_at'=>now(),
        ]);
    }

    public function admins(string $key, string $title, string $message, ?string $url = null): void
    {
        $ids = Usuario::where('activo', true)->whereHas('rol', fn ($query) => $query->whereRaw('LOWER(nombre_rol) = ?', ['administrador']))->pluck('id_usuario');
        foreach ($ids as $id) $this->send($id,$key,$title,$message,$url);
    }

    public function unread(Usuario $user): int
    {
        $this->sync($user);
        return $this->mine($user)->whereNull('leido')->whereNull('eliminado')->count();
    }

    public function snapshot(Usuario $user): array
    {
        $active = $this->mine($user)->whereNull('eliminado');

        return [
            'latest' => (int) (clone $active)->max('id'),
            'unread' => (clone $active)->whereNull('leido')->count(),
        ];
    }
}
