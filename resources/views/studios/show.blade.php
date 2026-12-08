@extends('layouts.app')@section('title',$studio->name)
@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lux-card p-6 h-fit">
        <h3 class="font-bold text-lg">{{$studio->name}}</h3>
        <p class="text-gold text-xs uppercase tracking-widest">{{$studio->studio_type}} • {{$studio->capacity}} seats</p>
        <p class="text-sm text-muted mt-3">{{$studio->description??'Tidak ada deskripsi'}}</p>
        @if(auth()->user()->isAdmin())
        <hr class="border-borderdark my-5">
        <p class="text-sm font-semibold mb-3">Regenerasi Layout</p>
        <form action="{{route('seats.generate',$studio)}}" method="POST" class="flex gap-2" data-confirm="Hapus layout kursi lama & buat layout baru?" data-confirm-title="Regenerasi Layout Kursi" data-confirm-btn="Ya, Buat Baru">@csrf<input name="rows" type="number" value="8" min="1" max="20" class="lux-input" title="Baris"><input name="seats_per_row" type="number" value="12" min="1" max="30" class="lux-input" title="Per baris"><button type="submit" class="btn-gold !px-4">OK</button></form>
        <div class="flex gap-2 mt-4"><a href="{{route('studios.edit',$studio)}}" class="btn-dark flex-1 text-center !py-2">Edit</a><a href="{{route('studios.index')}}" class="btn-dark flex-1 text-center !py-2">Kembali</a></div>@endif
    </div>
    <div class="lg:col-span-2 lux-card p-8">
        <div class="mx-auto w-3/4 h-2 bg-gradient-to-r from-transparent via-gold to-transparent rounded-full mb-2"></div>
        <p class="text-center text-xs text-muted tracking-[0.3em] mb-8">L A Y A R</p>
        <div class="space-y-2 flex flex-col items-center overflow-x-auto pb-2">@foreach($grouped as $row=>$seats)@php $halfIdx = (int) ceil($seats->count() / 2); @endphp<div class="flex items-center gap-1.5"><span class="w-6 text-xs font-bold text-gold">{{$row}}</span>@foreach($seats->values() as $sIdx=>$st)@if($sIdx === $halfIdx)<span class="w-4 sm:w-7 shrink-0" aria-hidden="true"></span>@endif@if(auth()->user()->isAdmin())<form action="{{route('seats.toggle',$st)}}" method="POST">@csrf @method('PATCH')<button title="{{$st->seat_code}} - klik untuk {{ $st->is_active?'nonaktifkan':'aktifkan' }}" class="w-8 h-8 rounded-md text-[11px] font-bold transition {{ $st->is_active?'bg-elevated border border-successx/40 text-successx hover:bg-successx hover:text-black':'bg-base border border-borderdark text-muted line-through hover:border-gold' }}">{{$st->seat_number}}</button></form>@else<span class="w-8 h-8 flex items-center justify-center rounded-md text-[11px] font-bold {{ $st->is_active?'bg-elevated border border-successx/40 text-successx':'bg-base border border-borderdark text-muted line-through' }}">{{$st->seat_number}}</span>@endif@endforeach<span class="w-6 text-right text-xs font-bold text-gold">{{$row}}</span></div>@endforeach</div>
        <div class="flex justify-center gap-6 mt-8 text-xs text-muted"><span class="flex items-center gap-2"><span class="w-4 h-4 rounded bg-elevated border border-successx/40"></span> Aktif</span><span class="flex items-center gap-2"><span class="w-4 h-4 rounded bg-base border border-borderdark"></span> Nonaktif</span></div>
        <p class="text-center text-xs text-muted mt-4">Klik kursi untuk aktif/nonaktif (admin). Hijau = bisa dijual.</p>
    </div>
</div>@endsection