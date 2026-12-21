@extends('layouts.app')

@section('content')
<!-- SECTION 9.2: KEUANGAN - PEMBAYARAN TAGIHAN -->
<div id="section-keu-tagihan" class="space-y-6" data-permission="cash-transactions.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Pembayaran Tagihan (Piutang)</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Konfirmasi dan pelunasan piutang outlet/distributor air.</p>
        </div>
    </div>
    <div class="bg-white border border-cream-dark rounded-2xl p-8 shadow-sm text-center space-y-2">
        <i data-lucide="receipt" class="w-8 h-8 mx-auto text-zinc-400"></i>
        <p class="text-sm font-bold text-zinc-700">Data Tagihan Piutang belum tersedia</p>
        <p class="text-xs text-zinc-500">Endpoint API penjualan dan piutang pelanggan belum tersedia di backend.</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function renderKeuanganTagihan() {
        let table = document.getElementById('keu-tagihan-table-body');
        if (!table) return;
        table.innerHTML = '';
        customers.forEach((c, idx) => {
            if (c.debt > 0) {
                table.innerHTML += `
                    <tr>
                        <td class="py-3 px-4 font-mono font-bold">INV-2026-003${idx}</td>
                        <td class="py-3 px-4 font-semibold">${c.name}</td>
                        <td class="py-3 px-4 font-black text-red-500">Rp ${c.debt.toLocaleString('id-ID')}</td>
                        <td class="py-3 px-4 text-zinc-500">30 Juni 2026</td>
                        <td class="py-3 px-4"><span class="px-2 py-0.5 bg-red-100 text-red-700 rounded font-bold text-[10px]">Overdue</span></td>
                        <td class="py-3 px-4 text-right">
                            <button onclick="payPiutangSim(${idx})" class="bg-primary text-[10px] font-bold px-3 py-1 rounded">Pelunasan</button>
                        </td>
                    </tr>
                `;
            }
        });
    }

    async function payPiutangSim(customerIdx) {
        let c = customers[customerIdx];
        const confirmed = await Dialog.confirm({
            title: 'Konfirmasi Pembayaran Piutang',
            text: `Apakah customer ${c.name} melunasi tagihan sebesar Rp ${c.debt.toLocaleString('id-ID')}?`,
            confirmLabel: 'Ya, Lunas',
            cancelLabel: 'Batal',
        });
        if (confirmed) {
            c.debt = 0;
            renderKeuanganTagihan();
            toast.success('Piutang customer berhasil dinolkan dan tercatat di kas masuk.', 'Lunas');
        }
    }

    function pageInit() {
        renderKeuanganTagihan();
    }
</script>
@endpush
