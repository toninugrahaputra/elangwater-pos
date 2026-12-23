@extends('layouts.app')

@section('content')
<!-- SECTION 11: PENGATURAN SISTEM -->
<div id="section-sistem" class="space-y-6" data-permission="settings.view" data-role="superadmin">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Pengaturan Sistem &amp; User</h2>
            <p class="text-fg-subtle text-sm mt-0.5">Kelola data user dan hak akses dari database.</p>
        </div>
    </div>

    <!-- Inner Settings Tab Bar -->
    <div class="bg-white p-2 rounded-2xl border border-line flex flex-wrap gap-1">
        <button type="button" onclick="switchSettingsSubTab(event, 'set-user')" id="btn-set-user" class="settings-subtab-btn px-5 py-3 text-xs font-bold rounded-lg transition-all bg-accent text-fg shadow-sm" data-permission="settings.view" data-role="superadmin">User &amp; Role</button>
        <button type="button" onclick="switchSettingsSubTab(event, 'set-struk')" id="btn-set-struk" class="settings-subtab-btn px-5 py-3 text-xs font-bold rounded-lg transition-all text-fg-muted hover:bg-canvas hover:text-fg" data-permission="settings.view" data-role="superadmin">Pengaturan Struk &amp; Notifikasi</button>
    </div>

    <!-- SUB-SETTING: USER & ROLE -->
    <div id="set-user" class="grid grid-cols-1 lg:grid-cols-2 gap-6 settings-sub-pane">
        <!-- User & Role CRUD -->
        <div class="bg-white border border-line p-5 rounded-2xl shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-sm">Manajemen User &amp; Hak Akses</h3>
                <button type="button" onclick="addNewUser()" class="bg-accent text-sm font-bold px-4 py-2 rounded-2xl hover:bg-accent-hover" data-permission="users.create">Tambah User</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] text-left text-xs">
                    <thead>
                        <tr class="border-b border-line text-fg-subtle font-bold">
                            <th class="pb-2">Nama / Email</th>
                            <th class="pb-2">Role</th>
                            <th class="pb-2">Status</th>
                            <th class="pb-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="system-users-table-body">
                        <tr><td colspan="4" class="py-6 text-center text-fg-subtle">Memuat data user...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Audit Log -->
        <div class="bg-white border border-line p-5 rounded-2xl shadow-sm space-y-4">
            <h3 class="font-bold text-sm border-b border-line pb-2">Audit Log Aktivitas Sistem</h3>
            <p class="text-xs text-fg-subtle py-8 text-center">Endpoint API audit log belum tersedia.</p>
        </div>
    </div>

    <!-- SUB-SETTING: PENGATURAN STRUK & NOTIFIKASI -->
    <div id="set-struk" class="settings-sub-pane hidden" style="display:none">
        <div class="bg-white border border-line p-6 rounded-2xl shadow-sm text-center space-y-2">
            <i data-lucide="receipt" class="w-8 h-8 mx-auto text-fg-faint"></i>
            <h3 class="font-bold text-sm text-fg-secondary">Pengaturan Struk &amp; Notifikasi Belum Tersedia</h3>
            <p class="text-xs text-fg-subtle">Endpoint API pengaturan sistem belum tersedia di backend.</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const escUser = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function getXsrfToken() {
        const match = document.cookie.match(/(^| )XSRF-TOKEN=([^;]+)/);
        return match ? decodeURIComponent(match[2]) : '';
    }

    function switchSettingsSubTab(event, tabId) {
        document.querySelectorAll('.settings-sub-pane').forEach(pane => {
            pane.style.display = '';
            pane.classList.add('hidden');
        });
        document.querySelectorAll('.settings-subtab-btn').forEach(btn => {
            btn.classList.remove('bg-accent', 'text-fg', 'shadow-sm');
            btn.classList.add('text-fg-muted');
        });

        if (event && event.currentTarget) {
            event.currentTarget.classList.add('bg-accent', 'text-fg', 'shadow-sm');
            event.currentTarget.classList.remove('text-fg-muted');
        } else {
            const btnMap = { 'set-user': 'btn-set-user', 'set-struk': 'btn-set-struk' };
            let activeBtn = document.getElementById(btnMap[tabId]);
            if (activeBtn) {
                activeBtn.classList.add('bg-accent', 'text-fg', 'shadow-sm');
                activeBtn.classList.remove('text-fg-muted');
            }
        }

        let activePane = document.getElementById(tabId);
        if (activePane) {
            activePane.classList.remove('hidden');
            activePane.style.display = (tabId === 'set-user') ? 'grid' : 'block';
        }
    }

    async function loadUsers() {
        const tbody = document.getElementById('system-users-table-body');
        if (!tbody) return;
        try {
            const res = await fetch('/api/users?per_page=100', { credentials: 'include', headers: { Accept: 'application/json' } });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) {
                tbody.innerHTML = `<tr><td colspan="4" class="py-6 text-center text-danger-text">${escUser(json.message || 'Gagal memuat user.')}</td></tr>`;
                return;
            }
            const users = Array.isArray(json.data) ? json.data : [];
            if (!users.length) {
                tbody.innerHTML = '<tr><td colspan="4" class="py-6 text-center text-fg-subtle">Belum ada data user.</td></tr>';
                return;
            }
            tbody.innerHTML = users.map(u => `
                <tr class="border-b border-canvas/50">
                    <td class="py-2">
                        <p class="font-semibold text-fg">${escUser(u.name)}</p>
                        <p class="text-[11px] text-fg-subtle">${escUser(u.email)}</p>
                    </td>
                    <td class="py-2">${escUser((u.roles || []).join(', ') || '-')}</td>
                    <td class="py-2">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${u.is_active ? 'bg-success-soft text-success-text' : 'bg-sunken-hover text-fg-muted'}">${u.is_active ? 'Aktif' : 'Nonaktif'}</span>
                    </td>
                    <td class="py-2 text-right">
                        <button type="button" onclick="toggleUserActive(${u.id}, ${u.is_active ? 'false' : 'true'})" class="${u.is_active ? 'text-danger-text' : 'text-success-text'} hover:underline font-bold text-xs">
                            ${u.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                        </button>
                    </td>
                </tr>
            `).join('');
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="4" class="py-6 text-center text-danger-text">${escUser(err.message)}</td></tr>`;
        }
    }

    async function toggleUserActive(id, activate) {
        const confirmed = await Dialog.confirm({
            title: activate ? 'Aktifkan user?' : 'Nonaktifkan user?',
            text: activate ? 'User akan kembali dapat masuk ke aplikasi.' : 'User tidak dapat login dan semua token API-nya akan dicabut.',
            cancelLabel: activate ? 'Tidak, batalkan' : 'Tidak, tetap aktif',
            confirmLabel: activate ? 'Ya, Aktifkan!' : 'Ya, Nonaktifkan!',
            tone: activate ? 'default' : 'danger',
        });
        if (!confirmed) return;

        try {
            const res = await fetch(`/api/users/${id}/${activate ? 'activate' : 'deactivate'}`, {
                method: 'POST',
                credentials: 'include',
                headers: { Accept: 'application/json', 'X-XSRF-TOKEN': getXsrfToken() },
            });
            const body = await res.json().catch(() => ({}));
            if (!res.ok) {
                toast.error(body.message || 'Gagal mengubah status user.');
                return;
            }
            toast.success(body.message || 'Status user diperbarui.');
            loadUsers();
        } catch (err) {
            toast.error(err.message);
        }
    }

    async function addNewUser() {
        const saved = await Dialog.form({
            title: 'Tambah User Baru',
            submitLabel: 'Daftarkan User',
            fields: [
                { name: 'name', label: 'Nama Lengkap', type: 'text', required: true, maxlength: 255, placeholder: 'Nama Lengkap' },
                { name: 'email', label: 'Email', type: 'email', required: true, maxlength: 255, placeholder: 'nama@elangwater.com' },
                {
                    name: 'role',
                    label: 'Role',
                    type: 'select',
                    required: true,
                    options: [
                        { value: 'superadmin', label: 'Super Admin' },
                        { value: 'admin-toko', label: 'Admin Toko' },
                        { value: 'kasir', label: 'Kasir' },
                        { value: 'gudang', label: 'Petugas Gudang' },
                    ],
                },
                { name: 'password', label: 'Password (min. 8 karakter)', type: 'password', required: true, placeholder: 'Minimal 8 karakter' },
            ],
            onSubmit: async (payload) => {
                const response = await fetch('/api/users', {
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
                    const err = new Error(body.message || 'Gagal menambah user.');
                    err.status = response.status;
                    err.errors = body.errors || null;
                    throw err;
                }
                return body;
            },
        });
        if (saved) {
            toast.success('User baru berhasil didaftarkan.');
            loadUsers();
        }
    }

    function pageInit() {
        switchSettingsSubTab(null, 'set-user');
        loadUsers();
    }
</script>
@endpush
