@extends('layouts.app')
@section('title','Detail Maintenance '.$report->report_code)
@section('breadcrumb','Maintenance / Detail')
@section('content')
<div class="space-y-6">
    <div class="lux-card p-6">
        <div class="flex flex-wrap justify-between gap-4 items-start">
            <div>
                <p class="font-mono text-gold text-sm">{{ $report->report_code }}</p>
                <h3 class="text-xl font-semibold mt-1">{{ $report->asset->asset_name ?? 'Aset terhapus' }}</h3>
                <p class="text-sm text-secondarytext mt-1">Kategori: {{ $report->asset->category->name ?? '-' }} &bull; Lokasi: {{ $report->asset->location ?? '-' }}</p>
                <p class="text-sm text-secondarytext">Dilaporkan oleh {{ $report->reporter->name ?? '-' }} pada {{ $report->report_date->format('d M Y') }}</p>
            </div>
            <div class="text-right space-y-2">
                <div><span class="text-xs px-2 py-1 rounded {{ $report->priority=='critical'?'bg-dangerx/15 text-dangerx':($report->priority=='high'?'bg-warningx/15 text-warningx':($report->priority=='medium'?'bg-infox/15 text-infox':'bg-muted/15 text-muted')) }}">{{ ucfirst($report->priority) }}</span>
                <span class="text-xs px-2 py-1 rounded {{ $report->status=='completed'?'bg-successx/15 text-successx':($report->status=='pending'?'bg-warningx/15 text-warningx':($report->status=='cancelled'?'bg-dangerx/15 text-dangerx':'bg-infox/15 text-infox')) }}">{{ ucfirst($report->status) }}</span></div>
                <a href="{{ route('maintenance.index') }}" class="btn-dark !px-3 !py-1 !text-xs inline-block">Kembali</a>
            </div>
        </div>
        <div class="mt-4 p-4 rounded-lg bg-elevated border border-borderdark">
            <p class="text-xs uppercase tracking-widest text-muted mb-1">Masalah</p>
            <p class="text-sm text-primarytext whitespace-pre-line">{{ $report->problem_description }}</p>
        </div>
    </div>

    <div class="lux-card">
        <div class="p-5 flex justify-between items-center border-b border-borderdark">
            <h4 class="font-semibold">Tugas Perawatan</h4>
            @if(!in_array($report->status, ['completed','cancelled']))
            <form action="{{ route('maintenance.assign', $report) }}" method="POST" class="flex flex-wrap gap-2 items-end">
                @csrf
                <div><label class="text-xs text-muted">Teknisi</label>
                    <select name="assigned_employee_id" class="lux-input !w-52" required>
                        <option value="">-- Pilih --</option>
                        @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->full_name }}</option>@endforeach
                    </select>
                </div>
                <div><label class="text-xs text-muted">Tenggat</label><input type="date" name="due_date" class="lux-input !w-40"></div>
                <div><label class="text-xs text-muted">Catatan</label><input type="text" name="notes" class="lux-input !w-52" placeholder="Instruksi singkat"></div>
                <button class="btn-gold !py-2">Tugaskan</button>
            </form>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full lux-table">
                <thead><tr><th>Kode</th><th>Teknisi</th><th>Tenggat</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse($report->tasks as $task)
                    <tr>
                        <td class="font-mono text-xs text-gold">{{ $task->task_code }}</td>
                        <td>{{ $task->employee->full_name ?? '-' }}<br><span class="text-xs text-muted">oleh {{ $task->assigner->name ?? '-' }} {{ $task->assigned_date->format('d M Y') }}</span></td>
                        <td class="text-secondarytext">{{ $task->due_date?->format('d M Y') ?? '-' }}</td>
                        <td><span class="text-xs px-2 py-1 rounded {{ $task->task_status=='completed'?'bg-successx/15 text-successx':($task->task_status=='pending'?'bg-warningx/15 text-warningx':($task->task_status=='cancelled'?'bg-dangerx/15 text-dangerx':'bg-infox/15 text-infox')) }}">{{ str_replace('_',' ',ucfirst($task->task_status)) }}</span>
                            @if($task->notes)<br><span class="text-xs text-muted">{{ \Illuminate\Support\Str::limit($task->notes, 60) }}</span>@endif</td>
                        <td>
                            @if(in_array($task->task_status, ['pending','in_progress']))
                            <div x-data="{ mode: null }" class="space-y-2">
                                <div class="flex gap-1 items-center flex-wrap">
                                    @if($task->task_status==='pending')
                                        <button type="button" class="btn-dark !px-2 !py-1 !text-xs" @click="mode='start'">Mulai</button>
                                    @endif
                                    <button type="button" class="btn-dark !px-2 !py-1 !text-xs" @click="mode='done'">Selesai</button>
                                    <form action="{{ route('maintenance.task-status', $task) }}" method="POST" class="inline ml-1" data-confirm="Batalkan tugas teknisi ini?" data-confirm-title="Batalkan Tugas" data-confirm-btn="Ya, Batalkan">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="task_status" value="cancelled">
                                        <button type="submit" class="!text-xs text-dangerx">Batalkan</button>
                                    </form>
                                </div>

                                <form x-show="mode==='start'" x-cloak action="{{ route('maintenance.task-status', $task) }}" method="POST" class="flex gap-2 items-center flex-wrap">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="task_status" value="in_progress">
                                    <input type="text" name="notes" class="lux-input !w-52 !py-1 !text-xs" placeholder="Catatan mulai (opsional)">
                                    <button class="btn-gold !py-1 !px-3 !text-xs">Konfirmasi Mulai</button>
                                </form>

                                <form x-show="mode==='done'" x-cloak action="{{ route('maintenance.task-status', $task) }}" method="POST" class="space-y-2">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="task_status" value="completed">
                                    <div class="flex gap-2 items-end flex-wrap">
                                        <div><label class="text-[10px] text-muted uppercase">Kondisi Aset *</label>
                                            <select name="result_condition" class="lux-input !w-36 !py-1 !text-xs" required>
                                                @foreach(['good','fair','poor','damaged'] as $c)<option value="{{ $c }}" {{ $c==='good'?'selected':'' }}>{{ ucfirst($c) }}</option>@endforeach
                                            </select></div>
                                        <div><label class="text-[10px] text-muted uppercase">Status Aset *</label>
                                            <select name="result_status" class="lux-input !w-44 !py-1 !text-xs" required>
                                                @foreach(['available','in_use','under_maintenance','broken'] as $s)<option value="{{ $s }}" {{ $s==='available'?'selected':'' }}>{{ ucwords(str_replace('_',' ',$s)) }}</option>@endforeach
                                            </select></div>
                                        <div><label class="text-[10px] text-muted uppercase">Catatan Pekerjaan</label>
                                            <input type="text" name="notes" class="lux-input !w-64 !py-1 !text-xs" placeholder="Apa yang dikerjakan..."></div>
                                        <button class="btn-gold !py-1 !px-3 !text-xs">Konfirmasi Selesai</button>
                                        <button type="button" class="!text-xs text-muted" @click="mode=null">Batal</button>
                                    </div>
                                </form>
                            </div>
                            @else - @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-8 text-muted">Belum ada tugas. Tugaskan teknisi untuk memulai.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="lux-card">
        <div class="p-5 border-b border-borderdark"><h4 class="font-semibold">Riwayat Perawatan (Aset ini)</h4></div>
        <div class="overflow-x-auto">
            <table class="w-full lux-table">
                <thead><tr><th>Tanggal</th><th>Petugas</th><th>Aksi</th><th>Kondisi</th><th>Status Aset</th></tr></thead>
                <tbody>
                @forelse($report->histories as $h)
                    <tr>
                        <td class="text-secondarytext">{{ $h->action_date->format('d M Y') }}</td>
                        <td>{{ $h->technician->name ?? $h->actor->name ?? '-' }}</td>
                        <td class="text-secondarytext max-w-[320px]">{{ $h->action_description }}</td>
                        <td class="capitalize">{{ $h->result_condition ?? '-' }}</td>
                        <td class="capitalize">{{ $h->result_status ? str_replace('_',' ',$h->result_status) : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-8 text-muted">Belum ada riwayat perawatan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
