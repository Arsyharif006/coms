@extends('layouts.app')
@section('title', $emp->exists ? 'Edit Pegawai' : 'Tambah Pegawai')
@section('breadcrumb', 'Pegawai / ' . ($emp->exists ? 'Edit' : 'Tambah'))

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="lux-card overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-borderdark bg-secondary/60 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-primarytext">{{ $emp->exists ? 'Edit Data Pegawai' : 'Tambah Pegawai Baru' }}</h3>
                <p class="text-xs text-muted mt-0.5">Lengkapi identitas, penempatan departemen, dan akun pengguna</p>
            </div>
            <a href="{{ route('employees.index') }}" class="btn-dark !py-2 !px-3.5 text-xs">← Kembali</a>
        </div>

        <form action="{{ $emp->exists ? route('employees.update', $emp) : route('employees.store') }}" method="POST" class="p-6 sm:p-8 space-y-6">
            @csrf
            @if($emp->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="lux-label">Nama Lengkap <span class="text-dangerx">*</span></label>
                    <input name="full_name" value="{{ old('full_name', $emp->full_name) }}" class="lux-input" placeholder="Nama lengkap pegawai..." required>
                    @error('full_name')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">No. Kontak</label>
                    <input name="contact_number" value="{{ old('contact_number', $emp->contact_number) }}" class="lux-input" placeholder="08xxxxxxxxxx">
                </div>

                <div>
                    <label class="lux-label">Departemen</label>
                    <select name="department_id" class="lux-input">
                        <option value="">-- Pilih Departemen --</option>
                        @foreach($deps as $d)
                            <option value="{{ $d->id }}" {{ old('department_id', $emp->department_id) == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="lux-label">Jabatan</label>
                    <select name="position_id" class="lux-input">
                        <option value="">-- Pilih Jabatan --</option>
                        @foreach($poss as $p)
                            <option value="{{ $p->id }}" {{ old('position_id', $emp->position_id) == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="lux-label">Tanggal Join <span class="text-dangerx">*</span></label>
                    <input name="join_date" type="date" value="{{ old('join_date', $emp->join_date?->format('Y-m-d')) }}" class="lux-input" required>
                </div>

                <div>
                    <label class="lux-label">Status Kepegawaian</label>
                    <select name="employment_status" class="lux-input">
                        <option value="active" {{ old('employment_status', $emp->employment_status) == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('employment_status', $emp->employment_status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="terminated" {{ old('employment_status', $emp->employment_status) == 'terminated' ? 'selected' : '' }}>Terminated</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="lux-label">Hubungkan Akun User <span class="text-muted font-normal lowercase">(opsional)</span></label>
                    <select name="user_id" class="lux-input">
                        <option value="">-- Tanpa Akun --</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ old('user_id', $emp->user->id ?? '') == $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="pt-5 border-t border-borderdark flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('employees.index') }}" class="btn-dark">Batal</a>
                <button type="submit" class="btn-gold">Simpan Pegawai</button>
            </div>
        </form>
    </div>
</div>
@endsection
