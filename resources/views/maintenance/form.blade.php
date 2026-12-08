@extends('layouts.app')
@section('title', 'Laporkan Masalah')
@section('breadcrumb', 'Maintenance / Laporkan Masalah')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="lux-card overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-borderdark bg-secondary/60 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-primarytext">Laporan Kerusakan / Masalah Aset</h3>
                <p class="text-xs text-muted mt-0.5">Isi detail masalah yang terjadi pada aset bioskop untuk ditindaklanjuti teknisi</p>
            </div>
            <a href="{{ route('maintenance.index') }}" class="btn-dark !py-2 !px-3.5 text-xs">← Kembali</a>
        </div>

        <form action="{{ route('maintenance.store') }}" method="POST" class="p-6 sm:p-8 space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <label class="lux-label">Aset <span class="text-dangerx">*</span></label>
                    <select name="asset_id" class="lux-input" required>
                        <option value="">-- Pilih Aset --</option>
                        @foreach($assets as $a)
                            <option value="{{ $a->id }}" {{ old('asset_id') == $a->id ? 'selected' : '' }}>
                                {{ $a->asset_code }} — {{ $a->asset_name }} ({{ $a->location ?? 'tanpa lokasi' }})
                            </option>
                        @endforeach
                    </select>
                    @error('asset_id')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">Tanggal Laporan <span class="text-dangerx">*</span></label>
                    <input type="date" name="report_date" value="{{ old('report_date', date('Y-m-d')) }}" class="lux-input" required>
                    @error('report_date')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">Prioritas <span class="text-dangerx">*</span></label>
                    <select name="priority" class="lux-input" required>
                        @foreach(['low','medium','high','critical'] as $p)
                            <option value="{{ $p }}" {{ old('priority', $rp->priority ?? 'medium') === $p ? 'selected' : '' }}>{{ ucfirst($p) }}</option>
                        @endforeach
                    </select>
                    @error('priority')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="md:col-span-2">
                    <label class="lux-label">Deskripsi Masalah <span class="text-dangerx">*</span></label>
                    <textarea name="problem_description" rows="4" class="lux-input" placeholder="Jelaskan gejala, kapan mulai terjadi, dan dampaknya..." required>{{ old('problem_description') }}</textarea>
                    @error('problem_description')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="pt-5 border-t border-borderdark flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('maintenance.index') }}" class="btn-dark">Batal</a>
                <button type="submit" class="btn-gold">Kirim Laporan</button>
            </div>
        </form>
    </div>
</div>
@endsection
