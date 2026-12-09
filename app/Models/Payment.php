<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pembayaran tiket online (sandbox). Satu pembayaran untuk satu transaksi tiket.
 */
class Payment extends Model
{
    protected $fillable = [
        'payment_code',
        'ticket_sale_id',
        'customer_id',
        'method',
        'account_number',
        'amount',
        'status',
        'is_sandbox',
        'paid_at',
        'expires_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_sandbox' => 'boolean',
        'paid_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function ticketSale(): BelongsTo
    {
        return $this->belongsTo(TicketSale::class, 'ticket_sale_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired'
            || ($this->status === 'pending' && $this->expires_at !== null && $this->expires_at->isPast());
    }

    /**
     * Label tampilan untuk metode pembayaran.
     */
    public function methodLabel(): string
    {
        return match ($this->method) {
            'qris' => 'QRIS',
            'gopay' => 'GoPay',
            'dana' => 'DANA',
            'va_bca' => 'BCA Virtual Account',
            'va_mandiri' => 'Mandiri Virtual Account',
            'va_bri' => 'BRI Virtual Account',
            'va_bni' => 'BNI Virtual Account',
            default => 'Belum dipilih',
        };
    }
}
