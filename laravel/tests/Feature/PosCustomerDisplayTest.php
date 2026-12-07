<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\PosCustomerDisplay;
use Tests\Support\CommercialTestCase;

final class PosCustomerDisplayTest extends CommercialTestCase
{
    public function test_each_pos_has_an_isolated_public_customer_screen(): void
    {
        $display = app(PosCustomerDisplay::class);
        $owner = (int) $this->operator->getKey();
        $first = $display->open($owner);
        $second = $display->open($owner);

        $display->publish($first, $owner, $this->payload(1));

        $this->assertSame('active', $display->publicState($first)['phase']);
        $this->assertSame('idle', $display->publicState($second)['phase']);
        $this->assertArrayNotHasKey('owner', $display->publicState($first));
    }

    public function test_authenticated_pos_can_publish_and_close_its_screen(): void
    {
        $display = app(PosCustomerDisplay::class);
        $token = $display->open((int) $this->operator->getKey());
        $this->actingAs($this->operator)
            ->postJson(route('pos.customer-display.publish', $token), $this->payload(1))
            ->assertOk()->assertJsonPath('success', true);

        $this->getJson(route('pos.customer-display.state', $token))
            ->assertOk()->assertJsonPath('phase', 'active')->assertJsonMissingPath('owner');

        $this->deleteJson(route('pos.customer-display.close', $token))
            ->assertOk()->assertJsonPath('success', true);
        $this->getJson(route('pos.customer-display.state', $token))
            ->assertOk()->assertJsonPath('enabled', false)->assertJsonPath('items', []);
    }

    public function test_idle_customer_screens_expire_after_pos_stops_heartbeating(): void
    {
        $display = app(PosCustomerDisplay::class);
        $owner = (int) $this->operator->getKey();
        $token = $display->open($owner);
        $display->publish($token, $owner, $this->payload(1));

        $this->travel(181)->seconds();

        $state = $display->publicState($token);
        $this->assertFalse($state['enabled']);
        $this->assertSame('idle', $state['phase']);
        $this->assertSame([], $state['items']);
        $this->assertSame(2, $state['version']);
    }

    public function test_completed_sale_display_clears_after_one_minute(): void
    {
        $display = app(PosCustomerDisplay::class);
        $owner = (int) $this->operator->getKey();
        $token = $display->open($owner);
        $display->publish($token, $owner, $this->payload(1, 'completed'));

        $this->travel(61)->seconds();

        $state = $display->publicState($token);
        $this->assertFalse($state['enabled']);
        $this->assertSame('idle', $state['phase']);
    }

    private function payload(int $version, string $phase = 'active'): array
    {
        return [
            'version' => $version,
            'phase' => $phase,
            'currency' => 'S/',
            'total' => 25,
            'customer' => 'Cliente de prueba',
            'loyalty' => 2,
            'items' => [[
                'name' => 'Papel', 'quantity' => 1, 'unit_price' => 25, 'subtotal' => 25,
            ]],
        ];
    }
}
