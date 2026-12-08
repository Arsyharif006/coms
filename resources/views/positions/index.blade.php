@extends('layouts.app')
@section('title', 'Daftar Jabatan')
@section('breadcrumb', 'Management / Jabatan')

@section('content')
<div class="lux-card overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-borderdark flex flex-wrap gap-4 justify-between items-center bg-secondary/40">
        <form class="flex flex-wrap items-center gap-2.5">
            <input name="search" value="{{ request('search') }}" class="lux-input !w-60" placeholder="Cari nama jabatan...">
            <button class="btn-dark !py-2.5">Cari</button>
            @if(request('search'))
                <a href="{{ route('positions.index') }}" class="btn-dark !py-2.5 text-xs">Reset</a>
            @endif
        </form>

        @if(auth()->user()->isAdmin())
            <a href="{{ route('positions.create') }}" class="btn-gold">+ Tambah Jabatan</a>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="lux-table">
            <thead>
                <tr>
                    <th>Jabatan</th>
                    <th>Departemen</th>
                    <th>Jumlah Pegawai</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($poss as $p)
                <tr>
                    <td class="font-semibold text-primarytext">{{ $p->name }}</td>
                    <td class="text-secondarytext">{{ $p->department->name ?? '-' }}</td>
                    <td>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-gold/10 border border-gold/25 text-gold">
                            {{ $p->employees_count }} pegawai
                        </span>
                    </td>
                    <td class="text-right whitespace-nowrap space-x-1.5">
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('positions.edit', $p) }}" class="btn-dark !px-3 !py-1.5 !text-xs">Edit</a>
                            <form action="{{ route('positions.destroy', $p) }}" method="POST" class="inline"
                                  data-confirm="Hapus jabatan {{ $p->name }}?" data-confirm-title="Hapus Jabatan" data-confirm-btn="Ya, Hapus">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs px-3 py-1.5 rounded-lg bg-dangerx/15 text-dangerx border border-dangerx/30 hover:bg-dangerx hover:text-white transition">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center py-12 text-muted">Belum ada data jabatan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-6 py-4 border-t border-borderdark bg-secondary/30">
        {{ $poss->links() }}
    </div>
</div>
@endsection
