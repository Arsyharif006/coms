<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Movie;
use App\Models\Payment;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\TicketSale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnlineTicketPurchaseTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Beli tiket wajib login pelanggan: dialihkan ke halaman login pelanggan.
     */
    public function test_guest_is_redirected_to_customer_login_when_buying_ticket(): void
    {
        $showtime = $this->createShowtime();

        $this->get(route('purchase.seats', $showtime))->assertRedirect(route('user.login'));
    }

    /**
     * Alur lengkap: pilih kursi -> pembayaran sandbox (QRIS) -> e-ticket terbit.
     */
    public function test_customer_can_buy_ticket_and_sandbox_payment_is_accepted(): void
    {
        $showtime = $this->createShowtime();
        $customer = Customer::factory()->create();
        $seatIds = Seat::where('studio_id', $showtime->studio_id)->limit(2)->pluck('id')->all();

        $this->actingAs($customer, 'customer');

        // 1. Halaman pilih kursi
        $this->get(route('purchase.seats', $showtime))->assertOk();

        // 2. Checkout -> transaksi pending + halaman pembayaran
        $response = $this->post(route('purchase.checkout', $showtime), ['seats' => $seatIds]);
        $payment = Payment::first();
        $response->assertRedirect(route('purchase.payment', $payment));

        $this->assertDatabaseHas('ticket_sales', [
            'customer_id' => $customer->id,
            'status' => 'pending',
            'total_seats' => 2,
        ]);

        // 3. Pilih metode pembayaran QRIS
        $this->post(route('purchase.method', $payment), ['method' => 'qris'])
            ->assertRedirect(route('purchase.payment', $payment));

        $this->assertSame('qris', $payment->fresh()->method);
        $this->assertSame('QRIS', $payment->fresh()->ticketSale->payment_method);

        // 4. Konfirmasi pembayaran sandbox -> tiket terbit
        $sale = $payment->fresh()->ticketSale;
        $this->post(route('purchase.sandbox', $payment))
            ->assertRedirect(route('purchase.success', $sale));

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $sale->fresh()->status);
        $this->assertNotNull($sale->fresh()->paid_at);
        $this->assertDatabaseCount('ticket_details', 2);

        // 5. E-ticket bisa dilihat pelanggan
        $this->get(route('purchase.success', $sale))->assertOk();
    }

    /**
     * Nomor kursi dua digit tetap ditampilkan dalam urutan angka seperti di admin.
     */
    public function test_customer_seat_map_uses_numeric_seat_number_order(): void
    {
        $showtime = $this->createShowtime();
        $studio = $showtime->studio;
        Seat::create([
            'studio_id' => $studio->id,
            'row' => 'A',
            'seat_number' => 10,
            'seat_code' => 'A10',
            'is_active' => true,
        ]);

        $this->actingAs(Customer::factory()->create(), 'customer')
            ->get(route('purchase.seats', $showtime))
            ->assertOk()
            ->assertSeeInOrder([
                'data-seat-code="A1"',
                'data-seat-code="A2"',
                'data-seat-code="A10"',
            ]);
    }

    /**
     * Virtual Account bank: nomor VA terisi dan pembayaran diterima sandbox.
     */
    public function test_customer_can_pay_with_bank_virtual_account(): void
    {
        $showtime = $this->createShowtime();
        $customer = Customer::factory()->create();
        $seatId = Seat::where('studio_id', $showtime->studio_id)->first()->id;

        $this->actingAs($customer, 'customer')
            ->post(route('purchase.checkout', $showtime), ['seats' => [$seatId]]);

        $payment = Payment::first();

        $this->post(route('purchase.method', $payment), ['method' => 'va_bca']);

        $payment->refresh();
        $this->assertSame('va_bca', $payment->method);
        $this->assertStringStartsWith('8081', $payment->account_number);
        $this->assertSame('Virtual Account', $payment->ticketSale->payment_method);

        $this->post(route('purchase.sandbox', $payment))->assertRedirect(
            route('purchase.success', $payment->ticketSale)
        );
        $this->assertSame('paid', $payment->fresh()->status);
    }

    /**
     * Kursi yang sedang diproses pembeli lain tidak bisa dibeli ulang.
     */
    public function test_pending_seat_cannot_be_purchased_by_another_customer(): void
    {
        $showtime = $this->createShowtime();
        $seatId = Seat::where('studio_id', $showtime->studio_id)->first()->id;

        $this->actingAs(Customer::factory()->create(), 'customer')
            ->post(route('purchase.checkout', $showtime), ['seats' => [$seatId]])
            ->assertRedirect();

        $other = Customer::factory()->create();

        $this->actingAs($other, 'customer')
            ->post(route('purchase.checkout', $showtime), ['seats' => [$seatId]])
            ->assertSessionHas('error');

        $this->assertSame(1, TicketSale::count());
    }

    /**
     * Film coming soon tidak bisa dibeli: hanya film sedang tayang.
     */
    public function test_coming_soon_movie_cannot_be_purchased(): void
    {
        $showtime = $this->createShowtime();
        $showtime->movie->update(['status' => 'coming_soon']);

        $this->actingAs(Customer::factory()->create(), 'customer')
            ->get(route('purchase.seats', $showtime))
            ->assertRedirect(route('guest.movie', $showtime->movie))
            ->assertSessionHas('error');

        $this->post(route('purchase.checkout', $showtime), [
            'seats' => [Seat::where('studio_id', $showtime->studio_id)->first()->id],
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('ticket_sales', 0);
    }

    /**
     * Film dengan jadwal selain hari ini tidak bisa dibeli: pembelian online khusus jadwal hari ini.
     */
    public function test_showtime_other_than_today_cannot_be_purchased(): void
    {
        $showtime = $this->createShowtime();
        $showtime->update(['showtime_date' => now()->addDay()->toDateString()]);

        $this->actingAs(Customer::factory()->create(), 'customer')
            ->get(route('purchase.seats', $showtime))
            ->assertRedirect(route('guest.movie', $showtime->movie))
            ->assertSessionHas('error');

        $this->post(route('purchase.checkout', $showtime), [
            'seats' => [Seat::where('studio_id', $showtime->studio_id)->first()->id],
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('ticket_sales', 0);
    }

    /**
     * Buat studio + kursi + film + jadwal tayang hari ini untuk pengujian.
     */
    private function createShowtime(): Showtime
    {
        $studio = Studio::create([
            'name' => 'Studio Uji '.uniqid(),
            'studio_type' => 'Regular',
            'capacity' => 4,
            'status' => 'active',
        ]);

        foreach ([['A', 1], ['A', 2], ['B', 1], ['B', 2]] as [$row, $number]) {
            Seat::create([
                'studio_id' => $studio->id,
                'row' => $row,
                'seat_number' => $number,
                'seat_code' => $row.$number,
                'is_active' => true,
            ]);
        }

        $movie = Movie::create([
            'title' => 'Film Uji '.uniqid(),
            'genre' => 'Drama',
            'duration' => 120,
            'age_rating' => '13+',
            'synopsis' => 'Film untuk pengujian pembelian tiket online.',
            'status' => 'now_showing',
        ]);

        return Showtime::create([
            'movie_id' => $movie->id,
            'studio_id' => $studio->id,
            'showtime_date' => today()->toDateString(),
            'start_time' => '12:00:00',
            'end_time' => '23:59:59',
            'ticket_price' => 50000,
            'status' => 'scheduled',
        ]);
    }
}
