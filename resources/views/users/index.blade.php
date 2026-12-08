@extends('layouts.app')
@section('title', 'User Management')
@section('breadcrumb', 'System / Users')

@section('content')
<div class="lux-card overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-borderdark flex flex-wrap gap-4 justify-between items-center bg-secondary/40">
        <form class="flex flex-wrap items-center gap-2.5">
            <input name="search" value="{{ request('search') }}" placeholder="Cari nama atau email..." class="lux-input !w-64">
            <button class="btn-dark !py-2.5">Cari</button>
            @if(request('search'))
                <a href="{{ route('users.index') }}" class="btn-dark !py-2.5 text-xs">Reset</a>
            @endif
        </form>
        <a href="{{ route('users.create') }}" class="btn-gold">+ Tambah User</a>
    </div>

    <div class="overflow-x-auto">
        <table class="lux-table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Pegawai Terhubung</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                <tr>
                    <td class="font-semibold text-primarytext">{{ $u->name }}</td>
                    <td class="text-secondarytext">{{ $u->email }}</td>
                    <td>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-gold/15 text-gold-light border border-gold/30">
                            {{ $u->roles->pluck('display_name')->join(', ') ?: '-' }}
                        </span>
                    </td>
                    <td class="text-secondarytext">{{ $u->employee->full_name ?? '-' }}</td>
                    <td>
                        @if($u->is_active)
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-successx/15 text-successx">Active</span>
                        @else
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-dangerx/15 text-dangerx">Inactive</span>
                        @endif
                    </td>
                    <td class="text-right whitespace-nowrap space-x-1.5">
                        <a href="{{ route('users.edit', $u) }}" class="btn-dark !px-3 !py-1.5 !text-xs">Edit</a>
                        <form action="{{ route('users.destroy', $u) }}" method="POST" class="inline"
                              data-confirm="Hapus akun user {{ $u->name }}?" data-confirm-title="Hapus User" data-confirm-btn="Ya, Hapus">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs px-3 py-1.5 rounded-lg bg-dangerx/15 text-dangerx border border-dangerx/30 hover:bg-dangerx hover:text-white transition">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-12">Belum ada user.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-6 py-4 border-t border-borderdark bg-secondary/30">
        {{ $users->links() }}
    </div>
</div>
@endsection
