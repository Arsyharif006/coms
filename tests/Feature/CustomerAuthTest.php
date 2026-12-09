<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Navbar menampilkan login pelanggan, footer menampilkan login petugas.
     */
    public function test_public_pages_show_separate_login_entries(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('user.login'), false)
            ->assertSee(route('login'), false);
    }

    /**
     * Halaman login & register pelanggan bisa diakses tanpa login.
     */
    public function test_customer_login_and_register_pages_are_available(): void
    {
        $this->get('/masuk')->assertOk();
        $this->get('/daftar')->assertOk();
    }

    /**
     * Registrasi pelanggan (username + email + password) langsung masuk.
     */
    public function test_customer_can_register_with_username_email_and_password(): void
    {
        $this->post('/daftar', [
            'username' => 'nontonbaik',
            'email' => 'baik@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('guest.home'));

        $this->assertAuthenticatedAs(
            Customer::whereEmail('baik@example.com')->firstOrFail(),
            'customer'
        );
        $this->assertDatabaseHas('customers', [
            'username' => 'nontonbaik',
            'email' => 'baik@example.com',
        ]);
    }

    /**
     * Login pelanggan memakai guard customer terpisah dari petugas.
     */
    public function test_customer_can_login_with_email_and_password(): void
    {
        $customer = Customer::factory()->create([
            'email' => 'pelanggan@example.com',
            'password' => 'password',
        ]);

        $this->post('/masuk', [
            'email' => 'pelanggan@example.com',
            'password' => 'password',
        ])->assertRedirect(route('guest.home'));

        $this->assertAuthenticatedAs($customer, 'customer');
    }

    /**
     * Login gagal ketika password salah.
     */
    public function test_customer_login_fails_with_wrong_password(): void
    {
        Customer::factory()->create([
            'email' => 'pelanggan@example.com',
            'password' => 'password',
        ]);

        $this->from('/masuk')->post('/masuk', [
            'email' => 'pelanggan@example.com',
            'password' => 'salah',
        ])->assertRedirect('/masuk');

        $this->assertGuest('customer');
    }

    /**
     * Pelanggan bisa logout dari panelnya.
     */
    public function test_customer_can_logout(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($customer, 'customer')
            ->post('/keluar')
            ->assertRedirect(route('guest.home'));

        $this->assertGuest('customer');
    }
}
