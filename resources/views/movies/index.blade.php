@extends('layouts.app')@section('title','Movie Management')
@section('content')
<div class="flex justify-between items-center mb-6">
    <form class="flex gap-2"><input name="search" value="{{request('search')}}" class="lux-input !w-64" placeholder="Cari film..."><select name="status" class="lux-input !w-40" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <option value="now_showing" {{request('status')=='now_showing'?'selected':''}}>Now Showing</option>
            <option value="coming_soon" {{request('status')=='coming_soon'?'selected':''}}>Coming Soon</option>
            <option value="ended" {{request('status')=='ended'?'selected':''}}>Ended</option>
        </select><button class="btn-dark">Filter</button></form>@if(auth()->user()->isAdmin())<a href="{{route('movies.create')}}" class="btn-gold">+ Tambah Film</a>@endif
</div>
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-6">@forelse($movies as $m)@php($bucket = in_array($m->id, $todayIds) ? 'now_showing' : (in_array($m->id, $futureIds) ? 'coming_soon' : 'ended'))<div class="lux-card overflow-hidden group">
        <div class="h-64 overflow-hidden relative"><img src="{{$m->poster_url}}" alt="{{ $m->title }}" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition duration-500"><span class="absolute top-3 left-3 text-[11px] px-2.5 py-1 rounded font-bold shadow {{ $bucket=='now_showing' ? 'bg-successx text-black' : ($bucket=='coming_soon' ? 'bg-gold text-black' : 'bg-dangerx/90 text-white') }}">{{ ['now_showing'=>'Now Showing','coming_soon'=>'Coming Soon','ended'=>'Ended'][$bucket] }}</span><span class="absolute top-3 right-3 text-[11px] px-2 py-1 rounded bg-black/75 text-white border border-white/15">{{$m->age_rating}}</span></div>
        <div class="p-4">
            <h3 class="font-semibold truncate">{{$m->title}}</h3>
            <p class="text-xs text-muted mt-1">{{$m->genre}} • {{$m->duration}} mnt</p>
            <div class="flex gap-2 mt-4"><a href="{{route('movies.show',$m)}}" class="btn-dark !px-3 !py-1.5 !text-xs flex-1 text-center">Detail</a>@if(auth()->user()->isAdmin())<a href="{{route('movies.edit',$m)}}" class="btn-dark !px-3 !py-1.5 !text-xs">Edit</a>@endif</div>
        </div>
    </div>@empty<div class="col-span-4 lux-card p-12 text-center text-muted">Belum ada film. <a href="{{route('movies.create')}}" class="text-gold">Tambah sekarang</a></div>@endforelse</div>
<div class="mt-6">{{$movies->links()}}</div>@endsection