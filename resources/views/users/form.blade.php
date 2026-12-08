@extends('layouts.app')
@section('title', $user->exists ? 'Edit User' : 'Tambah User')
@section('breadcrumb', 'Users / ' . ($user->exists ? 'Edit' : 'Tambah'))

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="lux-card overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-borderdark bg-secondary/60 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-primarytext">{{ $user->exists ? 'Edit Akun User' : 'Tambah Akun User Baru' }}</h3>
                <p class="text-xs text-muted mt-0.5">Atur kredensial login, hak akses role, dan relasi pegawai</p>
            </div>
            <a href="{{ route('users.index') }}" class="btn-dark !py-2 !px-3.5 text-xs">← Kembali</a>
        </div>

        <form action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" method="POST" class="p-6 sm:p-8 space-y-6">
            @csrf
            @if($user->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="lux-label">Nama Lengkap <span class="text-dangerx">*</span></label>
                    <input name="name" value="{{ old('name', $user->name) }}" class="lux-input" required>
                    @error('name')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">Email <span class="text-dangerx">*</span></label>
                    <input name="email" type="email" value="{{ old('email', $user->email) }}" class="lux-input" required>
                    @error('email')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">Password {{ $user->exists ? '(kosongkan jika tidak ganti)' : '*' }}</label>
                    <input name="password" type="password" class="lux-input" {{ $user->exists ? '' : 'required' }}>
                    @error('password')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">Konfirmasi Password</label>
                    <input name="password_confirmation" type="password" class="lux-input">
                </div>

                <div class="md:col-span-2">
                    <label class="lux-label">Role Akses</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        @foreach($roles as $ro)
                        <label class="flex items-center gap-2.5 text-sm bg-elevated px-3.5 py-2.5 rounded-lg border border-borderdark hover:border-gold/40 cursor-pointer transition">
                            <input type="checkbox" name="role_ids[]" value="{{ $ro->id }}"
                                   {{ in_array($ro->id, old('role_ids', $user->roles->pluck('id')->toArray() ?? [])) ? 'checked' : '' }}
                                   class="accent-[#D4AF65] w-4 h-4">
                            <span>{{ $ro->display_name }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="lux-label">Hubungkan ke Pegawai <span class="text-muted font-normal lowercase">(opsional)</span></label>
                    <select name="employee_id" class="lux-input">
                        <option value="">-- Tanpa Pegawai --</option>
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}" {{ old('employee_id', $user->employee_id) == $e->id ? 'selected' : '' }}>
                                {{ $e->employee_id_code }} — {{ $e->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end">
                    <label class="flex items-center gap-3 text-sm bg-elevated px-4 py-2.5 rounded-lg border border-borderdark w-full cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $user->is_active ?? true) ? 'checked' : '' }} class="accent-[#D4AF65] w-4 h-4">
                        <span class="font-medium">Status Akun Aktif</span>
                    </label>
                </div>
            </div>

            <div class="pt-5 border-t border-borderdark flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('users.index') }}" class="btn-dark">Batal</a>
                <button type="submit" class="btn-gold">Simpan User</button>
            </div>
        </form>
    </div>
</div>
@endsection
