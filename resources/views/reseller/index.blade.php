@extends('layout')

@section('title', 'Reseller portal — KayXchange')

@push('styles')
<style>
.kx-reseller{max-width:1120px;margin:0 auto;padding:28px 14px 70px;color:#e8f0ea}.kx-r-hero,.kx-r-card{border:1px solid rgba(255,255,255,.1);border-radius:20px;background:#121a22}.kx-r-hero{padding:clamp(20px,4vw,34px);background:radial-gradient(circle at 90% 5%,rgba(0,204,0,.12),transparent 34%),linear-gradient(135deg,#101b24,#12251a);margin-bottom:18px}.kx-r-hero h1{color:#f6fff8;font-weight:850}.kx-r-muted{color:#9aaba0}.kx-r-card{padding:20px;margin-bottom:16px}.kx-r-status{display:inline-flex;border-radius:999px;padding:5px 11px;background:rgba(0,204,0,.12);color:#81e8a1;font-weight:800;font-size:.75rem}.kx-r-code{display:block;white-space:pre-wrap;overflow-wrap:anywhere;padding:14px;border-radius:12px;background:#080e12;color:#c3efd0;font-size:.78rem}.kx-r-table{color:inherit}.kx-r-table td,.kx-r-table th{background:transparent;color:inherit;border-color:rgba(255,255,255,.1);vertical-align:middle}.kx-r-input{background:#0a1218;color:#eef8f0;border:1px solid rgba(255,255,255,.16);border-radius:10px}.kx-r-input:focus{background:#0a1218;color:#fff;border-color:#00cc00;box-shadow:0 0 0 3px rgba(0,204,0,.12)}
body.light-mode .kx-reseller{color:#203328}body.light-mode .kx-r-hero,body.light-mode .kx-r-card{background:#fff;border-color:#dce9df;box-shadow:0 12px 32px rgba(30,70,40,.05)}body.light-mode .kx-r-hero h1{color:#183222}body.light-mode .kx-r-muted{color:#617267}body.light-mode .kx-r-code{background:#f2f7f3;color:#203328}body.light-mode .kx-r-table td,body.light-mode .kx-r-table th{color:#203328;border-color:#dce9df}body.light-mode .kx-r-input,body.light-mode .kx-r-input:focus{background:#fff;color:#203328;border-color:#cddbd0}
</style>
@endpush

@section('content')
<main class="kx-reseller">
    <header class="kx-r-hero">
        <div class="text-success fw-bold small text-uppercase">Partner workspace</div>
        <h1 class="h2 mt-2 mb-2">KayXchange Reseller Portal</h1>
        <p class="kx-r-muted mb-0">Apply to submit crypto trade requests through a private partner API. Every request is reviewed by KayXchange; this first version does not move customer funds or execute trades automatically.</p>
    </header>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    @if(!$profile || in_array($profile->status, ['rejected'], true))
        <section class="kx-r-card">
            <h2 class="h5 fw-bold">{{ $profile ? 'Update and reapply' : 'Apply to become a reseller' }}</h2>
            <p class="kx-r-muted">Admin approval is required. Use your real business contact details. API access stays off until approval.</p>
            <form method="POST" action="{{ route('reseller.apply') }}" class="row g-3">
                @csrf
                <div class="col-md-6"><label class="form-label" for="business_name">Business name</label><input class="form-control kx-r-input" id="business_name" name="business_name" maxlength="120" value="{{ old('business_name', $profile?->business_name) }}" required></div>
                <div class="col-md-6"><label class="form-label" for="support_email">Support email</label><input class="form-control kx-r-input" id="support_email" name="support_email" type="email" maxlength="255" value="{{ old('support_email', $profile?->support_email) }}"></div>
                <div class="col-12"><label class="form-label" for="website_url">Business website (optional)</label><input class="form-control kx-r-input" id="website_url" name="website_url" type="url" placeholder="https://" value="{{ old('website_url', $profile?->website_url) }}"></div>
                <div class="col-12"><button class="btn btn-success fw-bold px-4">Submit application</button></div>
            </form>
        </section>
    @else
        <div class="row g-3 mb-3">
            <div class="col-md-4"><section class="kx-r-card h-100 mb-0"><div class="kx-r-muted small">Account status</div><div class="mt-2"><span class="kx-r-status">{{ strtoupper(str_replace('_',' ',$profile->status)) }}</span></div><p class="kx-r-muted small mt-3 mb-0">API access: {{ $profile->api_enabled && $profile->status === 'active' ? 'enabled' : 'disabled' }}</p></section></div>
            <div class="col-md-4"><section class="kx-r-card h-100 mb-0"><div class="kx-r-muted small">Order requests</div><div class="fs-3 fw-bold mt-1">{{ $orders?->total() ?? 0 }}</div><p class="kx-r-muted small mb-0">{{ number_format($profile->monthly_request_limit) }} requests/month limit</p></section></div>
            <div class="col-md-4"><section class="kx-r-card h-100 mb-0"><div class="kx-r-muted small">Your configured margin</div><div class="fs-3 fw-bold mt-1">{{ number_format((float)$profile->markup_percent, 2) }}%</div><p class="kx-r-muted small mb-0">Admin-set; returned as indicative API rates.</p></section></div>
        </div>

        @if($profile->status === 'pending')
            <section class="kx-r-card"><h2 class="h5 fw-bold">Application under review</h2><p class="kx-r-muted mb-0">The panel will unlock API token controls after an admin approves your account.</p></section>
        @elseif($profile->status === 'suspended')
            <section class="kx-r-card"><h2 class="h5 fw-bold">Account paused</h2><p class="kx-r-muted mb-0">API requests are disabled while this account is suspended. Contact support if you need a review.</p></section>
        @elseif($profile->status === 'active')
            <section class="kx-r-card">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3"><div><h2 class="h5 fw-bold mb-1">API credentials</h2><p class="kx-r-muted mb-0">Tokens are shown once and are scoped only to reseller rates and order requests.</p></div>
                    <form method="POST" action="{{ route('reseller.tokens.issue') }}">@csrf<button class="btn btn-success fw-bold" {{ !$profile->api_enabled ? 'disabled' : '' }}>Create API token</button></form>
                </div>
                @if(session('new_reseller_token'))<div class="mt-3"><label class="form-label fw-bold">Copy this token now</label><code class="kx-r-code" id="newResellerToken">{{ session('new_reseller_token') }}</code><button class="btn btn-sm btn-outline-success mt-2" type="button" onclick="navigator.clipboard.writeText(document.getElementById('newResellerToken').textContent)">Copy token</button></div>@endif
                @if($tokens->isNotEmpty())<div class="table-responsive mt-3"><table class="table kx-r-table"><thead><tr><th>Token</th><th>Created</th><th>Last used</th><th></th></tr></thead><tbody>@foreach($tokens as $token)<tr><td>{{ $token->name }} · ending {{ substr((string)$token->token, -6) }}</td><td>{{ $token->created_at?->format('d M Y') }}</td><td>{{ $token->last_used_at?->diffForHumans() ?? 'Not used' }}</td><td><form method="POST" action="{{ route('reseller.tokens.revoke', $token->id) }}" onsubmit="return confirm('Revoke this API token?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Revoke</button></form></td></tr>@endforeach</tbody></table></div>@endif
            </section>

            <section class="kx-r-card">
                <h2 class="h5 fw-bold">Partner API</h2><p class="kx-r-muted">Base path: <code>{{ url('/api/reseller/v1') }}</code>. Send the token in the Authorization header over HTTPS.</p>
                <code class="kx-r-code">Authorization: Bearer YOUR_RESELLER_TOKEN
GET /api/reseller/v1/rates
POST /api/reseller/v1/orders
Content-Type: application/json

{
  "external_reference": "YOUR-ORDER-001",
  "side": "sell",
  "asset": "BTC",
  "network": "BTC",
  "amount": "0.001",
  "customer_reference": "customer-42"
}</code>
                <p class="kx-r-muted small mt-3 mb-0">Order requests enter the admin review queue as <code>pending_review</code>. Rate estimates are informational; confirm an admin quote and fulfillment details before promising a customer a final price or completion time.</p>
            </section>
        @endif

        <section class="kx-r-card"><h2 class="h5 fw-bold">Recent partner requests</h2>@if($orders?->count())<div class="table-responsive"><table class="table kx-r-table"><thead><tr><th>Reference</th><th>Request</th><th>Amount</th><th>Status</th><th>Quote</th><th>Created</th></tr></thead><tbody>@foreach($orders as $order)<tr><td>{{ $order->external_reference }}</td><td>{{ strtoupper($order->side) }} {{ $order->asset }} @if($order->network)· {{ $order->network }}@endif</td><td>{{ $order->amount }}</td><td><span class="badge text-bg-secondary">{{ str_replace('_',' ', $order->status) }}</span></td><td>{{ $order->quoted_ngn ? '₦'.number_format((float)$order->quoted_ngn,2) : 'Pending' }}</td><td>{{ $order->created_at?->format('d M Y H:i') }}</td></tr>@endforeach</tbody></table></div>{{ $orders->links() }}@else<p class="kx-r-muted mb-0">No partner order requests yet.</p>@endif</section>
    @endif
</main>
@endsection
