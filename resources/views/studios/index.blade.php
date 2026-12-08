@extends('layouts.app')@section('title','Studio Management')
@section('content')<div class="flex justify-between mb-6">
    <form class="flex gap-2"><input name="search" value="{{request('search')}}" class="lux-input !w-64" placeholder="Cari studio..."><button class="btn-dark">Cari</button></form>@if(auth()->user()->isAdmin())<a href="{{route('studios.create')}}" class="btn-gold">+ Tambah Studio</a>@endif
</div>
<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-6">@forelse($studios as $s)<div class="lux-card p-6">
        <div class="flex justify-between">
            <div>
                <h3 class="font-bold text-lg">{{$s->name}}</h3>
                <p class="text-xs text-gold tracking-widest uppercase">{{$s->studio_type}}</p>
            </div><span class="text-xs px-2 py-1 h-fit rounded {{$s->status=='active'?'bg-successx/15 text-successx':'bg-muted/15 text-muted'}}">{{$s->status}}</span>
        </div>
        <div class="flex gap-6 mt-4 text-sm">
            <div>
                <p class="text-muted text-xs">Kapasitas</p>
                <p class="font-bold text-xl">{{$s->capacity}}</p>
            </div>
            <div>
                <p class="text-muted text-xs">Kursi Fisik</p>
                <p class="font-bold text-xl">{{$s->seats_count}}</p>
            </div>
        </div><a href="{{route('studios.show',$s)}}" class="btn-dark block w-full text-center mt-8 !py-2">Lihat Layout Kursi</a>
    </div>@empty<div class="col-span-3 lux-card p-12 text-center text-muted">Belum ada studio</div>@endforelse</div>
<div class="mt-6">{{$studios->links()}}</div>@endsection