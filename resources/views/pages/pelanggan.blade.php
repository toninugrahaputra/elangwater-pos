@extends('layouts.app')

@section('content')
<!-- SECTION 4: PELANGGAN -->
<div id="section-pelanggan" class="space-y-6" data-permission="customers.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Manajemen Pelanggan</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Kelola data pelanggan Retail, Agen, Distributor, Toko, dan Kantor.</p>
        </div>
        <button onclick="openAddCustomerModal()" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-5 py-3 rounded-2xl flex items-center gap-3" data-permission="customers.create">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Pelanggan
        </button>
    </div>
    <div class="bg-white border border-cream-dark rounded-2xl p-6 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-3 px-4">Nama Pelanggan</th>
                        <th class="py-3 px-4">Kategori Pelanggan</th>
                        <th class="py-3 px-4">No. Telp</th>
                        <th class="py-3 px-4">Alamat / Wilayah</th>
                        <th class="py-3 px-4">Batas Kredit</th>
                        <th class="py-3 px-4">Tagihan Berjalan</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="customer-table-body">
                    <!-- filled from /api/customers by app.js -->
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function getXsrfToken() {
        const match = document.cookie.match(/(^| )XSRF-TOKEN=([^;]+)/);
        return match ? decodeURIComponent(match[2]) : '';
    }

    async function openAddCustomerModal() {
        const res = await Swal.fire({
            title: 'Tambah Pelanggan Baru',
            html: `
                <input id="c-name" class="swal2-input" placeholder="Nama Pelanggan / Toko">
                <select id="c-type" class="swal2-input">
                    <option>Retail</option>
                    <option>Agen</option>
                    <option>Distributor</option>
                    <option>Toko</option>
                    <option>Kantor</option>
                </select>
                <input id="c-phone" class="swal2-input" placeholder="No. Telp">
                <input id="c-address" class="swal2-input" placeholder="Alamat / Wilayah">
            `,
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            cancelButtonText: 'Batal',
            preConfirm: async () => {
                const payload = {
                    name: document.getElementById('c-name').value.trim(),
                    type: document.getElementById('c-type').value,
                    phone: document.getElementById('c-phone').value.trim() || null,
                    address: document.getElementById('c-address').value.trim() || null,
                };
                try {
                    const response = await fetch('/api/customers', {
                        method: 'POST',
                        credentials: 'include',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-XSRF-TOKEN': getXsrfToken(),
                        },
                        body: JSON.stringify(payload),
                    });
                    const body = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const firstError = body.errors ? Object.values(body.errors)[0]?.[0] : null;
                        Swal.showValidationMessage(firstError || body.message || 'Gagal menyimpan pelanggan.');
                        return false;
                    }
                    return body;
                } catch (e) {
                    Swal.showValidationMessage(e.message || 'Gagal terhubung ke server.');
                    return false;
                }
            }
        });

        if (res.isConfirmed) {
            Swal.fire('Berhasil', 'Pelanggan baru berhasil disimpan!', 'success');
            if (typeof loadDashboardData === 'function') {
                loadDashboardData();
            }
        }
    }
</script>
@endpush
