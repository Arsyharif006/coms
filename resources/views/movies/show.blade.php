@extends('layouts.app')@section('title',$movie->title)
@section('content')<div class="grid md:grid-cols-3 gap-6">
    <div class="lux-card overflow-hidden"><img src="{{$movie->poster_url}}" class="w-full h-[500px] object-cover"></div>
    <div class="md:col-span-2 lux-card p-8"><span class="text-xs font-bold px-3 py-1 rounded-full {{ $movie->status=='now_showing' ? 'bg-successx/15 text-successx border border-successx/30' : ($movie->status=='coming_soon' ? 'bg-gold/15 text-gold border border-gold/30' : 'bg-dangerx/15 text-dangerx border border-dangerx/30') }}">{{$movie->status_label}}</span>
        <h1 class="text-3xl font-bold mt-4">{{$movie->title}}</h1>
        <p class="text-muted mt-2">{{$movie->genre}} • {{$movie->duration}} menit • {{$movie->age_rating}} • {{ $movie->director??'-' }}</p>
        <p class="text-sm text-secondarytext mt-6 leading-relaxed">{{$movie->synopsis??'Tidak ada sinopsis.'}}</p>
        <div class="flex gap-3 mt-8"><a href="{{route('movies.index')}}" class="btn-dark">Kembali</a>@if(auth()->user()->isAdmin())<a href="{{route('movies.edit',$movie)}}" class="btn-gold">Edit</a>
            <form action="{{route('movies.destroy',$movie)}}" method="POST" data-confirm="Hapus film {{ $movie->title }}?" data-confirm-title="Hapus Film" data-confirm-btn="Ya, Hapus">@csrf @method('DELETE')<button class="px-5 py-2.5 rounded-lg text-sm bg-dangerx/15 text-dangerx border border-dangerx/30">Hapus</button></form>@endif
        </div>
    </div>
</div>@endsection