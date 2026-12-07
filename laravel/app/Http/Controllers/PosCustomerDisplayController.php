<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\PosCustomerDisplay;
use Illuminate\Http\Request;

final class PosCustomerDisplayController extends Controller
{
    public function __construct(private PosCustomerDisplay $display) {}

    public function show(string $token)
    {
        abort_unless($this->display->publicState($token), 404);

        return response()->view('sales.customer-display', [
            'stateUrl' => route('pos.customer-display.state', $token),
        ])->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function state(string $token)
    {
        $state = $this->display->publicState($token);
        abort_unless($state, 404);

        return response()->json($state)->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function publish(Request $request, string $token)
    {
        $data = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'phase' => ['required', 'in:active,calculating,completed'],
            'currency' => ['required', 'string', 'max:8'],
            'total' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'customer' => ['nullable', 'string', 'max:120'],
            'loyalty' => ['nullable', 'integer', 'min:0', 'max:12'],
            'items' => ['present', 'array', 'max:200'],
            'items.*.name' => ['required', 'string', 'max:180'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'items.*.subtotal' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ]);
        $data['items'] = array_values(array_map(static fn (array $item): array => [
            'name' => trim($item['name']),
            'quantity' => (int) $item['quantity'],
            'unit_price' => (float) $item['unit_price'],
            'subtotal' => (float) $item['subtotal'],
        ], $data['items']));
        $this->display->publish($token, (int) $request->user()->getKey(), $data);

        return response()->json(['success' => true])->header('Cache-Control', 'no-store');
    }

    public function close(Request $request, string $token)
    {
        $version = $this->display->close($token, (int) $request->user()->getKey());

        return response()->json(['success' => true, 'version' => $version]);
    }
}
