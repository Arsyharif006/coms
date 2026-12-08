<?php namespace App\Http\Controllers; use App\Models\{Showtime,Movie,Studio}; use Illuminate\Http\Request; use Carbon\Carbon;
class ShowtimeController extends Controller {
 public function index(Request $r){
  $shows=Showtime::with(['movie','studio'])->withCount('details')
   ->when($r->date,fn($q)=>$q->whereDate('showtime_date',$r->date))
   ->when($r->movie_id,fn($q)=>$q->where('movie_id',$r->movie_id))
   ->when($r->studio_id,fn($q)=>$q->where('studio_id',$r->studio_id))
   ->orderBy('showtime_date','desc')->orderBy('start_time')->paginate(12)->withQueryString();
  return view('showtimes.index',['shows'=>$shows,'movies'=>Movie::where('status','!=','ended')->get(),'studios'=>Studio::where('status','active')->get()]);
 }
 public function create(){return view('showtimes.form',['show'=>new Showtime(),'movies'=>Movie::where('status','!=','ended')->get(),'studios'=>Studio::where('status','active')->get()]);}
 public function store(Request $r){
  $d=$r->validate(['movie_id'=>'required|exists:movies,id','studio_id'=>'required|exists:studios,id','showtime_date'=>'required|date|after_or_equal:today','start_time'=>'required','end_time'=>'nullable','ticket_price'=>'required|numeric|min:0|max:1000000','status'=>'required|in:scheduled,completed,cancelled']);
  $movie=Movie::findOrFail($d['movie_id']);
  if(empty($d['end_time'])){ $d['end_time']=Carbon::parse($d['start_time'])->addMinutes($movie->duration+30)->format('H:i'); }
  if($this->isOverlap($d)) return back()->with('error','Jadwal bentrok dengan jadwal lain di studio & tanggal yang sama!')->withInput();
  Showtime::create($d); return redirect()->route('showtimes.index')->with('success','Jadwal tayang dibuat');
 }
 public function show(Showtime $showtime){$showtime->load(['movie','studio','sales.user','details.seat']);return view('showtimes.show',compact('showtime'));}
 public function edit(Showtime $showtime){return view('showtimes.form',['show'=>$showtime,'movies'=>Movie::all(),'studios'=>Studio::all()]);}
 public function update(Request $r, Showtime $showtime){
  $d=$r->validate(['movie_id'=>'required|exists:movies,id','studio_id'=>'required|exists:studios,id','showtime_date'=>'required|date','start_time'=>'required','end_time'=>'required','ticket_price'=>'required|numeric|min:0','status'=>'required|in:scheduled,completed,cancelled']);
  if($this->isOverlap($d,$showtime->id)) return back()->with('error','Jadwal bentrok!')->withInput();
  $showtime->update($d); return redirect()->route('showtimes.index')->with('success','Jadwal diupdate');
 }
 public function destroy(Showtime $showtime){
  if($showtime->sales()->exists()||$showtime->details()->exists()) return back()->with('error','Tidak bisa hapus: sudah ada transaksi penjualan!');
  $showtime->delete(); return back()->with('success','Jadwal dihapus');
 }
 private function isOverlap($d,$ignore=null): bool {
  return Showtime::where('studio_id',$d['studio_id'])->whereDate('showtime_date',$d['showtime_date'])
   ->where('start_time','<',$d['end_time'])->where('end_time','>',$d['start_time'])
   ->when($ignore,fn($q)=>$q->where('id','!=',$ignore))->exists();
 }
}