@extends('layouts.app')@section('title',$transaction->transaction_code)
@section('content')<div class="grid md:grid-cols-2 gap-6 max-w-5xl">
    <div class="lux-card p-8">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-xs text-muted">TRANSACTION</p>
                <h1 class="font-mono font-bold text-xl text-gold">{{$transaction->transaction_code}}</h1>
                <p class="text-xs text-muted mt-1">{{$transaction->created_at->format('d M Y H:i')}} • Kasir: {{$transaction->user->name??'-'}}</p>
            </div><span class="text-xs px-3 py-1 rounded-full {{ $transaction->status=='paid'?'bg-successx/15 text-successx border border-successx/30':'bg-dangerx/15 text-dangerx border border-dangerx/30' }}">{{strtoupper($transaction->status)}}</span>
        </div>
        <hr class="border-borderdark my-5">
        <div class="space-y-2 text-sm">
            <p><b>{{$transaction->showtime->movie->title}}</b></p>
            <p class="text-muted">{{$transaction->showtime->studio->name}} • {{$transaction->showtime->showtime_date->format('d M Y')}} • {{$transaction->showtime->time_range}}</p>
            <p class="text-muted">Customer: {{$transaction->customer_name??'Walk-in'}} • Bayar: {{$transaction->payment_method}}</p>
        </div>
        <hr class="border-borderdark my-5">
        <div class="flex justify-between"><span>Kursi ({{$transaction->total_seats}})</span><b>{{implode(', ',$transaction->seats_snapshot??[])}}</b></div>
        <div class="flex justify-between mt-2 text-lg"><span>Total Bayar</span><b class="text-gold">Rp {{number_format($transaction->total_amount,0,',','.')}}</b></div>
        <div class="flex gap-2 mt-6"><a href="{{route('transactions.index')}}" class="btn-dark">Kembali</a><a href="{{route('transactions.print',$transaction)}}" target="_blank" class="btn-gold">Cetak Struk</a>@if($transaction->status=='paid' && (auth()->user()->isAdmin()||auth()->user()->hasRole('supervisor')))<form action="{{route('transactions.cancel',$transaction)}}" method="POST" data-confirm="Batalkan transaksi ini & kembalikan kursi?" data-confirm-title="Batalkan Transaksi" data-confirm-btn="Ya, Batalkan">@csrf<button class="px-5 py-2.5 rounded-lg text-sm bg-dangerx/15 text-dangerx border border-dangerx/30">Batalkan</button></form>@endif</div>
    </div>
    <div class="lux-card p-6">
        <h3 class="font-semibold mb-4">Tiket ({{$transaction->details->count()}})</h3>
        <div class="space-y-2">@forelse($transaction->details as $d)<div class="flex justify-between items-center bg-elevated p-3 rounded-lg border border-borderdark">
                <div>
                    <p class="font-bold">{{$d->seat->seat_code}}</p>
                    <p class="font-mono text-xs text-gold">{{$d->ticket_code}}</p>
                </div><span class="text-xs">Rp {{number_format($d->price,0,',','.')}}</span>
            </div>@empty<p class="text-muted text-sm">Detail dihapus (transaksi cancelled). Snapshot: {{implode(', ',$transaction->seats_snapshot??[])}}</p>@endforelse</div>
    </div>
</div>@endsection