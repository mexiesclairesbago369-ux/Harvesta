<?php

namespace Tests\Feature\Reports;

use App\Models\Product;

class InventoryReportTest extends ReportTestCase
{
    public function test_totals_and_filters(): void
    {
        Product::query()->update(['is_active' => false]);
        $x = Product::factory()->create(['cost_price' => 10, 'selling_price' => 15, 'stock_on_hand' => 20, 'reorder_level' => 5]);
        $low = Product::factory()->create(['cost_price' => 100, 'selling_price' => 150, 'stock_on_hand' => 3, 'reorder_level' => 5]);
        $out = Product::factory()->create(['cost_price' => 100, 'selling_price' => 150, 'stock_on_hand' => 0, 'reorder_level' => 5]);
        $gone = Product::factory()->create(['cost_price' => 1, 'selling_price' => 2, 'stock_on_hand' => 9, 'is_active' => false]);

        $r = $this->actingAs($this->admin)->get(route('reports.inventory'))->assertOk();
        $this->assertSame('500.00', $r->viewData('stock_value')); // 200 + 300 + 0
        $this->assertSame('750.00', $r->viewData('retail_value')); // 300 + 450
        $this->assertSame(3, $r->viewData('products')->count());
        $this->assertSame(2, $r->viewData('low'));
        $this->assertSame(1, $r->viewData('out'));
        $r->assertDontSee($gone->sku);

        $r = $this->actingAs($this->admin)->get(route('reports.inventory', ['stock' => 'low']));
        $this->assertEqualsCanonicalizing([$low->id, $out->id], $r->viewData('products')->pluck('product.id')->all());

        $r = $this->actingAs($this->admin)->get(route('reports.inventory', ['stock' => 'out']));
        $this->assertSame([$out->id], $r->viewData('products')->pluck('product.id')->all());

        $r = $this->actingAs($this->admin)->get(route('reports.inventory', ['inactive' => 1]));
        $this->assertSame(4 + 2, $r->viewData('products')->count());
        $r->assertSee($gone->sku);

        $r = $this->actingAs($this->admin)->get(route('reports.inventory', ['category' => $x->category_id]));
        $this->assertTrue($r->viewData('products')->every(fn ($row) => $row['product']->category_id === $x->category_id));
        $this->assertNotNull($x);
    }
}
