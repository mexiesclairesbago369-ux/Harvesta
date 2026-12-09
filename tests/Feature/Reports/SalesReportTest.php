<?php

namespace Tests\Feature\Reports;

use App\Models\Customer;

class SalesReportTest extends ReportTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 20)->setTime(9, 0));
        $this->sell($this->a, 1); // outside the default range
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(10, 0));
        $this->sell($this->a, 3, 'cash', 20);   // 300 - 20 = 280, cost 150
        $this->sell($this->b, 2, 'gcash');      // 80, cost 40
        $customer = Customer::factory()->create(['credit_limit' => 5000]);
        $this->sell($this->a, 1, 'utang', 0, $customer); // 100, cost 50
        $voided = $this->sell($this->a, 5);
        $this->sales->void($voided, $this->admin, 'Mistake');
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(12, 0));
    }

    public function test_default_range_totals_exclude_voided_and_other_months(): void
    {
        $response = $this->actingAs($this->admin)->get(route('reports.sales'))->assertOk();
        $s = $response->viewData('summary');

        $this->assertSame('480.00', $s['gross']);
        $this->assertSame('20.00', $s['discount']);
        $this->assertSame('460.00', $s['net']);
        $this->assertSame('240.00', $s['cost']);
        $this->assertSame('220.00', $s['profit']);
        $this->assertSame(47.83, $s['margin']);
        $this->assertSame(3, $s['count']);
        $response->assertSee('Voided sales are excluded.');
    }

    public function test_payment_type_totals_and_daily_rows(): void
    {
        $response = $this->actingAs($this->admin)->get(route('reports.sales'));
        $p = $response->viewData('payments');
        $this->assertSame(['count' => 1, 'total' => '280.00'], ['count' => $p['cash']['count'], 'total' => $p['cash']['total']]);
        $this->assertSame('80.00', $p['gcash']['total']);
        $this->assertSame('100.00', $p['utang']['total']);

        $daily = $response->viewData('daily');
        $this->assertCount(1, $daily);
        $this->assertSame(3, $daily[0]['count']);
        $this->assertSame('460.00', $daily[0]['net']);
        $this->assertSame('240.00', $daily[0]['cost']);
        $this->assertSame('220.00', $daily[0]['profit']);
        $this->assertCount(3, $response->viewData('sales'));
    }

    public function test_date_range_filters(): void
    {
        $r = $this->actingAs($this->admin)->get(route('reports.sales', ['from' => '2026-11-01', 'to' => '2026-11-30']))->assertOk();
        $this->assertSame(1, $r->viewData('summary')['count']);
        $this->assertSame('100.00', $r->viewData('summary')['net']);

        $r = $this->actingAs($this->admin)->get(route('reports.sales', ['from' => '2026-12-11', 'to' => '2026-12-12']))->assertOk();
        $this->assertSame(0, $r->viewData('summary')['count']);
        $r->assertSee('No sales in this range.');
    }

    public function test_invalid_dates_fall_back_to_the_default(): void
    {
        foreach ([
            ['from' => 'nope', 'to' => '2026-12-12'],
            ['from' => '2026-12-12', 'to' => '2026-12-01'],
            ['from' => '2024-01-01', 'to' => '2026-12-12'],
        ] as $query) {
            $r = $this->actingAs($this->admin)->get(route('reports.sales', $query))->assertOk();
            $this->assertSame('2026-12-01', $r->viewData('from')->format('Y-m-d'));
            $this->assertSame('2026-12-15', $r->viewData('to')->format('Y-m-d'));
        }
    }
}
