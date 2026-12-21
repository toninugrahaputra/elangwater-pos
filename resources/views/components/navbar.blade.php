@php
    $user = auth()->user();
    $initials = \Illuminate\Support\Str::of($user->name)
        ->explode(' ')
        ->filter()
        ->take(2)
        ->map(fn ($w) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($w, 0, 1)))
        ->implode('');
    $rolesText = $user->getRoleNames()->implode(', ') ?: 'Tanpa role';
@endphp
<!-- Top Navbar -->
<header class="bg-white border-b border-cream-dark h-16 px-4 sm:px-6 flex items-center justify-between gap-3 shrink-0 z-30">
    <!-- Left: Menu toggle (mobile) + Logo + Title/Tagline (desktop) -->
    <div class="flex items-center gap-3 min-w-0">
        <button
            type="button"
            onclick="toggleMobileSidebar()"
            class="md:hidden w-10 h-10 inline-flex items-center justify-center rounded-xl bg-cream hover:bg-cream-dark text-zinc-700 transition-colors shrink-0"
            aria-label="Buka menu navigasi"
        >
            <i data-lucide="menu" class="w-5 h-5"></i>
        </button>
        <div class="w-10 h-10 md:w-11 md:h-11 rounded-xl bg-primary flex items-center justify-center font-bold text-zinc-900 shadow-sm shrink-0">
            <i data-lucide="droplet" class="w-5 h-5 md:w-6 md:h-6 text-white"></i>
        </div>
        <div class="hidden md:block min-w-0">
            <h1 class="font-bold text-lg leading-tight tracking-tight truncate">Elang Water POS &amp; ERP</h1>
            <span class="text-xs text-zinc-500 font-medium block truncate">Sistem Informasi Penjualan &amp; Distribusi Air</span>
        </div>
    </div>

    <!-- Right: Profile Popover -->
    <div class="relative shrink-0" id="profile-menu-container">
        <button
            type="button"
            id="profile-menu-btn"
            aria-haspopup="menu"
            aria-expanded="false"
            aria-controls="profile-menu"
            aria-label="Menu profil {{ $user->name }}"
            class="flex items-center gap-2.5 p-1 md:ps-3 md:pe-2 md:py-1.5 rounded-full md:rounded-xl hover:bg-cream transition-colors focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-primary/30 cursor-pointer"
        >
            <div class="text-end hidden md:block">
                <p id="user-display-name" class="text-sm font-semibold leading-tight text-zinc-900">{{ $user->name }}</p>
                <p id="user-display-role" class="text-[11px] text-zinc-500 font-medium leading-tight mt-0.5">{{ $rolesText }}</p>
            </div>
            <div class="w-10 h-10 rounded-full bg-primary-light flex items-center justify-center font-bold text-primary-dark text-sm border border-primary shrink-0">
                {{ $initials }}
            </div>
            <i data-lucide="chevron-down" class="hidden md:block w-4 h-4 text-zinc-500 shrink-0 transition-transform duration-150" id="profile-menu-chevron"></i>
        </button>

        <!-- Popover Menu -->
        <div
            id="profile-menu"
            role="menu"
            aria-labelledby="profile-menu-btn"
            class="hidden absolute end-0 top-full mt-2 w-60 bg-white border border-cream-dark rounded-2xl shadow-xl p-2 z-50"
        >
            <div class="px-3 py-2.5">
                <p class="text-sm font-bold text-zinc-900 truncate">{{ $user->name }}</p>
                <p class="text-xs text-zinc-500 truncate mt-0.5">{{ $user->email }}</p>
                <span class="inline-block mt-2 px-2 py-0.5 rounded-full bg-primary-light/70 text-zinc-800 text-[10px] font-bold">{{ $rolesText }}</span>
            </div>
            <div class="border-t border-cream-dark my-1.5"></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    role="menuitem"
                    class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-semibold text-red-600 hover:bg-red-50 transition-colors cursor-pointer"
                >
                    <i data-lucide="log-out" class="w-4 h-4 shrink-0"></i>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </div>
</header>

@once
    @push('scripts')
    <script>
        (function () {
            const container = document.getElementById('profile-menu-container');
            const btn = document.getElementById('profile-menu-btn');
            const menu = document.getElementById('profile-menu');
            const chevron = document.getElementById('profile-menu-chevron');
            if (!container || !btn || !menu) return;

            const isOpen = () => !menu.classList.contains('hidden');
            const setOpen = (open) => {
                menu.classList.toggle('hidden', !open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (chevron) chevron.style.transform = open ? 'rotate(180deg)' : '';
            };

            btn.addEventListener('click', (event) => {
                event.stopPropagation();
                setOpen(!isOpen());
            });

            document.addEventListener('click', (event) => {
                if (isOpen() && !container.contains(event.target)) {
                    setOpen(false);
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && isOpen()) {
                    setOpen(false);
                    btn.focus();
                }
            });
        })();
    </script>
    @endpush
@endonce
