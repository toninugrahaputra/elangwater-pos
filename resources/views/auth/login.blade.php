<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Elang Water POS & ERP</title>
    <link rel="icon" href="{{ asset('favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#0a0907">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:300,400,500,600,700,800" rel="stylesheet" />

    <!-- CSS & JS Assets (Tailwind v4 via Vite) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- FontAwesome & Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--color-canvas);
            background-image: radial-gradient(at top left, rgba(255,255,255,0.6) 0%, transparent 25%);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-center items-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-md space-y-6 bg-white border border-line rounded-3xl p-10 shadow-xl">
        
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="flex justify-center mb-4">
                <img src="{{ asset('brand/logo.png') }}" alt="Elang Water" width="64" height="64" class="w-16 h-16 rounded-2xl shadow-md">
            </div>
            <h1 class="text-3xl font-extrabold tracking-tight text-fg mb-2">Masuk ke Akun Anda</h1>
            <p class="text-fg-subtle text-base mt-0">Selamat datang kembali ke Elang Water POS & ERP</p>
        </div>

        <!-- Errors -->
        @if (session('error'))
            <div class="bg-danger-soft border-l-4 border-danger p-4 text-sm text-danger-text rounded-xl">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-danger-soft border-l-4 border-danger p-4 text-sm text-danger-text rounded-xl">
                <ul class="list-disc list-inside text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Form -->
        <form class="space-y-5" method="POST" action="{{ route('login') }}">
            @csrf

            <div class="space-y-2">
                <label for="email" class="text-sm font-semibold text-fg-subtle">Email</label>
                <input id="email" type="email" class="w-full px-5 py-4 rounded-2xl border border-line bg-canvas text-fg focus:outline-none focus:ring-2 focus:ring-accent-ring focus:bg-white focus:border-accent-ring transition-all text-base" name="email" value="{{ old('email') }}" required autofocus>
            </div>

            <div class="space-y-2">
                <label for="password" class="text-sm font-semibold text-fg-subtle">Kata Sandi</label>
                <input id="password" type="password" class="w-full px-5 py-4 rounded-2xl border border-line bg-canvas text-fg focus:outline-none focus:ring-2 focus:ring-accent-ring focus:bg-white focus:border-accent-ring transition-all text-base" name="password" required autocomplete="current-password">
            </div>

            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <input id="remember" type="checkbox" class="h-4 w-4 text-accent-text focus:ring-accent-ring border-line-strong rounded bg-white" name="remember">
                    <label for="remember" class="ml-2 text-sm text-fg-subtle">Ingat Saya</label>
                </div>

                <a href="#" class="text-sm text-accent-text hover:text-accent-text font-medium transition-colors">Lupa Kata Sandi?</a>
            </div>

            <button type="submit" class="w-full flex items-center justify-center gap-3 px-5 py-4 bg-accent hover:bg-accent-hover text-fg font-bold rounded-2xl text-base transition-all hover:shadow-lg transform hover:scale-[1.02]">
                <i data-lucide="log-in" class="w-5 h-5"></i>
                Masuk
            </button>
        </form>

        <div class="text-sm text-fg-subtle text-center mt-8">
            &copy; {{ date('Y') }} Elang Water POS & ERP. Hak Cipta Dilindungi.
        </div>
    </div>
</body>
</html>