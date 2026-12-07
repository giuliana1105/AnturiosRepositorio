<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use Tests\TestCase;

class HomeControllerAuthTest extends TestCase
{
    public function test_guest_is_redirected_before_loading_another_warehouse(): void
    {
        $response = app(HomeController::class)->bodega(64);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('login'), $response->headers->get('Location'));
    }

    public function test_guest_is_redirected_before_loading_the_master_dashboard(): void
    {
        $response = app(HomeController::class)->master();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('login'), $response->headers->get('Location'));
    }
}
