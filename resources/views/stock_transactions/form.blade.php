@extends('layouts.app')
@section('title', 'Catat Transaksi Stok')
@section('breadcrumb', 'Stock Opname / Catat Stok')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="lux-card overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-borderdark bg-secondary/60 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-primarytext">Catat Mutasi Stok</h3>
                <p class="text-xs text-muted mt-0.5">Rekam barang masuk (Stock In) atau pemakaian barang (Stock Out)</p>
            </div>
            <a href="{{ route('stock-transactions.index') }}" class="btn-dark !py-2 !px-3.5 text-xs">← Kembali</a>
        </div>

        <form action="{{ route('stock-transactions.store') }}" method="POST" class="p-6 sm:p-8 space-y-6">
            @csrf

            <div>
                <label class="lux-label">Barang Inventori <span class="text-dangerx">*</span></label>
                <select name="inventory_item_id" id="itemSelect" class="lux-input" required>
                    @foreach($items as $it)
                        <option value="{{ $it->id }}" data-stock="{{ $it->current_stock }}" data-unit="{{ $it->unit }}" {{ $selItem == $it->id ? 'selected' : '' }}>
                            {{ $it->item_code }} — {{ $it->item_name }} (sisa: {{ $it->current_stock }} {{ $it->unit }})
                        </option>
                    @endforeach
                </select>
                <div id="stockInfo" class="text-xs mt-2.5 px-3.5 py-2.5 rounded-lg bg-elevated border border-borderdark"></div>
            </div>

            <div>
                <label class="lux-label">Tipe Transaksi <span class="text-dangerx">*</span></label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="cursor-pointer">
                        <input type="radio" name="transaction_type" value="stock_in" class="peer hidden" {{ $selType == 'stock_in' ? 'checked' : '' }}>
                        <div class="p-4 rounded-xl border text-center peer-checked:border-successx peer-checked:bg-successx/10 border-borderdark bg-elevated transition">
                            <p class="font-bold text-successx">STOCK IN</p>
                            <p class="text-xs text-muted mt-0.5">Stok Masuk</p>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="transaction_type" value="stock_out" class="peer hidden" {{ $selType == 'stock_out' ? 'checked' : '' }}>
                        <div class="p-4 rounded-xl border text-center peer-checked:border-warningx peer-checked:bg-warningx/10 border-borderdark bg-elevated transition">
                            <p class="font-bold text-warningx">STOCK OUT</p>
                            <p class="text-xs text-muted mt-0.5">Stok Keluar</p>
                        </div>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="lux-label">Quantity <span class="text-dangerx">*</span></label>
                    <input name="quantity" type="number" min="1" value="{{ old('quantity', 1) }}" class="lux-input" required>
                </div>
                <div>
                    <label class="lux-label">Tanggal Transaksi <span class="text-dangerx">*</span></label>
                    <input name="transaction_date" type="date" value="{{ old('transaction_date', date('Y-m-d')) }}" class="lux-input" required>
                </div>
                <div class="md:col-span-2">
                    <label class="lux-label">Catatan</label>
                    <input name="notes" value="{{ old('notes') }}" placeholder="Contoh: Pengadaan rutin, penggantian kabel Studio 1..." class="lux-input">
                </div>
            </div>

            <div class="pt-5 border-t border-borderdark flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('stock-transactions.index') }}" class="btn-dark">Batal</a>
                <button type="submit" class="btn-gold">Simpan Transaksi</button>
            </div>
        </form>
    </div>
</div>

<script>
    const s = document.getElementById('itemSelect'), i = document.getElementById('stockInfo');
    function u() {
        if (!s || !i) return;
        const o = s.options[s.selectedIndex];
        if (!o) {
            i.innerHTML = '<span class="text-muted">Belum ada barang. Tambahkan inventory item terlebih dahulu.</span>';
            return;
        }
        i.innerHTML = 'Stok saat ini: <b class="text-gold">' + o.dataset.stock + ' ' + o.dataset.unit + '</b>';
    }
    s?.addEventListener('change', u);
    u();
</script>
@endsection
