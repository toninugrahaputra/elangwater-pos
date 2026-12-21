@extends('layouts.app')

@section('content')
<!-- SECTION 5: SUPPLIER -->
<div id="section-supplier" class="space-y-6" data-permission="suppliers.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Manajemen Supplier / Vendor</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Daftar pabrik kemasan, distributor galon kosong, atau vendor operasional.</p>
        </div>
        <button type="button" onclick="openAddSupplierModal()" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-4 py-2 rounded-xl text-sm flex items-center gap-2" data-permission="suppliers.create">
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
    function getXsrfToken() {
        const match = document.cookie.match(/(^| )XSRF-TOKEN=([^;]+)/);
        return match ? decodeURIComponent(match[2]) : '';
    }

    async function openAddSupplierModal() {
        const saved = await Dialog.form({
            title: 'Tambah Supplier Baru',
            submitLabel: 'Simpan Supplier',
            fields: [
                { name: 'code', label: 'Kode Supplier', type: 'text', maxlength: 30, placeholder: 'Opsional' },
                { name: 'name', label: 'Nama Perusahaan Supplier', type: 'text', required: true, maxlength: 255, placeholder: 'Nama Perusahaan Supplier' },
                { name: 'phone', label: 'No. Telp / HP', type: 'tel', maxlength: 30, placeholder: '08xxxxxxxxxx' },
                { name: 'email', label: 'Email', type: 'email', maxlength: 255, placeholder: 'email@supplier.com' },
                { name: 'address', label: 'Alamat Pabrik / Gudang', type: 'textarea', placeholder: 'Alamat Pabrik / Gudang' },
                { name: 'notes', label: 'Catatan', type: 'textarea', placeholder: 'Opsional' },
            ],
            onSubmit: async (payload) => {
                const response = await fetch('/api/suppliers', {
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
                    const err = new Error(body.message || 'Gagal menyimpan supplier.');
                    err.status = response.status;
                    err.errors = body.errors || null;
                    throw err;
                }
                return body;
            },
        });
        if (saved) {
            toast.success('Supplier baru berhasil disimpan.');
            if (typeof loadDashboardData === 'function') {
                loadDashboardData();
            }
        }
    }
</script>
@endpush
