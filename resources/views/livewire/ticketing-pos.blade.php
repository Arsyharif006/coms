<div class="grid lg:grid-cols-3 gap-6" x-data>
 <div class="lg:col-span-2 space-y-6">
  <div class="lux-card p-5 flex flex-wrap gap-4 items-end">
   <div><label class="lux-label">Tanggal Nonton</label><input type="date" wire:model.live="selectedDate" min="{{date('Y-m-d')}}" class="lux-input"></div>
   <div class="text-sm text-muted pb-2">Film Now Showing: <b class="text-gold">{{ $movies->count() }}</b></div>
  </div>
  <div class="lux-card p-5"><h3 class="font-semibold mb-3">1. Pilih Film</h3>
   <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
    @forelse($movies as $m)<button wire:click="$set('selectedMovieId',{{$m->id}})" class="text-left p-3 rounded-xl border transition {{ $selectedMovieId==$m->id?'border-gold bg-gold/10':'border-borderdark bg-elevated hover:border-gold/50' }}"><p class="font-semibold text-sm truncate">{{$m->title}}</p><p class="text-xs text-muted">{{$m->genre}} • {{$m->duration}}mnt • {{$m->age_rating}}</p></button>@empty<p class="text-muted text-sm">Tidak ada film tayang.</p>@endforelse
   </div>
   @if($selectedMovieId)<h3 class="font-semibold mt-5 mb-3">2. Pilih Jadwal - <span class="text-gold">{{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</span></h3>
   <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
    @forelse($showtimes as $s)<button wire:click="$set('selectedShowtimeId',{{$s->id}})" class="p-3 rounded-xl border text-center {{ $selectedShowtimeId==$s->id?'border-gold bg-gold text-black':'border-borderdark bg-elevated hover:border-gold' }}"><p class="font-bold">{{$s->time_range}}</p><p class="text-xs opacity-80">{{$s->studio->name}}</p><p class="text-xs font-bold mt-1">Rp {{number_format($s->ticket_price,0,',','.')}}</p></button>@empty<p class="text-muted text-sm col-span-4">Tidak ada jadwal tanggal ini.</p>@endforelse
   </div>@endif
  </div>
  @if($showtime)<div class="lux-card p-6">
   <h3 class="font-semibold mb-1">3. Pilih Kursi - {{$showtime->studio->name}}</h3>
   <p class="text-xs text-muted mb-4">Hijau tersedia • Gold dipilih • Merah terjual</p>
   <div class="mx-auto w-3/4 h-1.5 bg-gradient-to-r from-transparent via-gold to-transparent rounded-full mb-1"></div><p class="text-center text-[10px] tracking-[0.4em] text-muted mb-6">LAYAR</p>
   <div class="space-y-1.5 flex flex-col items-center overflow-x-auto pb-2">
    @foreach($seatGroups as $row=>$seats)
    @php $halfIdx = (int) ceil(count($seats) / 2); @endphp
    <div class="flex items-center gap-1"><span class="w-5 text-xs font-bold text-gold">{{$row}}</span>
     @foreach(array_values($seats) as $sIdx=>$st)
      @if($sIdx === $halfIdx)<span class="w-4 sm:w-7 shrink-0" aria-hidden="true"></span>@endif
      @php $isSold=in_array($st['id'],$soldSeatIds); $isSel=in_array($st['id'],$selectedSeats); $off=!$st['is_active']; @endphp
      <button wire:click="toggleSeat({{$st['id']}})" @if($isSold||$off) disabled @endif title="{{$st['seat_code']}}" class="w-7 h-7 sm:w-8 sm:h-8 rounded text-[10px] sm:text-[11px] font-bold transition {{ $isSold?'bg-dangerx/20 text-dangerx border border-dangerx/40 cursor-not-allowed':($off?'bg-base text-muted opacity-40 line-through':($isSel?'bg-gold text-black shadow-lg shadow-gold/30':'bg-elevated border border-successx/40 text-successx hover:bg-successx hover:text-black')) }}">{{$st['seat_number']}}</button>
     @endforeach<span class="w-5 text-right text-xs font-bold text-gold">{{$row}}</span></div>@endforeach
   </div>
   @error('checkout')<p class="text-dangerx text-sm mt-4 text-center">{{$message}}</p>@enderror
  </div>@endif
 </div>
 <div><div class="lux-card p-6 sticky top-24">
  <h3 class="font-bold text-lg">Ringkasan</h3>
  @if($showtime)<div class="mt-4 space-y-2 text-sm"><p><span class="text-muted">Film:</span> <b>{{$showtime->movie->title}}</b></p><p><span class="text-muted">Studio:</span> {{$showtime->studio->name}}</p><p><span class="text-muted">Jadwal:</span> {{$showtime->showtime_date->format('d M Y')}} • {{$showtime->time_range}}</p></div>
  <hr class="border-borderdark my-4">
  <p class="text-sm text-muted">Kursi dipilih ({{count($selectedSeats)}}):</p>
  <div class="flex flex-wrap gap-1.5 mt-2">@forelse($this->selectedCodes as $c)<span class="text-xs px-2 py-1 rounded bg-gold/15 text-gold border border-gold/40 font-bold">{{$c}}</span>@empty<span class="text-xs text-muted">Belum pilih kursi</span>@endforelse</div>
  <div class="mt-4"><label class="lux-label">Nama Customer (opsional)</label><input wire:model="customerName" class="lux-input" placeholder="Walk-in"></div>
  <div class="mt-3"><label class="lux-label">Pembayaran (simulasi)</label><div class="grid grid-cols-2 gap-2">@foreach(['Cash','Debit'] as $p)<button type="button" wire:click="$set('paymentMethod','{{$p}}')" class="py-2 rounded-lg text-sm border transition {{ $paymentMethod==$p?'bg-gold text-black font-bold border-gold':'bg-elevated border-borderdark hover:border-gold/50' }}">{{$p}}</button>@endforeach</div></div>
  <div class="flex justify-between items-center mt-5"><span class="text-muted text-sm">Total</span><span id="totalDisplay" class="text-2xl font-bold text-gold">Rp {{number_format($this->total,0,',','.')}}</span></div>
  <button type="button" onclick="confirmCheckout('{{ $paymentMethod }}', {{ count($selectedSeats) }})" wire:loading.attr="disabled" class="btn-gold w-full mt-4 !py-3 disabled:opacity-50"><span wire:loading.remove>Bayar & Cetak Tiket</span><span wire:loading>Memproses...</span></button>
  @else<div class="text-center text-muted text-sm py-10">Pilih tanggal → film → jadwal untuk mulai transaksi</div>@endif
 </div></div>
 <script>
 function showQris(){
  const total=(document.getElementById('totalDisplay')||{}).innerText||'Rp 0';
  const ref='SIM-'+Date.now().toString(36).toUpperCase();
  const data=encodeURIComponent('QRIS|COMS CINEMA|'+ref+'|'+total);
  const qr='https://api.qrserver.com/v1/create-qr-code/?size=180x180&data='+data;
  Swal.fire({
   title:'Pembayaran QRIS',
   html:'<div style="font-size:12px;color:#9a988f">Simulasi — tidak ada pembayaran nyata</div>'
    +'<div style="background:#fff;padding:12px;border-radius:12px;display:inline-block;margin-top:12px">'
    +'<img id="qrisImg" src="'+qr+'" width="180" height="180" alt="QRIS" style="display:block" onerror="this.style.display=\'none\';document.getElementById(\'qrisFb\').style.display=\'flex\'">'
    +'<div id="qrisFb" style="display:none;width:180px;height:180px;align-items:center;justify-content:center;color:#111;font-weight:bold;text-align:center;font-size:13px">QRIS<br>SIMULASI</div>'
    +'</div>'
    +'<div style="margin-top:12px;font-size:12px;color:#9a988f">Merchant</div><div style="font-weight:600">COMS Luxury Cinema</div>'
    +'<div style="margin-top:8px;font-size:12px;color:#9a988f">Total</div><div style="font-size:22px;font-weight:700;color:#D4AF65">'+total+'</div>'
    +'<div style="font-size:11px;color:#666;margin-top:6px">Ref: '+ref+'</div>',
   showCancelButton:true,confirmButtonText:'Sudah Bayar',cancelButtonText:'Batal',
   confirmButtonColor:'#D4AF65',cancelButtonColor:'#2B2927',background:'#17171B',color:'#fff',reverseButtons:true
  }).then(r=>{
   if(r.isConfirmed){ @this.call('checkout'); }
  });
 }
 function confirmCheckout(method, seatCount){
  if(seatCount <= 0){
   ComsToast.fire({icon:'warning',title:'Pilih minimal 1 kursi terlebih dahulu.'});
   return;
  }
  if(method === 'Debit'){
   showQris();
   return;
  }
  Swal.fire({title:'Selesaikan transaksi?',text:'Pastikan kursi & pembayaran Cash sudah benar.',icon:'question',showCancelButton:true,confirmButtonText:'Ya, Bayar',cancelButtonText:'Batal',confirmButtonColor:'#D4AF65',cancelButtonColor:'#2B2927',background:'#17171B',color:'#fff',reverseButtons:true}).then(r=>{ if(r.isConfirmed) @this.call('checkout'); });
 }
 </script>
</div>