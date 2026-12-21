@php($user = auth()->user())
<!-- Top Navbar -->
<header class="bg-white border-b border-cream-dark h-auto min-h-[64px] px-4 sm:px-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between shrink-0 z-20 py-3">
    <div class="flex items-center gap-3 flex-wrap">
        <button onclick="toggleMobileSidebar()" class="md:hidden p-2 rounded-lg bg-cream hover:bg-cream-dark text-zinc-700 transition-colors">
            <i data-lucide="menu" class="w-5 h-5"></i>
        </button>
        <div class="w-12 h-12 rounded-xl bg-primary flex items-center justify-center font-bold text-zinc-900 shadow-md">
            <i data-lucide="droplet" class="w-6 h-6 text-white"></i>
        </div>
        <div>
            <h1 class="font-bold text-lg leading-tight tracking-tight">Elang Water POS & ERP</h1>
            <span class="text-xs text-zinc-500 font-medium">Sistem Informasi Penjualan & Distribusi Air</span>
        </div>
    </div>

    <!-- Global Quick Info & Profile -->
    <div class="flex flex-wrap items-center gap-3 justify-end">
        <!-- User Info -->
        <div class="flex items-center gap-3">
            <div class="text-right hidden md:block">
                <p id="user-display-name" class="text-sm font-semibold">{{ $user->name }}</p>
                <p id="user-display-role" class="text-[11px] text-zinc-500 font-medium">{{ $user->getRoleNames()->implode(', ') ?: 'Tanpa role' }}</p>
            </div>
            <div class="w-10 h-10 rounded-full bg-primary-light flex items-center justify-center font-bold text-primary-dark text-sm border border-primary">
                {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->take(2)->map(fn ($w) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($w, 0, 1)))->implode('') }}
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold text-zinc-700 bg-cream hover:bg-cream-dark transition-colors">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Keluar</span>
                </button>
            </form>
        </div>
    </div>
</header>
