@extends('layouts.app')

@section('content')
<!-- SECTION 4: PELANGGAN -->
<div id="section-pelanggan" class="space-y-6" data-permission="customers.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Manajemen Pelanggan</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Kelola data pelanggan Retail, Agen, Distributor, Toko, dan Kantor.</p>
        </div>
        <button type="button" onclick="openAddCustomerModal()" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-5 py-3 rounded-2xl flex items-center gap-3" data-permission="customers.create">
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
        const saved = await Dialog.form({
            title: 'Tambah Pelanggan Baru',
            submitLabel: 'Simpan Pelanggan',
            fields: [
                { name: 'name', label: 'Nama Pelanggan / Toko', type: 'text', required: true, maxlength: 255, placeholder: 'Nama Pelanggan / Toko' },
                { name: 'email', label: 'Email', type: 'email', required: true, maxlength: 255, placeholder: 'pelanggan@contoh.com' },
                { name: 'phone', label: 'No. Telepon', type: 'tel', maxlength: 20, placeholder: '08xxxxxxxxxx' },
                { name: 'address', label: 'Alamat / Wilayah', type: 'textarea', placeholder: 'Alamat / Wilayah' },
            ],
            onSubmit: async (payload) => {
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
                    const err = new Error(body.message || 'Gagal menyimpan pelanggan.');
                    err.status = response.status;
                    err.errors = body.errors || null;
                    throw err;
                }
                return body;
            },
        });
        if (saved) {
            toast.success('Pelanggan baru berhasil disimpan.');
            if (typeof loadDashboardData === 'function') {
                loadDashboardData();
            }
        }
    }
</script>
@endpush
