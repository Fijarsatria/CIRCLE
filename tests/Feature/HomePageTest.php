<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    // Rute / adalah halaman peta publik yang menjadi pintu masuk CIRCLE.
    public function test_guest_can_open_the_home_page(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
