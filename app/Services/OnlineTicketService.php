<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\TicketDetail;
use App\Models\TicketSale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Alur pembelian tiket online (pembayaran sandbox).
 *
 * Sandbox otomatis menerima pembayaran: setelah metode dipilih,
 * pembayaran dikonfirmasi otomatis dan tiket langsung diterbitkan.
 */
class OnlineTicketService
{
    public const MAX_SEATS = 10;

    /** Menit tahan kursi / batas waktu pembayaran sandbox. */
    public const PAYMENT_HOLD_MINUTES = 10;

    public const PAYMENT_METHODS = [
        'qris' => 'QRIS',
        'gopay' => 'GoPay',
        'dana' => 'DANA',
        'va_bca' => 'BCA Virtual Account',
        'va_mandiri' => 'Mandiri Virtual Account',
        'va_bri' => 'BRI Virtual Account',
        'va_bni' => 'BNI Virtual Account',
    ];

    public const EWALLET_NUMBERS = [
        'gopay' => '081288990011',
        'dana' => '081377889900',
    ];

    public const VA_PREFIXES = [
        'va_bca' => '8081',
        'va_mandiri' => '8082',
        'va_bri' => '8083',
        'va_bni' => '8084',
    ];

    /**
     * Kode pembayaran ke label metode pada kolom pembayaran transaksi.
     */
    public static function salePaymentMethod(string $method): string
    {
        return match ($method) {
            'qris' => 'QRIS',
            'gopay' => 'GoPay',
            'dana' => 'Dana',
            default => 'Virtual Account',
        };
    }

    /**
     * Kode kursi yang sedang ditahan transaksi pending (belum bayar).
     *
     * @return array<int, string>
     */
    public function pendingSeatCodes(Showtime $showtime): array
    {
        return TicketSale::where('showtime_id', $showtime->id)
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subMinutes(self::PAYMENT_HOLD_MINUTES + 5))
            ->get(['seats_snapshot'])
            ->flatMap(fn (TicketSale $sale) => $sale->seats_snapshot ?? [])
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Buat transaksi pending + pembayaran sandbox untuk pelanggan.
     */
    public function createPendingSale(Showtime $showtime, array $seatIds, Customer $customer): TicketSale
    {
        $seatIds = array_values(array_unique(array_map('intval', $seatIds)));

        if (empty($seatIds)) {
            throw new \Exception('Pilih minimal 1 kursi.');
        }

        if (count($seatIds) > self::MAX_SEATS) {
            throw new \Exception('Maksimal '.self::MAX_SEATS.' kursi per transaksi.');
        }

        return DB::transaction(function () use ($showtime, $seatIds, $customer) {
            $show = Showtime::where('id', $showtime->id)->lockForUpdate()->firstOrFail();

            if ($show->status !== 'scheduled') {
                throw new \Exception('Jadwal tidak tersedia ('.$show->status.').');
            }

            if ($show->isExpired()) {
                throw new \Exception('Jadwal tayang sudah lewat — tiket tidak dapat dibeli.');
            }

            if (! $show->showtime_date->isToday()) {
                throw new \Exception('Pembelian online hanya tersedia untuk jadwal tayang hari ini.');
            }

            $validCount = Seat::whereIn('id', $seatIds)
                ->where('studio_id', $show->studio_id)
                ->where('is_active', true)
                ->count();

            if ($validCount !== count($seatIds)) {
                throw new \Exception('Ada kursi tidak valid / nonaktif.');
            }

            $sold = TicketDetail::where('showtime_id', $show->id)->whereIn('seat_id', $seatIds)->exists();

            if ($sold) {
                throw new \Exception('Kursi sudah terjual! Silakan pilih kursi lain.');
            }

            $pendingCodes = $this->pendingSeatCodes($show);
            $chosenCodes = Seat::whereIn('id', $seatIds)->pluck('seat_code')->all();

            if (array_intersect($chosenCodes, $pendingCodes) !== []) {
                throw new \Exception('Ada kursi yang sedang diproses pembeli lain. Silakan pilih kursi lain.');
            }

            $seats = Seat::whereIn('id', $seatIds)->orderBy('seat_code')->get();
            $total = $show->ticket_price * $seats->count();

            do {
                $trx = 'TRX-'.date('Ymd').'-'.strtoupper(Str::random(6));
            } while (TicketSale::where('transaction_code', $trx)->exists());

            $sale = TicketSale::create([
                'transaction_code' => $trx,
                'showtime_id' => $show->id,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'total_seats' => $seats->count(),
                'total_amount' => $total,
                'status' => 'pending',
                'seats_snapshot' => $seats->pluck('seat_code')->toArray(),
                'notes' => 'Pembelian online oleh '.$customer->username.' (sandbox)',
            ]);

            do {
                $payCode = 'PAY-'.date('Ymd').'-'.strtoupper(Str::random(6));
            } while (Payment::where('payment_code', $payCode)->exists());

            Payment::create([
                'payment_code' => $payCode,
                'ticket_sale_id' => $sale->id,
                'customer_id' => $customer->id,
                'amount' => $total,
                'status' => 'pending',
                'is_sandbox' => true,
                'expires_at' => now()->addMinutes(self::PAYMENT_HOLD_MINUTES),
            ]);

            return $sale->load('payment');
        });
    }

