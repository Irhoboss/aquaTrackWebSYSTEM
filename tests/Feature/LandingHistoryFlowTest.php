<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingHistoryFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_the_public_landing_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-scroll-progress', false);
    }

    public function test_signed_in_users_are_returned_to_their_workspace_from_landing(): void
    {
        $destinations = [
            'customer' => 'store.index',
            'driver' => 'driver.dashboard',
            'manager' => 'monitoring.index',
            'admin' => 'dashboard',
            'owner' => 'dashboard',
            'staff' => 'dashboard',
        ];

        foreach ($destinations as $role => $routeName) {
            $user = User::factory()->create([
                'username' => $role.'-'.uniqid(),
                'role' => $role,
                'is_active' => true,
                'must_change_password' => false,
            ]);

            $this->actingAs($user)
                ->get(route('home'))
                ->assertRedirect(route($routeName));
        }
    }
}
