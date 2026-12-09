<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketSale extends Model
{
    protected $fillable = ['transaction_code', 'showtime_id', 'user_id', 'employee_id', 'customer_id', 'customer_name', 'total_seats', 'total_amount', 'payment_method', 'status', 'seats_snapshot', 'paid_at', 'cancelled_at', 'notes'];

    protected $casts = ['seats_snapshot' => 'array', 'total_amount' => 'decimal:2', 'paid_at' => 'datetime', 'cancelled_at' => 'datetime'];

    public function showtime()
    {
        return $this->belongsTo(Showtime::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class, 'ticket_sale_id');
    }

    public function details()
    {
        return $this->hasMany(TicketDetail::class, 'ticket_sale_id');
    }
}
