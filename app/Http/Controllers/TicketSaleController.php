<?php namespace App\Http\Controllers; use App\Models\{TicketSale,Movie,User}; use App\Services\TicketingService; use Illuminate\Http\Request;
class TicketSaleController extends Controller {
 public function index(Request $r){
  $sales=TicketSale::with(['showtime.movie','showtime.studio','user'])
   ->when($r->search,fn($q)=>$q->where('transaction_code','like',"%{$r->search}%"))
   ->when($r->date_from,fn($q)=>$q->whereDate('created_at','>=',$r->date_from))
   ->when($r->date_to,fn($q)=>$q->whereDate('created_at','<=',$r->date_to))
   ->when($r->movie_id,fn($q)=>$q->whereHas('showtime',fn($x)=>$x->where('movie_id',$r->movie_id)))
   ->when($r->status,fn($q)=>$q->where('status',$r->status))
   ->latest()->paginate(12)->withQueryString();
  $todayRev=TicketSale::whereDate('created_at',today())->where('status','paid')->sum('total_amount');
  $todayTrx=TicketSale::whereDate('created_at',today())->where('status','paid')->count();
  return view('transactions.index',compact('sales','todayRev','todayTrx')+['movies'=>Movie::all()]);
 }
 public function show(TicketSale $transaction){ $transaction->load(['showtime.movie','showtime.studio','details.seat','user']); return view('transactions.show',compact('transaction')); }
 public function print(TicketSale $transaction){ $transaction->load(['showtime.movie','showtime.studio','details.seat','user']); return view('transactions.print',compact('transaction')); }
 public function cancel(TicketSale $transaction, TicketingService $svc){
  try{ $svc->cancel($transaction); return redirect()->route('transactions.show',$transaction)->with('success','Transaksi dibatalkan, kursi dikembalikan.'); }
  catch(\Exception $e){ return back()->with('error',$e->getMessage()); }
 }
}