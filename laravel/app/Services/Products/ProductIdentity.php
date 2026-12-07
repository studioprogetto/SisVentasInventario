<?php

namespace App\Services\Products;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProductIdentity
{
    public static function normalize(?string $text): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text ?? '')));
    }

    public function duplicate(array $data, ?int $except = null): ?object
    {
        // Compare normalized legacy names too, including records predating identity keys.
        foreach (DB::table('productos')->select('id_producto', 'nombre', 'codigo_barra')->orderBy('id_producto')->cursor() as $row) {
            if ($row->id_producto === $except) {
                continue;
            }
            foreach (['nombre', 'codigo_barra'] as $field) {
                $value = self::normalize($data[$field] ?? null);
                if ($value !== '' && $value === self::normalize($row->$field)) {
                    return $row;
                }
            }
        }

        return null;
    }

    public function reserve(int $id, array $data): void
    {
        $keys = [];
        foreach (['nombre', 'codigo_barra'] as $field) {
            $normal = self::normalize($data[$field] ?? null);
            if ($normal === '') {
                continue;
            }
            $key = hash('sha256', $field.':'.$normal);
            $keys[] = $key;
            DB::table('identidades_producto')->insertOrIgnore(['clave' => $key, 'producto' => $id]);
            $owner = DB::table('identidades_producto')->where('clave', $key)->lockForUpdate()->value('producto');
            if ((int) $owner !== $id) {
                throw ValidationException::withMessages(['nombre' => "Este producto ya se encuentra registrado en el sistema (#$owner). Verifica la información antes de continuar."]);
            }
        }
        DB::table('identidades_producto')->where('producto', $id)->whereNotIn('clave', $keys)->delete();
    }
}
