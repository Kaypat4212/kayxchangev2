@extends('layout')
@section('title', 'KayXchange features — Crypto, wallets and digital tools')
@section('content')
<main class="container py-4 py-lg-5" style="max-width:1240px">
    <header class="mb-4 mb-lg-5 p-4 p-lg-5 rounded-4" style="background:radial-gradient(ellipse at 90% 10%,rgba(0,204,0,.15),transparent 40%),linear-gradient(135deg,#101a14,#101922);border:1px solid rgba(255,255,255,.1)">
        <div class="text-success small fw-bold text-uppercase">Shareable feature guide</div>
        <h1 class="display-6 fw-bold text-white mt-2">Find your next move on KayXchange</h1>
        <p class="text-white-50 mb-0" style="max-width:720px">Explore the services currently promoted by KayXchange. Availability is synced to the platform’s active feature settings.</p>
    </header>
    @if(empty($promotedFeatures))
        <div class="alert alert-info">Feature highlights are being updated. Visit the <a href="{{ route('home') }}">homepage</a> or check back soon.</div>
    @else
        @include('components.platform-feature-cards', ['promotedFeatures' => $promotedFeatures])
    @endif
    <div class="text-center mt-4"><a href="{{ route('register') }}" class="btn btn-success btn-lg fw-bold px-4">Create your account</a></div>
</main>
@endsection
