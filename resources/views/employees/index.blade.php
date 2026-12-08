@extends('layouts.app')
@section('title', 'Daftar Pegawai')
@section('breadcrumb', 'Management / Pegawai')

@section('content')
<div class="lux-card overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-borderdark flex flex-wrap gap-4 justify-between items-center bg-secondary/40">
        <form class="flex flex-wrap items-center gap-2.5">
            <input name="search" value="{{ request('search') }}" class="lux-input !w-56" placeholder="Cari nama atau ID pegawai...">
            <select name="department_id" class="lux-input !w-44">
                <option value="">Semua Departemen</option>
                @foreach($deps as $d)
                    <option value="{{ $d->id }}" {{ request('department_id') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                @endforeach
            </select>
            <button class="btn-dark !py-2.5">Filter</button>
            @if(request('search') || request('department_id'))
                <a href="{{ route('employees.index') }}" class="btn-dark !py-2.5 text-xs">Reset</a>
            @endif
        </form>

        @if(auth()->user()->isAdmin())
            <a href="{{ route('employees.create') }}" class="btn-gold">+ Tambah Pegawai</a>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="lux-table">
            <thead>
                <tr>
                    <th>ID Pegawai</th>
                    <th>Nama &amp; Kontak</th>
                    <th>Departemen / Jabatan</th>
                    <th>Tanggal Join</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($emps as $e)
                <tr>
                    <td class="text-gold font-mono text-xs font-semibold whitespace-nowrap">{{ $e->employee_id_code }}</td>
                    <td>
                        <p class="font-semibold text-primarytext">{{ $e->full_name }}</p>
                        @if($e->contact_number)
                            <p class="text-xs text-muted mt-0.5">{{ $e->contact_number }}</p>
                        @endif
                    </td>
                    <td class="text-secondarytext text-xs">
                        <span class="text-primarytext font-medium">{{ $e->department->name ?? '-' }}</span>
                        <span class="text-muted mx-1">/</span>
                        <span>{{ $e->position->name ?? '-' }}</span>
                    </td>
                    <td class="text-xs whitespace-nowrap">{{ $e->join_date->format('d M Y') }}</td>
                    <td>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-md {{ $e->employment_status == 'active' ? 'bg-successx/15 text-successx' : 'bg-muted/15 text-muted' }}">
                            {{ ucfirst($e->employment_status) }}
                        </span>
                    </td>
                    <td class="text-right">
                        <a href="{{ route('employees.show', $e) }}" class="btn-dark !px-3 !py-1.5 !text-xs">Detail</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-12 text-muted">Belum ada data pegawai.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-6 py-4 border-t border-borderdark bg-secondary/30">
        {{ $emps->links() }}
    </div>
</div>
@endsection
