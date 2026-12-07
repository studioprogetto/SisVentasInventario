<?php

namespace Tests\Feature;

use App\Services\Cash\CashSession;
use App\Services\Sales\SaleCheckout;
use App\Services\Dashboard\DashboardQuery;
use Tests\Support\CommercialTestCase;

final class DashboardSegmentsTest extends CommercialTestCase
{
    public function test_payment_segment_filters_sales_products_and_charts_consistently(): void
    {
        app(CashSession::class)->open($this->operator->getKey(), '0');
        app(SaleCheckout::class)->checkout($this->operator->getKey(), $this->cart());
        app(SaleCheckout::class)->checkout($this->operator->getKey(), $this->cart(['metodo_pago' => 'yape']));
        $query = app(DashboardQuery::class);
        $all = $query->summary(today()->toDateString(), today()->toDateString());
        $cash = $query->summary(today()->toDateString(), today()->toDateString(), 'efectivo');
        $this->assertSame(2, $all['sales_count']);
        $this->assertSame(1, $cash['sales_count']);
        $this->assertEquals($all['sales_total'] / 2, $cash['sales_total']);
        $this->assertEquals(2, $cash['products_sold']);
        $this->assertEquals(2, $cash['top_products']->first()->unidades);
        $this->assertCount(1, $cash['payments']);
        $this->assertEquals($cash['sales_total'], $cash['sales_series'][0]['value']);
        $this->assertEquals($all['gross_profit'] / 2, $cash['gross_profit']);
    }
}
