@extends('layouts.app')
@section('title', 'Maintenance')
@section('breadcrumb', 'Management / Maintenance')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="lux-card p-5"><p class="text-xs uppercase tracking-widest text-muted">Menunggu</p><p class="text-3xl font-bold text-warningx mt-1">{{ $stats['pending'] }}</p></div>
        <div class="lux-card p-5"><p class="text-xs uppercase tracking-widest text-muted">Dikerjakan</p><p class="text-3xl font-bold text-infox mt-1">{{ $stats['in_progress'] }}</p></div>
        <div class="lux-card p-5"><p class="text-xs uppercase tracking-widest text-muted">Selesai</p><p class="text-3xl font-bold text-successx mt-1">{{ $stats['completed'] }}</p></div>
        <div class="lux-card p-5"><p class="text-xs uppercase tracking-widest text-muted">Prioritas Kritis</p><p class="text-3xl font-bold text-dangerx mt-1">{{ $stats['critical'] }}</p></div>
    </div>

    <div class="lux-card overflow-hidden">
        <div class="p-5 sm:p-6 border-b border-borderdark flex flex-wrap gap-4 justify-between items-center bg-secondary/40">
            <form class="flex flex-wrap items-center gap-2.5">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode / aset..." class="lux-input !w-52">
                <select name="status" class="lux-input !w-40">
                    <option value="">Semua Status</option>
                    @foreach(['pending','assigned','in_progress','completed','cancelled'] as $s)
                        <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                <select name="priority" class="lux-input !w-40">
                    <option value="">Semua Prioritas</option>
                    @foreach(['low','medium','high','critical'] as $p)
                        <option value="{{ $p }}" {{ request('priority') === $p ? 'selected' : '' }}>{{ ucfirst($p) }}</option>
                    @endforeach
                </select>
                <button class="btn-dark !py-2.5">Filter</button>
                @if(array_filter(request()->only(['search','status','priority'])))
                    <a href="{{ route('maintenance.index') }}" class="btn-dark !py-2.5 text-xs">Reset</a>
                @endif
            </form>
            <a href="{{ route('maintenance.create') }}" class="btn-gold">+ Laporkan Masalah</a>
        </div>

        <div class="overflow-x-auto">
            <table class="lux-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Aset</th>
                        <th>Prioritas</th>
                        <th>Tanggal</th>
                        <th>Petugas</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reports as $rp)
                    <tr>
                        <td class="font-mono text-gold text-xs font-semibold whitespace-nowrap">{{ $rp->report_code }}</td>
                        <td>
                            <p class="font-semibold text-primarytext">{{ $rp->asset->asset_name ?? '-' }}</p>
                            <p class="text-xs text-muted mt-0.5">{{ $rp->asset->category->name ?? '' }}</p>
                        </td>
                        <td>
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-md {{ $rp->priority == 'critical' ? 'bg-dangerx/15 text-dangerx' : ($rp->priority == 'high' ? 'bg-warningx/15 text-warningx' : ($rp->priority == 'medium' ? 'bg-infox/15 text-infox' : 'bg-muted/15 text-muted')) }}">
                                {{ ucfirst($rp->priority) }}
                            </span>
                        </td>
                        <td class="text-secondarytext text-xs whitespace-nowrap">{{ $rp->report_date->format('d M Y') }}</td>
                        <td class="text-secondarytext text-xs">{{ $rp->activeTask->employee->full_name ?? ($rp->tasks->first()?->employee->full_name ?? '-') }}</td>
                        <td>
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-md {{ $rp->status == 'completed' ? 'bg-successx/15 text-successx' : ($rp->status == 'pending' ? 'bg-warningx/15 text-warningx' : ($rp->status == 'cancelled' ? 'bg-dangerx/15 text-dangerx' : 'bg-infox/15 text-infox')) }}">
                                {{ ucfirst($rp->status) }}
                            </span>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('maintenance.show', $rp) }}" class="btn-dark !px-3 !py-1.5 !text-xs">Detail</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-12 text-muted">Belum ada laporan maintenance.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-borderdark bg-secondary/30">
            {{ $reports->links() }}
        </div>
    </div>
</div>
@endsection
