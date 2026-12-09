<?php namespace App\Services;
use App\Models\{Showtime,Seat,TicketSale,TicketDetail};
use Illuminate\Support\Facades\DB; use Illuminate\Support\Str; use Exception;

class TicketingService {
 public function sell(int $showtimeId, array $seatIds, string $payment, $user, ?string $customer=null): TicketSale {
  if(empty($seatIds)) throw new Exception('Pilih minimal 1 kursi.');
  if(count($seatIds)>10) throw new Exception('Maksimal 10 kursi per transaksi.');
  return DB::transaction(function() use($showtimeId,$seatIds,$payment,$user,$customer){
   $show = Showtime::where('id',$showtimeId)->lockForUpdate()->firstOrFail();
   if($show->status!=='scheduled') throw new Exception('Jadwal tidak tersedia ('.$show->status.')');
   if($show->isExpired()) throw new Exception('Jadwal tayang sudah lewat ('.$show->ends_at->format('d M Y H:i').') — tiket tidak dapat dijual lagi.');
   // 1. Kursi harus milik studio ini & aktif
   $validCount = Seat::whereIn('id',$seatIds)->where('studio_id',$show->studio_id)->where('is_active',true)->count();
   if($validCount!==count($seatIds)) throw new Exception('Ada kursi tidak valid / nonaktif.');
   // 2. Cek sudah terjual (validasi backend ulang)
   $sold = TicketDetail::where('showtime_id',$show->id)->whereIn('seat_id',$seatIds)->exists();
   if($sold) throw new Exception('Kursi sudah terjual! Silakan pilih kursi lain.');
   // 3. Hitung total
   $seats = Seat::whereIn('id',$seatIds)->orderBy('seat_code')->get();
   $total = $show->ticket_price * $seats->count();
   // 4. Buat kode unik
   do{ $trx='TRX-'.date('Ymd').'-'.strtoupper(Str::random(6)); }while(TicketSale::where('transaction_code',$trx)->exists());
   $sale = TicketSale::create([
    'transaction_code'=>$trx,'showtime_id'=>$show->id,
    'user_id'=>$user->id,'employee_id'=>$user->employee_id,
    'customer_name'=>$customer,'total_seats'=>$seats->count(),
    'total_amount'=>$total,'payment_method'=>$payment,
    'status'=>'paid','seats_snapshot'=>$seats->pluck('seat_code')->toArray(),
    'paid_at'=>now(),
   ]);
   foreach($seats as $s){
    do{ $tc='TIX-'.strtoupper(Str::random(8)); }while(TicketDetail::where('ticket_code',$tc)->exists());
    TicketDetail::create(['ticket_sale_id'=>$sale->id,'showtime_id'=>$show->id,'seat_id'=>$s->id,'ticket_code'=>$tc,'price'=>$show->ticket_price,'status'=>'valid']);
   }
   return $sale;
  });
 }

 public function cancel(TicketSale $sale): void {
  if($sale->status==='cancelled') throw new Exception('Sudah dibatalkan.');
  DB::transaction(function() use($sale){
   $sale->update(['status'=>'cancelled','cancelled_at'=>now()]);
   // Hapus details agar kursi bisa dijual lagi (unique constraint), tapi snapshot tetap ada di header
   $sale->details()->delete();
  });
 }
}