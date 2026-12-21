@extends('layouts.app')

@section('content')
<!-- SECTION 5: SUPPLIER -->
<div id="section-supplier" class="space-y-6" data-permission="suppliers.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Manajemen Supplier / Vendor</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Daftar pabrik kemasan, distributor galon kosong, atau vendor operasional.</p>
        </div>
        <button onclick="openAddSupplierModal()" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-4 py-2 rounded-xl text-sm flex items-center gap-2" data-permission="suppliers.create">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Supplier
        </button>
    </div>
    <div class="bg-white border border-cream-dark rounded-2xl p-6 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-3 px-4">Nama Supplier</th>
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">No. Telp</th>
                        <th class="py-3 px-4">Alamat</th>
                        <th class="py-3 px-4">Email</th>
                        <th class="py-3 px-4">Catatan</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="supplier-table-body">
                    <!-- filled from /api/suppliers by app.js -->
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function renderSuppliers() {
        let table = document.getElementById('supplier-table-body');
        if (!table) return;
        table.innerHTML = '';
        suppliers.forEach((s, idx) => {
            table.innerHTML += `
                <tr>
                    <td class="py-3 px-4 font-bold">${s.name}</td>
                    <td class="py-3 px-4 font-semibold text-zinc-600">${s.contact}</td>
                    <td class="py-3 px-4 font-mono">${s.phone}</td>
                    <td class="py-3 px-4 text-zinc-500">${s.address}</td>
                    <td class="py-3 px-4 font-semibold">Rp ${s.spend.toLocaleString('id-ID')}</td>
                    <td class="py-3 px-4 font-bold text-red-500">Rp ${s.debt.toLocaleString('id-ID')}</td>
                    <td class="py-3 px-4 text-right">
                        <button type="button" onclick="Dialog.show({ title: 'Riwayat Transaksi', html: '<p class=&quot;text-sm text-zinc-600&quot;>Menampilkan invoice pembelian dari supplier.</p>' })" class="text-primary-dark hover:underline font-bold text-xs">Transaksi</button>
                    </td>
                </tr>
            `;
        });
    }

    async function openAddSupplierModal() {
        const values = await Dialog.form({
            title: 'Tambah Supplier Baru',
            submitLabel: 'Simpan Supplier',
            fields: [
                { name: 'name', label: 'Nama Perusahaan Supplier', type: 'text', required: true, placeholder: 'Nama Perusahaan Supplier' },
                { name: 'contact', label: 'Nama Contact Person', type: 'text', placeholder: 'Nama Contact Person' },
                { name: 'phone', label: 'No. Telp / HP', type: 'tel', placeholder: '08xxxxxxxxxx' },
                { name: 'address', label: 'Alamat Pabrik / Gudang', type: 'textarea', placeholder: 'Alamat Pabrik / Gudang' },
            ],
        });
        if (values) {
            suppliers.unshift({
                name: values.name,
                contact: values.contact || '-',
                phone: values.phone || '-',
                address: values.address || '-',
                spend: 0,
                debt: 0
            });
            renderSuppliers();
            toast.success('Supplier baru berhasil dicatat.');
        }
    }

        if (res.isConfirmed) {
            Swal.fire('Berhasil', 'Supplier baru berhasil disimpan!', 'success');
            if (typeof loadDashboardData === 'function') {
                loadDashboardData();
            }
        }
    }
</script>
@endpush
