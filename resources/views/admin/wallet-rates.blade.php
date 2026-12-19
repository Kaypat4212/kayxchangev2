@extends('adminnavlayout')

@section('title', 'USD Wallet Rates')

@section('content')
<main class="container py-4" style="max-width:900px">
    <div class="card bg-dark text-light border-secondary shadow-lg">
        <div class="card-body p-4 p-lg-5">
            <div class="small text-success text-uppercase fw-bold">Wallet pricing</div>
            <h1 class="h3 fw-bold mt-2">USD wallet rates</h1>
            <p class="text-secondary">USD wallet conversions always use the active USDT rates configured for the platform. This keeps portfolio conversions and trade quotes aligned.</p>

            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

            <div class="rounded-3 p-3 p-md-4 mb-4" style="background:#101713;border:1px solid rgba(255,255,255,.09)">
                <div class="small text-secondary text-uppercase fw-bold">Current platform USDT rates</div>
                <div class="row g-3 mt-1">
                    <div class="col-sm-6"><div class="small text-secondary">Buy · NGN per USD</div><div class="fs-4 fw-bold text-success">₦{{ $buyRate ? number_format((float)$buyRate, 2) : '—' }}</div></div>
                    <div class="col-sm-6"><div class="small text-secondary">Sell · NGN per USD</div><div class="fs-4 fw-bold text-success">₦{{ $sellRate ? number_format((float)$sellRate, 2) : '—' }}</div></div>
                </div>
            </div>

            <p class="mb-3">To change these values, update the USDT buy and sell rates. USD wallet conversions will follow automatically.</p>
            <a class="btn btn-success" href="{{ route('admin.crypto-rates.index', ['highlight' => 'USDT']) }}"><i class="bi bi-graph-up-arrow me-1"></i>Manage platform rates</a>
        </div>
    </div>
</main>
@endsection
