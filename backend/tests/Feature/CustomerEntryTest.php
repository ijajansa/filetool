<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerEntryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_sign_in_retains_email_and_connects_the_validation_message_to_the_field(): void
    {
        $this->followingRedirects()->from(route('customer.login'))->post(route('customer.login.submit'), [
            'email' => 'customer@example.test',
            'password' => 'wrong-password',
        ])->assertOk()
            ->assertSee('value="customer@example.test"', false)
            ->assertSee('aria-describedby="customer-email-error"', false)
            ->assertSeeText('The sign-in details were not accepted.')
            ->assertSee('data-password-toggle="customer-password"', false);
    }

    public function test_customer_can_sign_in_when_registration_and_guest_access_are_disabled(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $customer = User::factory()->create(['password' => 'example-password'])->assignRole('Customer');
        DB::table('platform_controls')->insert([
            'id' => 1,
            'registration_enabled' => false,
            'guest_enabled' => false,
            'retention_hours' => 24,
        ]);

        $this->get(route('customer.login'))->assertOk()
            ->assertDontSeeText('Create an account')->assertDontSeeText('Continue as a guest');
        $this->post(route('customer.login.submit'), [
            'email' => $customer->email,
            'password' => 'example-password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($customer);
    }
}
