<?php

namespace Tests\Feature\Reports;

use App\Enums\AdjustmentReason;
use App\Services\InventoryService;

class StockCardReportTest extends ReportTestCase
{
    public function test_empty_state_without_a_product(): void
    {
        $this->actingAs($this->admin)->get(route('reports.stock-card'))->assertOk()->assertSee('Choose a product to see its stock card.');
    }

    public function test_opening_in_out_and_closing_balances(): void
    {
        $inv = app(InventoryService::class);
        $this->travelTo(now()->setDate(2026, 11, 1)->setTime(9, 0));
        $inv->adjustStock($this->a, -100, AdjustmentReason::Damaged, null, $this->admin); // 1000 -> 900
        $this->travelTo(now()->setDate(2026, 12, 5)->setTime(9, 0));
        $this->sell($this->a, 4);                                                          // 896
        $inv->adjustStock($this->a, 10, AdjustmentReason::CountCorrection, null, $this->admin); // 906

        $r = $this->actingAs($this->admin)->get(route('reports.stock-card', ['product' => $this->a->id, 'from' => '2026-12-01']))->assertOk();
        $this->assertSame(900, $r->viewData('opening'));
        $this->assertSame(10, $r->viewData('in'));
        $this->assertSame(4, $r->viewData('out'));
        $this->assertSame(906, $r->viewData('closing'));
        $this->assertSame(906, $this->a->fresh()->stock_on_hand);
        $this->assertCount(2, $r->viewData('movements'));

        $r = $this->actingAs($this->admin)->get(route('reports.stock-card', ['product' => $this->a->id]));
        $this->assertSame(0, $r->viewData('opening'));
        $this->assertCount(3, $r->viewData('movements'));
        $this->assertSame($this->a->fresh()->stock_on_hand, $r->viewData('closing'));
    }
}
