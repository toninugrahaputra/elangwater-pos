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
    function renderCustomers() {
        let table = document.getElementById('customer-table-body');
        if (!table) return;
        table.innerHTML = '';
        customers.forEach((c, idx) => {
            table.innerHTML += `
                <tr>
                    <td class="py-3 px-4 font-bold">${c.name}</td>
                    <td class="py-3 px-4"><span class="px-2 py-0.5 bg-blue-50 text-blue-700 rounded font-semibold text-[10px]">${c.type}</span></td>
                    <td class="py-3 px-4 font-mono">${c.phone}</td>
                    <td class="py-3 px-4 text-zinc-500">${c.address}</td>
                    <td class="py-3 px-4 font-semibold">Rp ${c.spend.toLocaleString('id-ID')}</td>
                    <td class="py-3 px-4 font-bold ${c.debt > 0 ? 'text-red-500' : 'text-green-600'}">Rp ${c.debt.toLocaleString('id-ID')}</td>
                    <td class="py-3 px-4 text-right">
                        <button type="button" onclick="Dialog.show({ title: 'Riwayat Belanja', html: '<p class=&quot;text-sm text-zinc-600&quot;>Riwayat pembelian customer ini akan ditarik dari database di backend.</p>' })" class="text-primary-dark hover:underline font-bold text-xs">Riwayat</button>
                    </td>
                </tr>
            `;
        });
    }

    async function openAddCustomerModal() {
        const values = await Dialog.form({
            title: 'Tambah Pelanggan Baru',
            submitLabel: 'Simpan Pelanggan',
            fields: [
                { name: 'name', label: 'Nama Pelanggan / Toko', type: 'text', required: true, placeholder: 'Nama Pelanggan / Toko' },
                { name: 'type', label: 'Tipe Pelanggan', type: 'select', required: true, options: ['Retail', 'Agen', 'Distributor', 'Toko', 'Kantor'] },
                { name: 'phone', label: 'No. Telepon', type: 'tel', placeholder: '08xxxxxxxxxx' },
                { name: 'address', label: 'Alamat / Wilayah', type: 'textarea', placeholder: 'Alamat / Wilayah' },
            ],
        });
        if (values) {
            customers.unshift({
                name: values.name,
                type: values.type,
                phone: values.phone || '-',
                address: values.address || '-',
                spend: 0,
                debt: 0
            });
            renderCustomers();
            toast.success('Pelanggan baru terdaftar.');
        }
    }

        if (res.isConfirmed) {
            Swal.fire('Berhasil', 'Pelanggan baru berhasil disimpan!', 'success');
            if (typeof loadDashboardData === 'function') {
                loadDashboardData();
            }
        }
    }
</script>
@endpush
