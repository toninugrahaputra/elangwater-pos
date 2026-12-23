<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Elang Water POS & ERP</title>
    <link rel="icon" href="{{ asset('favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#0a0907">
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:300,400,500,600,700,800" rel="stylesheet" />

    <!-- CSS & JS Assets (Tailwind v4 via Vite) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- FontAwesome & Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- ChartJS for Laporan & Dashboard -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- User Permissions and Roles for Frontend Access Control -->
    <script>
        window.userPermissions = @json($user->getAllPermissions()->pluck('name')->toArray());
        window.userRoles = @json($user->getRoleNames()->toArray());
    </script>

    <script>
        // Terapkan status sidebar sebelum halaman digambar agar tidak berkedip.
        try { document.documentElement.dataset.sidebar = localStorage.getItem('elang.sidebar') === 'collapsed' ? 'collapsed' : 'expanded'; } catch (e) {}
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: var(--color-canvas);
        }
        ::-webkit-scrollbar-thumb {
            background: var(--color-accent-hover);
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: var(--color-accent);
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        main,
        section,
        div {
            min-width: 0;
        }

        table {
            border-collapse: collapse;
        }

        canvas {
            max-width: 100%;
        }

        img {
            max-width: 100%;
            height: auto;
        }
    </style>
</head>
<body class="h-dvh bg-canvas text-fg-secondary flex overflow-hidden">

    <!-- Sidebar Navigation (brand ada di sini, setinggi layar penuh) -->
    <x-sidebar />

    <!-- Kolom kanan: header + area kerja. Lebarnya mengikuti sidebar (flex-1). -->
    <div class="flex-1 min-w-0 min-h-0 flex flex-col">
        <!-- Top Navbar -->
        <x-navbar />

        <!-- Main Workspace Area -->
        <main class="flex-1 min-w-0 min-h-0 bg-canvas p-4 md:p-6 scroll-pt-6 scroll-pb-6 overflow-y-auto" id="workspace-content">
            @yield('content')
        </main>
    </div>

    <!-- Modals -->
    <x-modals />

    <!-- UI State & Access Control -->
    <script>
        let mobileSidebarOpen = false;

        // Access Control Functions
        function hasPermission(permission) {
            return Boolean(window.userPermissions) && permission.split('|').some(name => window.userPermissions.includes(name));
        }

        function hasRole(role) {
            return window.userRoles && window.userRoles.includes(role);
        }

        function applyAccessControl() {
            // Hide/show elements based on permissions
            document.querySelectorAll('[data-permission]').forEach(element => {
                const permission = element.getAttribute('data-permission');
                if (!hasPermission(permission)) {
                    element.style.display = 'none';
                }
            });

            // Menu induk tanpa satu pun submenu yang boleh dibuka tidak perlu tampil.
            document.querySelectorAll('[data-nav-group]').forEach(group => {
                const links = [...group.querySelectorAll('[data-nav-submenu] a')];
                if (links.every(link => link.style.display === 'none')) group.style.display = 'none';
            });

            // Judul bagian menu ikut hilang bila semua menu di bawahnya tersembunyi.
            document.querySelectorAll('[data-nav-section]').forEach(section => {
                let item = section.nextElementSibling;
                while (item && !item.matches('[data-nav-section]')) {
                    if (item.style.display !== 'none') return;
                    item = item.nextElementSibling;
                }
                section.style.display = 'none';
            });

            // Hide/show elements based on roles
            document.querySelectorAll('[data-role]').forEach(element => {
                const role = element.getAttribute('data-role');
                if (!hasRole(role)) {
                    element.style.display = 'none';
                }
            });

            // Disable interactive elements based on permissions
            document.querySelectorAll('[data-permission-disabled]').forEach(element => {
                const permission = element.getAttribute('data-permission-disabled');
                if (!hasPermission(permission)) {
                    element.disabled = true;
                    element.classList.add('opacity-50', 'cursor-not-allowed');
                }
            });
        }

        function toggleSubmenu(submenuId) {
            let submenu = document.getElementById(submenuId);
            let arrow = document.getElementById('arrow-' + submenuId.split('-')[1]);
            if (submenu) {
                if (submenu.classList.contains('hidden')) {
                    submenu.classList.remove('hidden');
                    if (arrow) arrow.style.transform = 'rotate(180deg)';
                } else {
                    submenu.classList.add('hidden');
                    if (arrow) arrow.style.transform = 'rotate(0deg)';
                }
            }
        }

        function toggleMobileSidebar() {
            let sidebar = document.getElementById('main-sidebar');
            let overlay = document.getElementById('mobile-sidebar-overlay');
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                mobileSidebarOpen = true;
            } else {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
                mobileSidebarOpen = false;
            }
        }

        function closeMobileSidebar() {
            let sidebar = document.getElementById('main-sidebar');
            let overlay = document.getElementById('mobile-sidebar-overlay');
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
            mobileSidebarOpen = false;
        }

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                closeMobileSidebar();
            }
        });

        // Dummy/compatibility switchTab to prevent errors if reference exists
        window.switchTab = function(tabId) {
            // No-op or log for compatibility
            console.log('Redirecting to named route or using routing instead of switchTab for: ' + tabId);
        };

        window.onload = function () {
            applyAccessControl();
            if (typeof pageInit === 'function') {
                pageInit();
            }
        };
    </script>
    
    @stack('scripts')
</body>
</html>
