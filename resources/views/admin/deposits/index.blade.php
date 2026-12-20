@extends('adminnavlayout')
@section('content')
<style>
:root{--kx-green:#00cc00;--kx-gdim:rgba(0,204,0,.12);--kx-glow:rgba(0,204,0,.22);
--kx-dark:#0d1117;--kx-card:#161b27;--kx-card2:#1e2535;--kx-border:rgba(255,255,255,.07);
--kx-text:#e4e8f0;--kx-muted:#7a8599;--kx-red:#ef4444;--kx-yellow:#f59e0b;
--kx-blue:#38bdf8;--kx-purple:#a855f7;}
body{background:var(--kx-dark)!important;color:var(--kx-text)!important;font-family:'Poppins',sans-serif;}
.kx-page-header{background:var(--kx-card);border:1px solid var(--kx-border);border-radius:12px;
padding:1rem 1.4rem;margin-bottom:1.25rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;}
.kx-page-header h4{margin:0;font-size:1rem;font-weight:700;color:#fff;}
.kx-page-header small{font-size:.75rem;color:var(--kx-muted);}
.kx-panel{background:var(--kx-card);border:1px solid var(--kx-border);border-radius:12px;margin-bottom:1.25rem;overflow:hidden;}
.kx-panel-header{padding:.875rem 1.25rem;border-bottom:1px solid var(--kx-border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;background:var(--kx-card2);}
.kx-panel-title{font-size:.9rem;font-weight:600;color:#fff;margin:0;}
.kx-table{width:100%;border-collapse:collapse;}
.kx-table thead th{background:var(--kx-card2);color:var(--kx-muted);font-size:.7rem;text-transform:uppercase;letter-spacing:.06em;
padding:.7rem 1rem;border-bottom:1px solid var(--kx-border);white-space:nowrap;font-weight:600;}
.kx-table tbody tr{border-bottom:1px solid var(--kx-border);transition:background .15s;}
.kx-table tbody tr:hover{background:rgba(255,255,255,.02);}
.kx-table tbody tr:last-child{border-bottom:none;}
.kx-table td{padding:.75rem 1rem;font-size:.83rem;color:var(--kx-text);vertical-align:middle;}
.kx-table-wrap{overflow-x:auto;}
.kx-badge{display:inline-flex;align-items:center;padding:.2rem .6rem;border-radius:20px;font-size:.7rem;font-weight:600;}
.kx-badge-green{background:rgba(0,204,0,.12);color:var(--kx-green);}
.kx-badge-red{background:rgba(239,68,68,.12);color:var(--kx-red);}
.kx-badge-yellow{background:rgba(245,158,11,.12);color:var(--kx-yellow);}
.kx-badge-blue{background:rgba(56,189,248,.12);color:var(--kx-blue);}
.kx-badge-purple{background:rgba(168,85,247,.12);color:var(--kx-purple);}
.kx-badge-gray{background:rgba(255,255,255,.06);color:var(--kx-muted);}
.btn-kx-green{background:var(--kx-green);color:#000;border:none;border-radius:8px;font-weight:600;font-size:.8rem;padding:.45rem 1rem;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;text-decoration:none;}
.btn-kx-green:hover{background:#00e600;color:#000;}
.btn-kx-outline{background:transparent;color:var(--kx-text);border:1px solid var(--kx-border);font-size:.8rem;padding:.45rem 1rem;border-radius:8px;display:inline-flex;align-items:center;gap:.4rem;text-decoration:none;cursor:pointer;}
.btn-kx-outline:hover{background:var(--kx-card2);color:#fff;border-color:rgba(255,255,255,.2);}
.btn-kx-danger{background:transparent;color:var(--kx-red);border:1px solid rgba(239,68,68,.3);font-size:.75rem;padding:.3rem .7rem;border-radius:7px;display:inline-flex;align-items:center;gap:.3rem;cursor:pointer;text-decoration:none;}
.btn-kx-danger:hover{background:rgba(239,68,68,.1);color:var(--kx-red);}
.btn-kx-edit{background:transparent;color:var(--kx-blue);border:1px solid rgba(56,189,248,.3);font-size:.75rem;padding:.3rem .7rem;border-radius:7px;display:inline-flex;align-items:center;gap:.3rem;cursor:pointer;text-decoration:none;}
.btn-kx-edit:hover{background:rgba(56,189,248,.1);color:var(--kx-blue);}
.btn-kx-approve{background:transparent;color:var(--kx-green);border:1px solid rgba(0,204,0,.3);font-size:.75rem;padding:.3rem .7rem;border-radius:7px;display:inline-flex;align-items:center;gap:.3rem;cursor:pointer;}
.btn-kx-approve:hover{background:var(--kx-gdim);color:var(--kx-green);}
.kx-input{background:var(--kx-card2)!important;border:1px solid var(--kx-border)!important;color:var(--kx-text)!important;border-radius:8px!important;padding:.5rem .85rem!important;font-size:.83rem!important;}
.kx-input:focus{border-color:rgba(0,204,0,.4)!important;box-shadow:0 0 0 2px rgba(0,204,0,.1)!important;color:#fff!important;outline:none!important;}
.kx-input::placeholder{color:var(--kx-muted)!important;}
select.kx-input option{background:var(--kx-card2);color:var(--kx-text);}
.kx-label{font-size:.75rem;color:var(--kx-muted);display:block;margin-bottom:.35rem;text-transform:uppercase;letter-spacing:.04em;}
.kx-alert-success{background:rgba(0,204,0,.1);border:1px solid rgba(0,204,0,.25);color:var(--kx-green);border-radius:8px;padding:.75rem 1rem;font-size:.84rem;display:flex;align-items:center;gap:.5rem;margin-bottom:1rem;}
.kx-alert-error{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);color:var(--kx-red);border-radius:8px;padding:.75rem 1rem;font-size:.84rem;display:flex;align-items:center;gap:.5rem;margin-bottom:1rem;}
.modal-content{background:var(--kx-card);border:1px solid var(--kx-border);border-radius:14px;color:var(--kx-text);}
.modal-header{border-bottom:1px solid var(--kx-border);}
.modal-footer{border-top:1px solid var(--kx-border);}
.kx-stat-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.875rem;margin-bottom:1.25rem;}
.kx-stat{background:var(--kx-card);border:1px solid var(--kx-border);border-radius:12px;padding:1rem 1.25rem;display:flex;align-items:center;gap:1rem;}
.kx-stat-icon{width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;}
.icon-green{background:var(--kx-gdim);color:var(--kx-green);}
.icon-yellow{background:rgba(245,158,11,.15);color:var(--kx-yellow);}
.icon-blue{background:rgba(56,189,248,.12);color:var(--kx-blue);}
.icon-red{background:rgba(239,68,68,.12);color:var(--kx-red);}
.icon-purple{background:rgba(168,85,247,.12);color:var(--kx-purple);}
.kx-stat-label{font-size:.7rem;color:var(--kx-muted);text-transform:uppercase;letter-spacing:.05em;}
.kx-stat-value{font-size:1.4rem;font-weight:700;color:#fff;line-height:1.1;}
.kx-search{background:var(--kx-card2);border:1px solid var(--kx-border);border-radius:8px;display:flex;align-items:center;padding:.45rem .75rem;gap:.5rem;}
.kx-search-input{background:transparent;border:none;outline:none;color:var(--kx-text);font-size:.83rem;flex:1;}
.kx-search-input::placeholder{color:var(--kx-muted);}
.kx-filter-grid{display:grid;grid-template-columns:minmax(200px,2fr) repeat(5,minmax(130px,1fr)) auto auto;gap:.65rem;align-items:end;padding:1rem 1.25rem;border-bottom:1px solid var(--kx-border)}
@media(max-width:1100px){.kx-filter-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:600px){.kx-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr));padding:.85rem}.kx-filter-grid .kx-filter-search{grid-column:1/-1}}
</style>
<div class="container-fluid py-3 px-3 px-md-4">
    <div class="kx-page-header">
        <div>
            <h4><i class="bi bi-bank me-2" style="color:var(--kx-blue)"></i>Deposit Review</h4>
            <small>Review NGN, bank, payment-gateway, manual and crypto deposits in one place</small>
        </div>
        <a class="btn-kx-outline" href="#depositFilters"><i class="bi bi-funnel"></i>Filters</a>
    </div>

    @if(session('success'))<div class="kx-alert-success"><i class="bi bi-check-circle-fill"></i>{{ session('success') }}</div>@endif
    @if(session('error'))<div class="kx-alert-error"><i class="bi bi-exclamation-circle-fill"></i>{{ session('error') }}</div>@endif
    @if($errors->any())<div class="kx-alert-error"><i class="bi bi-exclamation-circle-fill"></i><div>@foreach($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div></div>@endif

    <div class="kx-stat-row">
        <div class="kx-stat"><div class="kx-stat-icon icon-yellow"><i class="bi bi-hourglass-split"></i></div>
            <div><div class="kx-stat-label">Pending NGN</div><div class="kx-stat-value">{{ $depositStats['pending'] }}</div></div></div>
        <div class="kx-stat"><div class="kx-stat-icon icon-green"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="kx-stat-label">Approved NGN</div><div class="kx-stat-value">{{ $depositStats['approved'] }}</div></div></div>
        <div class="kx-stat"><div class="kx-stat-icon icon-blue"><i class="bi bi-cash-coin"></i></div>
            <div><div class="kx-stat-label">Approved NGN volume</div><div class="kx-stat-value" style="font-size:1rem">₦{{ number_format($depositStats['volume'],0) }}</div></div></div>
        <div class="kx-stat"><div class="kx-stat-icon icon-purple"><i class="bi bi-currency-bitcoin"></i></div>
            <div><div class="kx-stat-label">Open crypto deposits</div><div class="kx-stat-value">{{ $depositStats['crypto_open'] }}</div></div></div>
    </div>

    {{-- ── Deposit Fee Settings Panel ───────────────────────────────── --}}
    <div class="kx-panel" style="margin-bottom:1.25rem">
        <div class="kx-panel-header">
            <span class="kx-panel-title"><i class="bi bi-percent me-2" style="color:var(--kx-blue)"></i>Deposit Fee Settings</span>
            <span style="font-size:.72rem;color:var(--kx-muted)">Fee deducted from user's credited balance on deposit approval</span>
        </div>
        <div style="padding:1.1rem 1.25rem">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;align-items:end">
                <div>
                    <label class="kx-label">Fee Type</label>
                    <select id="dep_fee_type" class="kx-input" style="width:100%">
                        <option value="none"       {{ \App\Models\AdminSetting::getSetting('deposit_fee_type','none') === 'none'       ? 'selected':'' }}>No Fee</option>
                        <option value="flat"       {{ \App\Models\AdminSetting::getSetting('deposit_fee_type','none') === 'flat'       ? 'selected':'' }}>Flat (₦)</option>
                        <option value="percentage" {{ \App\Models\AdminSetting::getSetting('deposit_fee_type','none') === 'percentage' ? 'selected':'' }}>Percentage (%)</option>
                    </select>
                </div>
                <div>
                    <label class="kx-label">Fee Value</label>
                    <input type="number" id="dep_fee_value" class="kx-input" style="width:100%"
                        min="0" step="0.01"
                        placeholder="e.g. 100 or 1.5"
                        value="{{ \App\Models\AdminSetting::getSetting('deposit_fee_value','0') }}">
                </div>
                <div>
                    <button type="button" class="btn-kx-green" style="width:100%;justify-content:center" onclick="saveDepFee()">
                        <i class="bi bi-floppy me-1"></i> Save
                    </button>
                </div>
            </div>
            <div id="dep-fee-notice" style="display:none;margin-top:.75rem;font-size:.78rem;padding:.5rem .875rem;border-radius:7px;background:rgba(0,204,0,.08);border:1px solid rgba(0,204,0,.2);color:var(--kx-green)">
                <i class="bi bi-check-circle me-1"></i> Deposit fee saved.
            </div>
        </div>
    </div>

    <div class="kx-panel">
        <div class="kx-panel-header"><span class="kx-panel-title"><i class="bi bi-list-ul me-2"></i>All Deposits</span></div>
        <form id="depositFilters" class="kx-filter-grid" method="GET" action="{{ route('admin.deposits.index') }}">
            <div class="kx-filter-search"><label class="kx-label" for="filterQ">Search user, reference, asset</label><input id="filterQ" name="q" class="kx-input" style="width:100%" value="{{ $filters['q'] ?? '' }}" placeholder="Name, email, reference…"></div>
            <div><label class="kx-label" for="filterStatus">Status</label><select id="filterStatus" name="status" class="kx-input" style="width:100%"><option value="">All statuses</option>@foreach(['pending','approved','successful','completed','cancelled','awaiting_admin_review','failed','partially_paid','expired'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ str_replace('_',' ',ucfirst($status)) }}</option>@endforeach</select></div>
            <div><label class="kx-label" for="filterMethod">NGN method</label><select id="filterMethod" name="method" class="kx-input" style="width:100%"><option value="">All methods</option>@foreach($methods as $method)<option value="{{ $method }}" @selected(($filters['method'] ?? '') === $method)>{{ str_replace('_',' ',ucfirst($method)) }}</option>@endforeach</select></div>
            <div><label class="kx-label" for="filterAsset">Crypto asset</label><select id="filterAsset" name="asset" class="kx-input" style="width:100%"><option value="">All assets</option>@foreach($assets as $asset)<option value="{{ strtoupper($asset) }}" @selected(strtoupper((string)($filters['asset'] ?? '')) === strtoupper($asset))>{{ strtoupper($asset) }}</option>@endforeach</select></div>
            <div><label class="kx-label" for="filterFrom">From</label><input id="filterFrom" type="date" name="from" class="kx-input" style="width:100%" value="{{ $filters['from'] ?? '' }}"></div>
            <div><label class="kx-label" for="filterTo">To</label><input id="filterTo" type="date" name="to" class="kx-input" style="width:100%" value="{{ $filters['to'] ?? '' }}"></div>
            <button class="btn-kx-green" type="submit"><i class="bi bi-funnel-fill"></i>Apply</button><a class="btn-kx-outline" href="{{ route('admin.deposits.index') }}"><i class="bi bi-arrow-counterclockwise"></i>Reset</a>
        </form>
        <div class="kx-table-wrap">
            <table class="kx-table" id="dTable">
                <thead><tr>
                    <th>#ID</th><th>User</th><th>Amount</th><th>Destination</th>
                    <th>Date</th><th>Proof</th><th>Status</th><th>Note</th><th>Action</th>
                </tr></thead>
                <tbody>
                @forelse($deposits as $dep)
                @php
                    $gatewayMeta = [];
                    if (!empty($dep->gateway_response) && is_string($dep->gateway_response)) {
                        $decoded = json_decode($dep->gateway_response, true);
                        if (is_array($decoded)) {
                            $gatewayMeta = $decoded;
                        }
                    }
                @endphp
                <tr>
                    <td><span style="color:var(--kx-muted)">#{{ $dep->id }}</span></td>
                    <td><span style="font-weight:600">{{ $dep->user->name ?? 'N/A' }}</span><br>
                        <span style="font-size:.72rem;color:var(--kx-muted)">{{ $dep->user->email ?? '' }}</span></td>
                    <td><span style="font-weight:700;color:var(--kx-blue)">₦{{ number_format($dep->amount, 2) }}</span>
                        @if(($dep->fee_amount ?? 0) > 0)<br><span style="font-size:.7rem;color:var(--kx-muted)">-₦{{ number_format($dep->fee_amount, 2) }} fee</span>@endif
                    </td>
                    <td style="font-size:.78rem">
                        @if($dep->payment_method === 'crypto_transfer')
                            <strong>{{ $gatewayMeta['crypto_wallet_name'] ?? 'Crypto Wallet' }}</strong><br>
                            <span style="color:var(--kx-muted)">{{ $gatewayMeta['crypto_wallet_network'] ?? 'Network' }}</span><br>
                            <span style="font-family:monospace;color:var(--kx-muted)">{{ $gatewayMeta['crypto_wallet_address'] ?? 'N/A' }}</span>
                        @elseif($dep->companyAccount)
                            {{ $dep->companyAccount->bank_name }}<br>
                            <span style="font-family:monospace;color:var(--kx-muted)">{{ $dep->companyAccount->account_number }}</span>
                        @else
                            <span style="color:var(--kx-muted)">—</span>
                        @endif
                    </td>
                    <td style="font-size:.75rem;color:var(--kx-muted);white-space:nowrap">
                        <div>{{ optional($dep->created_at)->format('d M Y') }}</div>
                        <div style="font-size:.68rem;color:var(--kx-muted)">{{ optional($dep->created_at)->format('h:i A') }}</div>
                    </td>
                    <td>
                        @if($dep->proof_of_payment)
                            @php
                                $proofPath = ltrim((string) $dep->proof_of_payment, '/');
                                $proofUrl = preg_match('/^https?:\/\//i', $proofPath)
                                    ? $proofPath
                                    : route('storage.file', preg_replace('/^storage\//', '', $proofPath));
                            @endphp
                            <a href="{{ $proofUrl }}" target="_blank" class="btn-kx-edit" style="font-size:.72rem;padding:.25rem .55rem">
                                <i class="bi bi-file-image"></i> View
                            </a>
                        @else
                            <span style="color:var(--kx-muted);font-size:.75rem">None</span>
                        @endif
                    </td>
                    <td>
                        @if(in_array($dep->status, ['approved','successful','completed']))
                            <span class="kx-badge kx-badge-green">Approved</span>
                        @elseif($dep->status === 'pending')
                            <span class="kx-badge kx-badge-yellow">Pending</span>
                        @elseif($dep->status === 'cancelled')
                            <span class="kx-badge kx-badge-red">Cancelled</span>
                        @else
                            <span class="kx-badge kx-badge-gray">{{ $dep->status }}</span>
                        @endif
                    </td>
                    <td style="font-size:.75rem;color:var(--kx-muted)">{{ $dep->admin_note ?? '—' }}</td>
                    <td>
                        <form id="dep-form-{{ $dep->id }}" action="{{ route('admin.deposits.update.post', $dep) }}" method="POST">
                            @csrf
                            <div style="display:flex;gap:.4rem;align-items:center;flex-wrap:wrap">
                                <select name="status" id="dep-sel-{{ $dep->id }}" class="kx-input" style="width:110px;padding:.3rem .5rem!important;font-size:.75rem!important">
                                    <option value="approved"  {{ $dep->status === 'approved'  ? 'selected':'' }}>Approve</option>
                                    <option value="cancelled" {{ $dep->status === 'cancelled' ? 'selected':'' }}>Cancel</option>
                                </select>
                                <input type="text" name="admin_note" id="dep-note-{{ $dep->id }}" class="kx-input" style="width:120px" placeholder="Note…" value="{{ $dep->admin_note }}">
                                <button type="button"
                                    class="btn-kx-green"
                                    style="padding:.3rem .65rem;font-size:.72rem"
                                    onclick="openDepConfirm({{ $dep->id }},'{{ addslashes($dep->user->name ?? 'N/A') }}','{{ number_format($dep->amount, 2) }}','{{ addslashes($dep->payment_method ?? 'Bank Transfer') }}')"
                                    title="Review &amp; Save">
                                    <i class="bi bi-eye"></i> Review
                                </button>
                            </div>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" style="text-align:center;color:var(--kx-muted);padding:2.5rem">No deposits found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $deposits->links() }}</div>
    </div>
    <div class="kx-panel mt-4">
        <div class="kx-panel-header">
            <span class="kx-panel-title"><i class="bi bi-currency-bitcoin me-2" style="color:var(--kx-purple)"></i>Crypto deposits · all providers and statuses</span>
            <a class="btn-kx-outline" href="{{ route('admin.manual-crypto-deposits.index') }}"><i class="bi bi-box-arrow-up-right"></i>Open crypto activity</a>
        </div>
        <div class="kx-table-wrap">
            <table class="kx-table" id="cryptoDepositTable">
                <thead><tr><th>Deposit</th><th>User</th><th>Asset / network</th><th>Amount received</th><th>Provider / ID</th><th>Status</th><th>Created</th><th>Review</th></tr></thead>
                <tbody>
                @forelse($cryptoDeposits as $crypto)
                    @php($meta=$crypto->payment_data ?? [])
                    @php($network=strtoupper((string)data_get($meta,'deposit_input.network',data_get($meta,'provider_pay_currency',''))))
                    <tr>
                        <td><strong>#{{ $crypto->id }}</strong></td>
                        <td>{{ $crypto->user?->name ?? 'Unknown' }}<br><small style="color:var(--kx-muted)">{{ $crypto->user?->email }}</small></td>
                        <td><strong>{{ strtoupper($crypto->currency) }}</strong><br><small style="color:var(--kx-muted)">{{ $network ?: 'Network not recorded' }}</small></td>
                        <td>{{ $crypto->received_amount ? number_format((float)$crypto->received_amount,8).' '.strtoupper($crypto->currency) : '—' }}<br><small style="color:var(--kx-muted)">Expected {{ $crypto->expectedCryptoAmount() !== null ? number_format((float)$crypto->expectedCryptoAmount(),8).' '.strtoupper($crypto->currency) : 'awaiting provider quote' }}</small></td>
                        <td>{{ strtoupper((string)data_get($meta,'provider','crypto')) }}<br><small style="color:var(--kx-muted)">{{ data_get($meta,'provider_payment_id') ?: 'Payment ID unavailable' }}</small></td>
                        <td><span class="kx-badge {{ $crypto->status==='completed'?'kx-badge-green':(in_array($crypto->status,['pending','awaiting_admin_review'])?'kx-badge-yellow':($crypto->status==='failed'?'kx-badge-red':'kx-badge-gray')) }}">{{ str_replace('_',' ',ucfirst($crypto->status)) }}</span><br><small style="color:var(--kx-muted)">{{ str_replace('_',' ',(string)data_get($meta,'provider_status','')) }}</small></td>
                        <td>{{ optional($crypto->created_at)->format('d M Y, H:i') }}</td>
                        <td><button class="btn-kx-edit" type="button" data-bs-toggle="modal" data-bs-target="#editCryptoDeposit{{ $crypto->id }}"><i class="bi bi-pencil-square"></i>Edit details</button>@if(in_array($crypto->status,['pending','awaiting_admin_review']))<a class="btn-kx-outline mt-2" href="{{ route('admin.manual-crypto-deposits.index') }}"><i class="bi bi-eye"></i>Review queue</a>@elseif($crypto->status==='completed')<button class="btn btn-sm btn-outline-danger mt-2" type="button" data-bs-toggle="modal" data-bs-target="#reverseCryptoDeposit{{ $crypto->id }}"><i class="bi bi-arrow-counterclockwise"></i>Reverse credit</button>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;color:var(--kx-muted);padding:2rem">No crypto deposits recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $cryptoDeposits instanceof \Illuminate\Pagination\LengthAwarePaginator ? $cryptoDeposits->links() : '' }}</div>
    </div>

    @foreach($cryptoDeposits as $crypto)
        <div class="modal fade" id="editCryptoDeposit{{ $crypto->id }}" tabindex="-1" aria-labelledby="editCryptoDepositTitle{{ $crypto->id }}" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
                <form method="POST" action="{{ route('admin.deposits.crypto.update', $crypto) }}">
                    @csrf @method('PUT')
                    <div class="modal-header"><div><h2 class="modal-title fs-5" id="editCryptoDepositTitle{{ $crypto->id }}">Edit crypto deposit #{{ $crypto->id }}</h2><small class="text-secondary">{{ $crypto->user?->name ?? 'Unknown user' }} · {{ strtoupper($crypto->currency) }} · {{ ucfirst(str_replace('_',' ',$crypto->status)) }}</small></div><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body"><div class="alert alert-warning py-2 small">Editing a completed deposit adjusts the credited wallet by the received amount difference and writes a wallet ledger entry. If the user has already spent those funds, a balance reduction is blocked.</div>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="kx-label" for="invoiceUsd{{ $crypto->id }}">Invoice value (USD)</label><input class="form-control kx-input" id="invoiceUsd{{ $crypto->id }}" type="number" min="0.01" step="0.01" name="invoice_usd_amount" value="{{ number_format($crypto->invoiceUsdAmount(),2,'.','') }}" required></div>
                            <div class="col-md-6"><label class="kx-label" for="expectedCrypto{{ $crypto->id }}">Expected crypto ({{ strtoupper($crypto->currency) }})</label><input class="form-control kx-input" id="expectedCrypto{{ $crypto->id }}" type="number" min="0" step="0.00000001" name="expected_crypto_amount" value="{{ $crypto->expectedCryptoAmount() !== null ? number_format((float)$crypto->expectedCryptoAmount(),8,'.','') : '' }}" placeholder="Provider quote pending"></div>
                            <div class="col-md-6"><label class="kx-label" for="receivedCrypto{{ $crypto->id }}">Crypto received ({{ strtoupper($crypto->currency) }})</label><input class="form-control kx-input" id="receivedCrypto{{ $crypto->id }}" type="number" min="0" step="0.00000001" name="received_amount" value="{{ $crypto->received_amount !== null ? number_format((float)$crypto->received_amount,8,'.','') : '' }}" placeholder="0.00000000"></div>
                            <div class="col-md-6"><label class="kx-label" for="depositTx{{ $crypto->id }}">Transaction hash</label><input class="form-control kx-input" id="depositTx{{ $crypto->id }}" type="text" maxlength="180" name="transaction_hash" value="{{ $crypto->transaction_hash }}"></div>
                            <div class="col-12"><label class="kx-label" for="depositAddress{{ $crypto->id }}">Payment address</label><input class="form-control kx-input" id="depositAddress{{ $crypto->id }}" type="text" maxlength="255" name="payment_address" value="{{ $crypto->payment_address }}"></div>
                            <div class="col-12"><label class="kx-label" for="depositEditReason{{ $crypto->id }}">Reason for change</label><textarea class="form-control kx-input" id="depositEditReason{{ $crypto->id }}" name="reason" rows="2" minlength="3" maxlength="500" required placeholder="Explain why these deposit details need correction"></textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn-kx-outline" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn-kx-green"><i class="bi bi-check2-circle"></i>Save deposit details</button></div>
                </form>
            </div></div>
        </div>
        @if($crypto->status==='completed')
        <div class="modal fade" id="reverseCryptoDeposit{{ $crypto->id }}" tabindex="-1" aria-labelledby="reverseCryptoDepositTitle{{ $crypto->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <form method="POST" action="{{ route('admin.deposits.crypto.reverse', $crypto) }}">
                    @csrf
                    <div class="modal-header"><div><h2 class="modal-title fs-5" id="reverseCryptoDepositTitle{{ $crypto->id }}">Reverse crypto deposit #{{ $crypto->id }}</h2><small class="text-secondary">{{ $crypto->user?->name ?? 'Unknown user' }} · {{ strtoupper($crypto->currency) }}</small></div><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body"><div class="alert alert-warning small">This debits the credited amount from the user’s crypto or Naira wallet, marks the deposit reversed, and records the reason in the admin audit log. It will not proceed if the debit would make the wallet negative.</div><label class="kx-label" for="reverseReason{{ $crypto->id }}">Reason for reversal</label><textarea class="form-control kx-input" id="reverseReason{{ $crypto->id }}" name="reason" rows="3" minlength="5" maxlength="500" required placeholder="Explain the correction"></textarea></div>
                    <div class="modal-footer"><button type="button" class="btn-kx-outline" data-bs-dismiss="modal">Keep deposit</button><button type="submit" class="btn btn-danger"><i class="bi bi-arrow-counterclockwise me-1"></i>Reverse and debit wallet</button></div>
                </form>
            </div></div>
        </div>
        @endif
    @endforeach
</div>

{{-- Deposit Confirmation Modal --}}
<div class="modal fade" id="depConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="depm-title" style="font-size:.95rem;font-weight:700;color:#fff"></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                {{-- Amount highlight --}}
                <div style="background:var(--kx-card2);border:1px solid rgba(56,189,248,.3);border-radius:12px;padding:1rem 1.25rem;text-align:center;margin-bottom:1rem">
                    <div style="font-size:.72rem;color:var(--kx-muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.3rem">Deposit Amount</div>
                    <div id="depm-amount" style="font-size:1.6rem;font-weight:800;color:var(--kx-blue)">&#8212;</div>
                </div>
                {{-- Details --}}
                <div style="background:var(--kx-card2);border:1px solid var(--kx-border);border-radius:10px;padding:.875rem 1rem">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem">
                        <div><div style="font-size:.68rem;color:var(--kx-muted);text-transform:uppercase">User</div><div style="font-weight:700;color:#fff" id="depm-user"></div></div>
                        <div><div style="font-size:.68rem;color:var(--kx-muted);text-transform:uppercase">Method</div><div style="font-weight:600;color:#fff" id="depm-method"></div></div>
                        <div style="grid-column:1/-1"><div style="font-size:.68rem;color:var(--kx-muted);text-transform:uppercase">Action</div><div style="font-weight:700" id="depm-action"></div></div>
                    </div>
                </div>
                <p style="font-size:.8rem;color:var(--kx-muted);margin-top:.875rem;margin-bottom:0"><i class="bi bi-info-circle me-1"></i>This will update the deposit status. Ensure you have verified the payment proof before approving.</p>
            </div>
            <div class="modal-footer" style="justify-content:flex-end;gap:.5rem">
                <button type="button" class="btn-kx-outline" data-bs-dismiss="modal">Go Back</button>
                <button type="button" id="depm-confirm-btn" class="btn-kx-green"><i class="bi bi-check-circle me-1"></i>Confirm</button>
            </div>
        </div>
    </div>
</div>

<script>
let _depPendingId = null;

// ── Deposit Fee Save ─────────────────────────────────────────────
function saveDepFee() {
    const feeUrl = '{{ route('admin.settings.fee-settings') }}';
    const csrf   = '{{ csrf_token() }}';
    const typeEl  = document.getElementById('dep_fee_type');
    const valueEl = document.getElementById('dep_fee_value');

    const saveOne = (key, value) => fetch(feeUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ key, value })
    }).then(r => r.json());

    Promise.all([
        saveOne('deposit_fee_type', typeEl.value),
        saveOne('deposit_fee_value', valueEl.value)
    ]).then(() => {
        const n = document.getElementById('dep-fee-notice');
        if (n) { n.style.display = 'block'; setTimeout(() => n.style.display = 'none', 2500); }
    }).catch(e => console.error('Fee save error', e));
}

function openDepConfirm(id, user, amount, method) {
    _depPendingId = id;
    const sel    = document.getElementById('dep-sel-' + id);
    const action = sel ? sel.value : 'approved';
    const isApprove = action === 'approved' || action === 'approve';

    document.getElementById('depm-title').innerHTML =
        isApprove
        ? '<i class="bi bi-bank me-2" style="color:var(--kx-blue)"></i>Approve Deposit'
        : '<i class="bi bi-x-circle me-2" style="color:#ef4444"></i>Cancel Deposit';
    document.getElementById('depm-amount').textContent  = '\u20a6' + amount;
    document.getElementById('depm-user').textContent    = user;
    document.getElementById('depm-method').textContent  = method;
    const actionEl = document.getElementById('depm-action');
    if(isApprove) {
        actionEl.style.color = '#00cc00';
        actionEl.textContent = 'Approve — Credit user wallet with \u20a6' + amount;
    } else {
        actionEl.style.color = '#ef4444';
        actionEl.textContent = 'Cancel — Deposit will be marked cancelled';
    }
    const btn = document.getElementById('depm-confirm-btn');
    btn.style.background = isApprove ? '#00cc00' : '#ef4444';
    btn.style.color = isApprove ? '#000' : '#fff';
    new bootstrap.Modal(document.getElementById('depConfirmModal')).show();
}

document.getElementById('depm-confirm-btn').addEventListener('click', function() {
    if(_depPendingId !== null) {
        bootstrap.Modal.getInstance(document.getElementById('depConfirmModal'))?.hide();
        setTimeout(() => document.getElementById('dep-form-' + _depPendingId)?.submit(), 180);
    }
});

</script>
@endsection
