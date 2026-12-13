<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - KayXchange</title>
    <link rel="icon" type="{{ $siteFaviconMime ?? 'image/png' }}" href="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}">
    <link rel="shortcut icon" type="{{ $siteFaviconMime ?? 'image/png' }}" href="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/mobile-app.css') }}?v=mobile-scale-20261114">
    <link rel="stylesheet" href="{{ asset('css/admin-foundation.css') }}?v=20261206-responsive-v2">
    <link rel="stylesheet" href="{{ asset('css/kx-campaign-theme.css') }}?v=20261129-theme-tokens-v4">
    @stack('styles')
    <style>
        .crypto-btn,
        .crypto-btn1 {
            width: 120px;
            height: 50px;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-family: sans-serif;
            padding: 30px;
            border: 5px solid green;
        }

        .crypto-btn1 {
            background-color: white;
        }

        #loader {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        /* Dark mode support */
        body.dark-mode {
            background-color: #1a1a1a !important;
            color: #f9fafb !important;
        }

        body.dark-mode .bg-light {
            background-color: #1a1a1a !important;
        }

        body.dark-mode .text-dark {
            color: #f9fafb !important;
        }

        body.dark-mode .text-muted {
            color: #9ca3af !important;
        }

        body.dark-mode .border {
            border-color: #374151 !important;
        }

        body.dark-mode .card {
            background-color: #1f2937 !important;
            border-color: #374151 !important;
            color: #f9fafb !important;
        }

        body.dark-mode .form-control {
            background-color: #111827 !important;
            border-color: #374151 !important;
            color: #f9fafb !important;
        }

        body.dark-mode .form-control:focus {
            background-color: #111827 !important;
            border-color: #60a5fa !important;
            color: #f9fafb !important;
        }

        body.dark-mode .btn-outline-secondary {
            border-color: #6b7280 !important;
            color: #d1d5db !important;
        }

        body.dark-mode .btn-outline-secondary:hover {
            background-color: #374151 !important;
            border-color: #9ca3af !important;
            color: #f9fafb !important;
        }
    </style>
    @include('components.loading-overlay-styles')
</head>

<body class="kx-admin-body">

    @include('components.admin-navbar')

    <!-- Loader -->
    @include('components.loading-overlay')

    <!-- Content Section -->
    <main class="kx-admin-shell container-fluid">
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function(){function apply(theme){theme=['dark','light','campaign'].indexOf(theme)>=0?theme:'dark';document.body.classList.toggle('kx-light',theme==='light');document.body.classList.toggle('kx-theme-campaign',theme==='campaign');var icon=document.getElementById('adminModeIcon');if(icon)icon.className=theme==='light'?'bi bi-sun-fill':(theme==='campaign'?'bi bi-stars':'bi bi-moon-stars-fill');}apply(localStorage.getItem('theme')||'dark');var btn=document.getElementById('adminModeToggleBtn');if(btn&&!btn.dataset.themeBound){btn.dataset.themeBound='1';btn.addEventListener('click',function(){var c=localStorage.getItem('theme')||'dark',n={dark:'light',light:'campaign',campaign:'dark'}[c]||'light';localStorage.setItem('theme',n);apply(n);});}})();
    </script>
    @stack('scripts')

    <script src="{{ asset('js/kx-theme.js') }}?v=20261129-theme-tokens-v4"></script>
    @include('components.sound-effects')
</body>

</html>
