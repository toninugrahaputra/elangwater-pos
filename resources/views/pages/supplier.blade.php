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
    function getXsrfToken() {
        const match = document.cookie.match(/(^| )XSRF-TOKEN=([^;]+)/);
        return match ? decodeURIComponent(match[2]) : '';
    }

    async function openAddSupplierModal() {
        const res = await Swal.fire({
            title: 'Tambah Supplier Baru',
            html: `
                <input id="s-code" class="swal2-input" placeholder="Kode Supplier (opsional)">
                <input id="s-name" class="swal2-input" placeholder="Nama Perusahaan Supplier *">
                <input id="s-phone" class="swal2-input" placeholder="No. Telp / HP">
                <input id="s-email" class="swal2-input" type="email" placeholder="Email">
                <input id="s-address" class="swal2-input" placeholder="Alamat Pabrik / Gudang">
                <input id="s-notes" class="swal2-input" placeholder="Catatan">
            `,
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            cancelButtonText: 'Batal',
            preConfirm: async () => {
                const name = document.getElementById('s-name').value.trim();
                if (!name) {
                    Swal.showValidationMessage('Nama supplier wajib diisi.');
                    return false;
                }
                const payload = {
                    code: document.getElementById('s-code').value.trim() || null,
                    name,
                    phone: document.getElementById('s-phone').value.trim() || null,
                    email: document.getElementById('s-email').value.trim() || null,
                    address: document.getElementById('s-address').value.trim() || null,
                    notes: document.getElementById('s-notes').value.trim() || null,
                };
                try {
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
                        const firstError = body.errors ? Object.values(body.errors)[0]?.[0] : null;
                        Swal.showValidationMessage(firstError || body.message || 'Gagal menyimpan supplier.');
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
            Swal.fire('Berhasil', 'Supplier baru berhasil disimpan!', 'success');
            if (typeof loadDashboardData === 'function') {
                loadDashboardData();
            }
        }
    }
</script>
@endpush
