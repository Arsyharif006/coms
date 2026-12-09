<?php namespace App\Livewire; use Livewire\Component;
use App\Models\{Movie,Showtime,Seat,TicketDetail}; use App\Services\TicketingService;

class TicketingPos extends Component {
 public $selectedDate, $selectedMovieId=null, $selectedShowtimeId=null;
 public $movies, $showtimes=[], $seatGroups=[], $soldSeatIds=[], $selectedSeats=[];
 public $paymentMethod='Cash', $customerName='', $showtime=null;

 public function mount(){ $this->selectedDate=date('Y-m-d'); $this->loadMovies(); }
 public function loadMovies(){
  $this->movies=Movie::whereHas('showtimes',function($q){ $q->notExpired()->whereDate('showtime_date',$this->selectedDate)->where('status','scheduled'); })->with(['showtimes'=>function($q){ $q->notExpired()->whereDate('showtime_date',$this->selectedDate)->where('status','scheduled'); }])->orderBy('title')->get();
 }
 public function updatedSelectedDate(){ $this->reset(['selectedMovieId','selectedShowtimeId','showtimes','seatGroups','soldSeatIds','selectedSeats','showtime']); $this->loadMovies(); }
 public function updatedSelectedMovieId(){
  $this->reset(['selectedShowtimeId','seatGroups','soldSeatIds','selectedSeats','showtime']);
  $this->showtimes=Showtime::with('studio')->where('movie_id',$this->selectedMovieId)->whereDate('showtime_date',$this->selectedDate)->where('status','scheduled')->notExpired()->orderBy('start_time')->get();
 }
 public function updatedSelectedShowtimeId(){ $this->loadSeats(); }
 public function loadSeats(){
  $this->showtime=Showtime::with(['movie','studio'])->find($this->selectedShowtimeId);
  if(!$this->showtime) return;
  if($this->showtime->isExpired()){ $this->reset(['selectedShowtimeId','seatGroups','soldSeatIds','selectedSeats','showtime']); $this->dispatch('toast-error',msg:'Jadwal tayang sudah lewat — tidak bisa memilih kursi.'); return; }
  $seats=Seat::where('studio_id',$this->showtime->studio_id)->orderBy('row')->orderBy('seat_number')->get();
  $this->seatGroups=$seats->groupBy('row')->toArray();
  $this->soldSeatIds=TicketDetail::where('showtime_id',$this->showtime->id)->pluck('seat_id')->toArray();
  $this->selectedSeats=[];
 }
 public function toggleSeat($id){
  if($this->showtime && $this->showtime->isExpired()){ $this->dispatch('toast-error',msg:'Jadwal tayang sudah lewat.'); return; }
  if(in_array($id,$this->soldSeatIds)) return;
  $seat=Seat::find($id); if(!$seat||!$seat->is_active) return;
  if(in_array($id,$this->selectedSeats)) $this->selectedSeats=array_values(array_diff($this->selectedSeats,[$id]));
  else { if(count($this->selectedSeats)>=10){ $this->dispatch('toast-error',msg:'Maks 10 kursi'); return; } $this->selectedSeats[]=$id; }
 }
 public function getSelectedCodesProperty(){ if(empty($this->selectedSeats)) return []; return Seat::whereIn('id',$this->selectedSeats)->orderBy('seat_code')->pluck('seat_code')->toArray(); }
 public function getTotalProperty(){ return $this->showtime? count($this->selectedSeats)*$this->showtime->ticket_price : 0; }
 public function checkout(TicketingService $svc){
  $this->validate(['selectedShowtimeId'=>'required','selectedSeats'=>'required|min:1','paymentMethod'=>'required|in:Cash,Debit']);
  try{
   $sale=$svc->sell($this->selectedShowtimeId,$this->selectedSeats,$this->paymentMethod,auth()->user(),$this->customerName?:null);
   session()->flash('success','Transaksi '.$sale->transaction_code.' berhasil!');
   return redirect()->route('transactions.show',$sale);
  }catch(\Exception $e){ $this->loadSeats(); $this->addError('checkout',$e->getMessage()); $this->dispatch('toast-error',msg:$e->getMessage()); }
 }
 public function render(){ return view('livewire.ticketing-pos'); }
}