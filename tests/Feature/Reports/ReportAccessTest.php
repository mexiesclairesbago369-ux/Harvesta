<?php

namespace Tests\Feature\Reports;

class ReportAccessTest extends ReportTestCase
{
    public function test_cashier_is_forbidden_and_admin_allowed_on_every_report(): void
    {
        foreach (['reports.index', 'reports.sales', 'reports.inventory', 'reports.stock-card', 'reports.utang'] as $name) {
            $this->actingAs($this->cashier)->get(route($name))->assertForbidden();
            $this->actingAs($this->admin)->get(route($name))->assertOk();
        }
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('reports.sales'))->assertRedirect(route('login'));
    }
}
