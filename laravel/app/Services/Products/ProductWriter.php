<?php

declare(strict_types=1);

namespace App\Services\Products;

use App\Models\Usuario;
use App\Services\Inventory\StockLedger;
use App\Services\Operations\AuditTrail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class ProductWriter
{
    public function __construct(private StockLedger $stock, private AuditTrail $audit) {}

    public function save(int $user, array $data, ?int $id = null, ?UploadedFile $image = null): int
    {
        abort_unless(Usuario::findOrFail($user)->isAdministrator(), 403);
        $creating = $id === null;
        if (! $creating && ! empty($data['stock_inicial'])) {
            throw ValidationException::withMessages(['stock_inicial' => 'Usa un ajuste de inventario para modificar existencias.']);
        }
        $path = $image?->store('productos', 'local');
        try {
            return DB::transaction(function () use ($user, $data, $id, $path, $creating): int {
                $fields = array_intersect_key($data, array_flip(['nombre', 'descripcion', 'id_categoria', 'id_almacen', 'id_proveedor_preferido', 'codigo_barra', 'precio_compra', 'precio_venta', 'stock_minimo', 'imagen_url', 'publicado']));
                $fields['nombre'] = trim(preg_replace('/\s+/u', ' ', $fields['nombre']));
                $fields['codigo_barra'] = trim($fields['codigo_barra'] ?? '') ?: null;
                $existing = $id ? DB::table('productos')->where('id_producto', $id)->lockForUpdate()->firstOrFail() : null;
                $check = $fields;
                if ($existing) {
                    foreach (['nombre', 'codigo_barra'] as $field) {
                        if (ProductIdentity::normalize($fields[$field]) === ProductIdentity::normalize($existing->$field)) {
                            unset($check[$field]);
                        }
                    }
                }
                if ($duplicate = app(ProductIdentity::class)->duplicate($check, $id)) {
                    throw ValidationException::withMessages(['nombre' => "Este producto ya se encuentra registrado en el sistema (#{$duplicate->id_producto}: {$duplicate->nombre}). Verifica la información antes de continuar."]);
                }
                if ($existing?->costo_promedio !== null) {
                    unset($fields['precio_compra']);
                }
                if ($existing?->producto_original_id && (float) $fields['precio_venta'] < (float) ($existing->costo_promedio ?? $existing->precio_compra)) {
                    throw ValidationException::withMessages(['precio_venta' => 'El precio del defectuoso debe cubrir su costo real. Una venta excepcional requiere autorización y motivo en el POS.']);
                }
                $fields['publicado'] = (bool) ($fields['publicado'] ?? false);
                if ($path) {
                    $fields['imagen_path'] = 'storage:'.$path;
                    $fields['imagen_url'] = null;
                } elseif (! empty($fields['imagen_url'])) {
                    $fields['imagen_path'] = null;
                }
                if ($id) {
                    DB::table('productos')->where('id_producto', $id)->lockForUpdate()->firstOrFail();
                    DB::table('productos')->where('id_producto', $id)->update($fields);
                } else {
                    $id = DB::table('productos')->insertGetId($fields + ['stock' => 0, 'activo' => 1], 'id_producto');
                    DB::table('productos')->where('id_producto', $id)->update(['slug' => 'producto-'.$id]);
                }
                // Reserve changed identities; unchanged legacy duplicates keep their historical record.
                if ($creating) {
                    app(ProductIdentity::class)->reserve($id, $fields);
                } else {
                    foreach (['nombre', 'codigo_barra'] as $field) {
                        if (array_key_exists($field, $check)) {
                            DB::table('identidades_producto')->where('producto', $id)->where('clave', hash('sha256', $field.':'.ProductIdentity::normalize($existing->$field)))->delete();
                        }
                        if (array_key_exists($field, $check) && ProductIdentity::normalize($check[$field]) !== '') {
                            $key = hash('sha256', $field.':'.ProductIdentity::normalize($check[$field]));
                            DB::table('identidades_producto')->insertOrIgnore(['clave' => $key, 'producto' => $id]);
                            if ((int) DB::table('identidades_producto')->where('clave', $key)->lockForUpdate()->value('producto') !== $id) {
                                throw ValidationException::withMessages(['nombre' => 'Este producto ya se encuentra registrado en el sistema.']);
                            }
                        }
                    }
                }
                DB::table('existencias')->insertOrIgnore(['id_producto' => $id, 'id_almacen' => (int) $data['id_almacen'], 'stock' => 0, 'saldo_inicial' => 0, 'created_at' => now()]);
                if (! empty($data['stock_inicial'])) {
                    $initial = (int) ($data['stock_inicial'] ?? 0);
                    if ($initial > 0) {
                        $this->stock->move($id, (int) $data['id_almacen'], $initial, 'ajuste_positivo', $user, $id, 'Existencias iniciales al crear el producto');
                    }
                }
                $this->audit->record($user, 'guardar', 'productos', $id, $fields);

                return $id;
            }, 3);
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }

    public function state(int $user, int $id, bool $active): void
    {
        abort_unless(Usuario::findOrFail($user)->isAdministrator(), 403);
        DB::transaction(function () use ($user, $id, $active): void {
            DB::table('productos')->where('id_producto', $id)->lockForUpdate()->firstOrFail();
            DB::table('productos')->where('id_producto', $id)->update(['activo' => $active]);
            $this->audit->record($user, 'estado', 'productos', $id, ['activo' => $active]);
        });
    }
}
