<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Support\CommercialTestCase;

final class NotificationInboxTest extends CommercialTestCase
{
    public function test_low_stock_uses_a_summary_alert_and_links_to_the_full_report(): void
    {
        for ($number = 1; $number <= 13; $number++) {
            DB::table('productos')->insert([
                'nombre' => sprintf('Producto bajo %02d', $number),
                'stock' => 500,
                'stock_minimo' => 2,
                'activo' => 1,
            ]);
        }
        DB::table('productos')->insert(['nombre' => 'Producto inactivo', 'stock_minimo' => 2, 'activo' => 0]);
        DB::table('existencias')->where('id_producto', $this->product)->update(['stock' => 2]);

        $this->admin();
        $serial = $this->getJson(route('notifications.status'))->assertOk()->assertJsonPath('unread', 0)->json('latest');
        $this->getJson(route('notifications.status'))->assertOk()->assertJsonPath('latest', $serial);
        $this->get(route('notifications.index', ['conservar' => 1]))
            ->assertOk()->assertSee('Tienes 14 productos con bajo stock')
            ->assertSee(route('reports.show', ['type' => 'stock-bajo']))
            ->assertDontSee('Producto bajo 01')->assertDontSee('Producto inactivo');

        DB::table('productos')->insert(['nombre' => 'Producto bajo nuevo', 'stock_minimo' => 1, 'activo' => 1]);
        $this->getJson(route('notifications.status'))->assertOk()->assertJsonPath('unread', 1);
        $newSerial = $this->getJson(route('notifications.status'))->assertOk()->json('latest');
        $this->assertGreaterThan($serial, $newSerial);
        $this->get(route('notifications.index', ['conservar' => 1]))
            ->assertOk()->assertSee('Nuevo producto con bajo stock')
            ->assertSee('Se detectaron 1 producto nuevo')->assertDontSee('Producto bajo nuevo');

        DB::table('existencias')->where('id_producto', $this->product)->update(['stock' => 3]);
        $this->getJson(route('notifications.status'))->assertOk()->assertJsonPath('latest', $newSerial);
        DB::table('existencias')->where('id_producto', $this->product)->update(['stock' => 0]);
        $this->assertGreaterThan($newSerial, $this->getJson(route('notifications.status'))->assertOk()->json('latest'));
    }

    public function test_inbox_does_not_expose_stock_to_users_without_inventory_permission(): void
    {
        DB::table('existencias')->where('id_producto', $this->product)->update(['stock' => 0]);
        $user = $this->userWithPermissions([]);

        $this->actingAs($user)->getJson(route('notifications.status'))->assertOk()->assertJson(['latest' => 0, 'unread' => 0]);
        $this->get(route('notifications.index'))->assertOk()->assertDontSee('Productos con bajo stock');
    }

    public function test_expense_category_activity_reaches_the_inbox_after_success(): void
    {
        DB::table('roles')->where('id_rol', $this->operator->id_rol)->update(['nombre_rol' => 'administrador']);
        $this->operator->unsetRelation('rol');
        $category = DB::table('categorias_gasto')->insertGetId(['nombre' => 'Servicios de prueba']);
        $recipient = $this->operator->getKey();

        $this->actingAs($this->operator)->from(route('expenses.categories'))
            ->put(route('expenses.category.update', $category), ['nombre' => 'Servicios operativos'])
            ->assertRedirect(route('expenses.categories'));
        $this->patch(route('expenses.category.state', $category), ['activo' => 0])->assertRedirect();
        $this->assertDatabaseHas('avisos_usuario', ['usuario' => $recipient, 'titulo' => 'Categoría de gasto actualizada']);
        $this->assertDatabaseHas('avisos_usuario', ['usuario' => $recipient, 'titulo' => 'Categoría de gasto desactivada']);
    }
}
