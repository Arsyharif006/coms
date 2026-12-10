<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\TicketDetail;
use App\Models\TicketSale;
use App\Services\OnlineTicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pembelian tiket online oleh pelanggan: pilih kursi -> bayar (sandbox) -> e-ticket.
 */
class PurchaseController extends Controller
{
    public function __construct(private OnlineTicketService $onlineTicketService) {}

    /**
     * Halaman pemilihan kursi untuk satu jadwal tayang.
     */
    public function seats(Showtime $showtime)
    {
        $movie = $showtime->movie;
        $studio = $showtime->studio;

        $blocked = $this->purchaseBlocked($showtime);

        if ($blocked !== null) {
            return redirect()->route('guest.movie', $movie)->with('error', $blocked);
        }

        if ($showtime->status !== 'scheduled' || $showtime->isExpired()) {
            return redirect()->route('guest.movie', $movie)->with('error', 'Jadwal tayang ini sudah tidak tersedia.');
        }

        $seatGroups = Seat::where('studio_id', $showtime->studio_id)
            ->where('is_active', true)
            ->orderBy('row')
            ->orderBy('seat_number')
            ->get()
            ->groupBy('row');

        $soldSeatIds = TicketDetail::where('showtime_id', $showtime->id)->pluck('seat_id')->all();
        $pendingCodes = $this->onlineTicketService->pendingSeatCodes($showtime);

        return view('purchase.seats', [
            'showtime' => $showtime,
            'movie' => $movie,
            'studio' => $studio,
            'seatGroups' => $seatGroups,
            'soldSeatIds' => $soldSeatIds,
            'pendingCodes' => $pendingCodes,
            'maxSeats' => OnlineTicketService::MAX_SEATS,
        ]);
    }

    /**
     * Buat transaksi pending + halaman pembayaran.
     */
    public function checkout(Request $request, Showtime $showtime)
    {
        $blocked = $this->purchaseBlocked($showtime);

        if ($blocked !== null) {
            return redirect()->route('guest.movie', $showtime->movie)->with('error', $blocked);
        }

        $request->validate([
            'seats' => 'required|array|min:1|max:'.OnlineTicketService::MAX_SEATS,
            'seats.*' => 'integer',
        ], [
            'seats.required' => 'Pilih minimal 1 kursi terlebih dahulu.',
            'seats.min' => 'Pilih minimal 1 kursi terlebih dahulu.',
        ]);

        try {
            $sale = $this->onlineTicketService->createPendingSale(
                $showtime,
                $request->input('seats'),
                Auth::guard('customer')->user()
            );
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('purchase.payment', $sale->payment)
            ->with('success', 'Kursi ditahan 10 menit. Silakan pilih metode pembayaran.');
    }

    /**
     * Halaman pembayaran (pilih metode: QRIS, GoPay, DANA, VA bank).
     */
    public function payment(Payment $payment)
    {
        $this->authorizePayment($payment);

        if ($payment->isPaid()) {
            return redirect()->route('purchase.success', $payment->ticket_sale_id);
        }

        if ($payment->isExpired()) {
            $this->onlineTicketService->markExpired($payment);

            return redirect()->route('purchase.seats', $payment->ticketSale->showtime_id)
                ->with('error', 'Waktu pembayaran habis (10 menit). Silakan pilih kursi ulang.');
        }

        $sale = $payment->ticketSale()->with(['showtime.movie', 'showtime.studio'])->firstOrFail();

        return view('purchase.payment', [
            'payment' => $payment,
            'sale' => $sale,
            'methods' => OnlineTicketService::PAYMENT_METHODS,
            'ewalletNumbers' => OnlineTicketService::EWALLET_NUMBERS,
            'selectedMethod' => $payment->method,
        ]);
    }

    /**
     * Pilih metode pembayaran (QRIS / e-wallet / Virtual Account bank).
     */
    public function selectMethod(Request $request, Payment $payment)
    {
        $this->authorizePayment($payment);

        $request->validate([
            'method' => 'required|in:'.implode(',', array_keys(OnlineTicketService::PAYMENT_METHODS)),
        ]);

        try {
            $this->onlineTicketService->selectMethod($payment, $request->string('method')->toString());
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('purchase.payment', $payment)
            ->with('success', 'Metode pembayaran dipilih. Selesaikan pembayaran sandbox Anda.');
    }

    /**
     * Konfirmasi pembayaran sandbox (otomatis diterima -> tiket terbit).
     */
    public function confirmSandbox(Request $request, Payment $payment)
    {
        $this->authorizePayment($payment);

        try {
            $sale = $this->onlineTicketService->confirmPayment($payment);
        } catch (\Exception $e) {
            return redirect()->route('purchase.seats', $payment->ticketSale->showtime_id)
                ->with('error', $e->getMessage());
        }

        return redirect()->route('purchase.success', $sale)
            ->with('success', 'Pembayaran sandbox diterima! E-ticket Anda sudah terbit.');
    }

    /**
     * Halaman e-ticket setelah pembayaran berhasil.
     */
    public function success(TicketSale $sale)
    {
        if ((int) $sale->customer_id !== (int) Auth::guard('customer')->id()) {
            abort(403);
        }

        if ($sale->status !== 'paid') {
            return redirect()->route('purchase.my')
                ->with('error', 'Transaksi belum dibayar.');
        }

        $sale->load(['showtime.movie', 'showtime.studio', 'details.seat', 'payment']);

        return view('purchase.success', [
            'sale' => $sale,
        ]);
    }

    /**
     * Daftar tiket milik pelanggan yang sedang login.
     */
    public function myTickets()
    {
        $sales = TicketSale::where('customer_id', Auth::guard('customer')->id())
            ->with(['showtime.movie', 'showtime.studio', 'details.seat', 'payment'])
            ->latest()
            ->get();

        return view('purchase.my', [
            'sales' => $sales,
        ]);
    }

    /**
     * Pastikan pembayaran benar milik pelanggan yang sedang login.
     */
    private function authorizePayment(Payment $payment): void
    {
        if ((int) $payment->customer_id !== (int) Auth::guard('customer')->id()) {
            abort(403);
        }
    }

    /**
     * Pembelian online hanya untuk film yang sedang tayang dan jadwal hari ini.
     */
    private function purchaseBlocked(Showtime $showtime): ?string
    {
        $movie = $showtime->movie;

        if ($movie === null) {
            return 'Film tidak ditemukan.';
        }

        if ($movie->status !== 'now_showing') {
            return 'Film ini belum tayang — pembelian tiket online hanya tersedia untuk film yang sedang tayang.';
        }

        if (! $showtime->showtime_date->isToday()) {
            return 'Pembelian tiket online hanya tersedia untuk jadwal tayang hari ini. Silakan pilih jadwal hari ini.';
        }

        return null;
    }
}
