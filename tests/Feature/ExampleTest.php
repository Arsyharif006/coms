<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Beranda publik (daftar film) bisa diakses tanpa login.
     */
    public function test_guest_can_view_public_home(): void
    {
        $this->get('/')->assertStatus(200);
    }

    /**
     * Halaman cek tiket bisa diakses tanpa login.
     */
    public function test_guest_can_view_check_ticket_page(): void
    {
        $this->get('/cek-tiket')->assertStatus(200);
    }

    /**
     * Dashboard diproteksi: pengguna belum login dialihkan ke login.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    /**
     * Halaman login bisa diakses tanpa autentikasi.
     */
    public function test_login_page_is_available(): void
    {
        $this->get('/login')->assertStatus(200);
    }
}
