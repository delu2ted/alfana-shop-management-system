<?php

namespace Tests\Feature;

use Tests\TestCase;

class PurchaseTest extends TestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_purchase_pages_require_authentication(): void
    {
        $this->get(route('purchases.index'))
            ->assertRedirect(route('login'));

        $this->get(route('purchases.create'))
            ->assertRedirect(route('login'));
    }
}