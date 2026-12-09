<?php

namespace Tests\Feature\Reports;

use App\Models\Customer;

class UtangReportTest extends ReportTestCase
{
    public function test_buckets_sum_to_balances_and_overdue_comes_first(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 1));
        $late = Customer::factory()->create(['credit_limit' => 10000, 'name' => 'Late Farmer']);
        $this->sell($this->a, 2, 'utang', 0, $late); // 200, due ~Aug 30, so 90+ days past due in December
        $this->travelTo(now()->setDate(2026, 12, 1));
        $fresh = Customer::factory()->create(['credit_limit' => 10000, 'name' => 'Fresh Farmer']);
        $this->sell($this->a, 9, 'utang', 0, $fresh); // 900, current, bigger balance

        $r = $this->actingAs($this->admin)->get(route('reports.utang'))->assertOk();
        $customers = $r->viewData('customers');

        $this->assertSame('Late Farmer', $customers[0]->name);
        $this->assertSame('Fresh Farmer', $customers[1]->name);
        $this->assertSame(1, $r->viewData('overdueCount'));
        $this->assertSame('1100.00', $r->viewData('outstanding'));

        $totals = $r->viewData('totals');
        $this->assertSame('200.00', $totals['90_plus']);
        $this->assertSame('900.00', $totals['current']);
        $this->assertSame('1100.00', bcadd(bcadd($totals['current'], $totals['1_30'], 2), bcadd(bcadd($totals['31_60'], $totals['61_90'], 2), $totals['90_plus'], 2), 2));
        $r->assertSee('Late Farmer')->assertSee('Overdue');
    }

    public function test_index_links_customers_with_balances(): void
    {
        $c = Customer::factory()->create(['credit_limit' => 10000]);
        $this->sell($this->a, 1, 'utang', 0, $c);
        $this->actingAs($this->admin)->get(route('reports.index'))->assertOk()->assertSee($c->name);
    }
}