    /**
     * Pilih metode pembayaran & isi nomor tujuan (VA / e-wallet).
     */
    public function selectMethod(Payment $payment, string $method): Payment
    {
        if (! isset(self::PAYMENT_METHODS[$method])) {
            throw new \Exception('Metode pembayaran tidak dikenal.');
        }

        if (! $payment->isPending()) {
            throw new \Exception('Pembayaran sudah tidak menunggu pembayaran.');
        }

        if ($payment->isExpired()) {
            throw new \Exception('Waktu pembayaran habis. Silakan pesan ulang tiket.');
        }

        $payment->update([
            'method' => $method,
            'account_number' => $this->accountNumberFor($method, $payment),
        ]);

        $payment->ticketSale()->update([
            'payment_method' => self::salePaymentMethod($method),
        ]);

        return $payment->refresh();
    }

    /**
     * Nomor tujuan pembayaran (Virtual Account / e-wallet) untuk metode tertentu.
     */
    public function accountNumberFor(string $method, Payment $payment): string
    {
        if (isset(self::EWALLET_NUMBERS[$method])) {
            return self::EWALLET_NUMBERS[$method];
        }

        if (isset(self::VA_PREFIXES[$method])) {
            return self::VA_PREFIXES[$method].str_pad((string) $payment->id, 10, '0', STR_PAD_LEFT);
        }

        return '-';
    }

    /**
     * Konfirmasi pembayaran sandbox -> terbitkan tiket.
     * Sandbox otomatis menerima pembayaran (tidak ada uang nyata).
     */
    public function confirmPayment(Payment $payment): TicketSale
    {
        return DB::transaction(function () use ($payment) {
            $fresh = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($fresh->isPaid()) {
                return $fresh->ticketSale()->firstOrFail();
            }

            if ($fresh->isExpired()) {
                $fresh->update(['status' => 'expired']);
                $fresh->ticketSale()->where('status', 'pending')->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                ]);

                throw new \Exception('Waktu pembayaran habis. Silakan pesan ulang tiket.');
            }

            $sale = TicketSale::where('id', $fresh->ticket_sale_id)->lockForUpdate()->firstOrFail();

            if ($sale->status === 'paid') {
                $fresh->update(['status' => 'paid', 'paid_at' => now()]);

                return $sale;
            }

            $show = Showtime::where('id', $sale->showtime_id)->lockForUpdate()->firstOrFail();

            if ($show->status !== 'scheduled' || $show->isExpired()) {
                throw new \Exception('Jadwal tayang sudah lewat — pembayaran dibatalkan.');
            }

            $seatCodes = $sale->seats_snapshot ?? [];
            $seats = Seat::where('studio_id', $show->studio_id)
                ->whereIn('seat_code', $seatCodes)
                ->get();

            if ($seats->count() !== count($seatCodes)) {
                throw new \Exception('Data kursi tidak ditemukan — pembayaran dibatalkan.');
            }

            $conflict = TicketDetail::where('showtime_id', $show->id)
                ->whereIn('seat_id', $seats->pluck('id'))
                ->exists();

            if ($conflict) {
                $fresh->update(['status' => 'cancelled']);
                $sale->update(['status' => 'cancelled', 'cancelled_at' => now()]);

                throw new \Exception('Kursi sudah terjual oleh pembeli lain — dana (sandbox) dikembalikan.');
            }

            foreach ($seats as $seat) {
                do {
                    $ticketCode = 'TIX-'.strtoupper(Str::random(8));
                } while (TicketDetail::where('ticket_code', $ticketCode)->exists());

                TicketDetail::create([
                    'ticket_sale_id' => $sale->id,
                    'showtime_id' => $show->id,
                    'seat_id' => $seat->id,
                    'ticket_code' => $ticketCode,
                    'price' => $show->ticket_price,
                    'status' => 'valid',
                ]);
            }

            $sale->update([
                'status' => 'paid',
                'paid_at' => now(),
                'payment_method' => $fresh->method ? self::salePaymentMethod($fresh->method) : $sale->payment_method,
            ]);

            $fresh->update(['status' => 'paid', 'paid_at' => now()]);

            return $sale->refresh();
        });
    }

    /**
     * Batalkan pembayaran yang kedaluwarsa (transaksi pending -> cancelled).
     */
    public function markExpired(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $fresh = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if (! $fresh->isPending() || ! $fresh->isExpired()) {
                return;
            }

            $fresh->update(['status' => 'expired']);
            $fresh->ticketSale()->where('status', 'pending')->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);
        });
    }
}
