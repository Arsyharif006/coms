<?php namespace App\Models; use Illuminate\Database\Eloquent\Model;
class TicketDetail extends Model {
 protected $fillable=['ticket_sale_id','showtime_id','seat_id','ticket_code','price','status'];
 public function sale(){return $this->belongsTo(TicketSale::class,'ticket_sale_id');}
 public function showtime(){return $this->belongsTo(Showtime::class);}
 public function seat(){return $this->belongsTo(Seat::class);}
}