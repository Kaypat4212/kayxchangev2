<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" type="{{ $siteFaviconMime ?? 'image/png' }}" href="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@if(!empty($managedPageCopy?->seo_title)){{ $managedPageCopy->seo_title }}@else @yield('title', 'Transactions - KayXchange') @endif</title>
    @if(!empty($managedPageCopy?->seo_description))<meta name="description" content="{{ $managedPageCopy->seo_description }}">@endif
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Toastr CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/css/toastr.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
    </style>
    <link rel="stylesheet" href="{{ asset('css/mobile-app.css') }}?v=mobile-scale-20261114">
    @include('components.loading-overlay-styles')
    <link rel="stylesheet" href="{{ asset('css/kx-campaign-theme.css') }}?v=20261217-theme-unified-v5">
</head>

<body class="bg-light">

    @include('components.navbar')
    @include('components.managed-page-copy')

    <!-- Loader -->
    @include('components.loading-overlay')

    <!-- Content Section -->
    <div class="container mt-4">
        @yield('content')
    </div>
<!-- Toastr JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/js/toastr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>window.KXThemePalettes = @json($siteThemePalettes ?? []);</script>
    <script src="{{ asset('js/kx-theme.js') }}?v=20261217-theme-unified-v5"></script>
    @include('components.sound-effects')
</body>

</html>

