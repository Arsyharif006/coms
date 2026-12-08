@extends('layouts.app')@section('title',$employee->full_name)
@section('content')<div class="lux-card p-8 max-w-3xl">
    <div class="flex items-center gap-5">
        <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-gold-light to-gold-dark flex items-center justify-center text-3xl font-bold text-black">{{substr($employee->full_name,0,1)}}</div>
        <div>
            <p class="text-gold font-mono text-sm">{{$employee->employee_id_code}}</p>
            <h2 class="text-2xl font-bold">{{$employee->full_name}}</h2>
            <p class="text-muted text-sm">{{$employee->position->name??'-'}} • {{$employee->department->name??'-'}}</p>
        </div>
    </div>
    <div class="grid grid-cols-2 gap-4 mt-8 text-sm">
        <div class="bg-elevated p-4 rounded-lg">
            <p class="text-muted text-xs">Kontak</p>
            <p class="font-semibold">{{$employee->contact_number??'-'}}</p>
        </div>
        <div class="bg-elevated p-4 rounded-lg">
            <p class="text-muted text-xs">Join Date</p>
            <p class="font-semibold">{{$employee->join_date->format('d M Y')}}</p>
        </div>
        <div class="bg-elevated p-4 rounded-lg">
            <p class="text-muted text-xs">Status</p>
            <p class="font-semibold">{{ucfirst($employee->employment_status)}}</p>
        </div>
        <div class="bg-elevated p-4 rounded-lg">
            <p class="text-muted text-xs">Akun User</p>
            <p class="font-semibold">{{$employee->user->email??'Tidak ada akun'}}</p>
        </div>
    </div>
    <div class="flex gap-3 mt-8"><a href="{{route('employees.index')}}" class="btn-dark">Kembali</a>@if(auth()->user()->isAdmin())<a href="{{route('employees.edit',$employee)}}" class="btn-gold">Edit</a>@endif</div>
</div>@endsection