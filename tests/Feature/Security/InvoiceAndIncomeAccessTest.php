<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Critical 2: anyone could download any invoice; /income leaked revenue. */
class InvoiceAndIncomeAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_download_an_invoice(): void
    {
        $order = $this->order($this->customer());

        $this->get("/order/pdf/{$order->id}")->assertRedirect(route('login.form'));
    }

    public function test_customer_cannot_download_someone_elses_invoice(): void
    {
        $order = $this->order($this->customer());

        $this->actingAs($this->customer())->get("/order/pdf/{$order->id}")->assertNotFound();
    }

    public function test_owner_and_admin_can_download_the_invoice(): void
    {
        $owner = $this->customer();
        $order = $this->order($owner);

        $this->actingAs($owner)->get("/order/pdf/{$order->id}")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin())->get("/order/pdf/{$order->id}")->assertOk();
    }

    public function test_income_chart_is_admin_only(): void
    {
        $this->get('/income')->assertNotFound();
        $this->get('/admin/income')->assertRedirect();
        $this->actingAs($this->customer())->get('/admin/income')->assertRedirect(route('user'));
        $this->actingAs($this->admin())->get('/admin/income')->assertOk()->assertJsonStructure(['January', 'December']);
    }
}
