@extends('adminlayout')

@push('styles')
<style>
.nav-manager{max-width:1180px;margin-inline:auto;padding:clamp(.5rem,2vw,1.25rem)}
.nav-manager-head,.nav-link-card{background:var(--kx-admin-surface,#fff);border:1px solid rgba(120,135,150,.22);border-radius:16px;padding:clamp(1rem,2.5vw,1.5rem);box-shadow:0 8px 24px rgba(15,23,42,.06)}
.nav-manager-head h1{font-size:clamp(1.25rem,4vw,1.8rem);line-height:1.2;overflow-wrap:anywhere}
.nav-link-card{margin-top:1rem;min-width:0}
.nav-link-card .form-control,.nav-link-card .form-select{min-width:0;max-width:100%}
.nav-link-top{display:flex;align-items:center;justify-content:space-between;gap:.8rem;min-width:0}
.nav-link-preview{display:flex;align-items:center;gap:.55rem;min-width:0;overflow-wrap:anywhere}
.nav-link-preview .label{font-weight:700;overflow-wrap:anywhere}
.nav-manager .form-label{font-size:.82rem;font-weight:650}
@media(max-width:575.98px){.nav-manager-head,.nav-link-card{border-radius:12px}.nav-link-top{align-items:flex-start;flex-direction:column}.nav-manager .btn{min-height:40px}.nav-manager .row{--bs-gutter-x:.65rem}}
body.dark-mode .nav-manager-head,body.dark-mode .nav-link-card{background:#1f2937;color:#f9fafb;border-color:#374151}
</style>
@endpush

@section('content')
<main class="nav-manager">
    <header class="nav-manager-head">
        <div class="d-flex align-items-start gap-3">
            <span class="rounded-3 d-grid place-items-center flex-shrink-0" style="width:46px;height:46px;background:rgba(25,135,84,.12);color:#198754;font-size:1.25rem"><i class="bi bi-list-ul"></i></span>
            <div class="min-w-0">
                <h1 class="mb-1 fw-bold">Navigation links</h1>
                <p class="text-secondary mb-0">Add and arrange links shown in the site navigation. They appear in the mobile menu too. Use a page path like <code>/blog</code> or an HTTPS link.</p>
            </div>
        </div>
    </header>

    @if(session('success'))<div class="alert alert-success mt-3 mb-0">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger mt-3 mb-0"><strong>Could not save this link.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <section class="nav-link-card" aria-labelledby="add-nav-link-title">
        <h2 id="add-nav-link-title" class="h5 fw-bold mb-3">Add a link</h2>
        <form method="POST" action="{{ route('admin.navigation.store') }}">
            @csrf
            @include('admin.navigation._fields', ['prefix' => 'new', 'values' => ['label' => '', 'url' => '', 'icon' => 'bi bi-link-45deg', 'audience' => 'all', 'sort_order' => $links->count(), 'is_active' => true]])
            <button type="submit" class="btn btn-success mt-3"><i class="bi bi-plus-lg me-1"></i>Add to navigation</button>
        </form>
    </section>

    <section class="mt-4" aria-labelledby="existing-nav-links-title">
        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2">
            <h2 id="existing-nav-links-title" class="h5 fw-bold mb-0">Current links</h2>
            <span class="badge rounded-pill text-bg-secondary">{{ $links->count() }} total</span>
        </div>
        @forelse($links as $link)
            <article class="nav-link-card" aria-label="Edit {{ $link->label }}">
                <div class="nav-link-top mb-3">
                    <div class="nav-link-preview">
                        <i class="{{ $link->icon }} text-success" aria-hidden="true"></i>
                        <span class="label">{{ $link->label }}</span>
                        <span class="badge {{ $link->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $link->is_active ? 'Visible' : 'Hidden' }}</span>
                    </div>
                    <a class="small text-break" href="{{ $link->url }}" @if(preg_match('/^https?:\/\//i', $link->url)) target="_blank" rel="noopener noreferrer" @endif>{{ $link->url }}</a>
                </div>
                <form method="POST" action="{{ route('admin.navigation.update', $link) }}">
                    @csrf @method('PUT')
                    @include('admin.navigation._fields', ['prefix' => 'link-'.$link->id, 'values' => $link])
                    <div class="d-flex gap-2 flex-wrap mt-3">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-floppy me-1"></i>Save changes</button>
                        <button type="submit" form="delete-nav-link-{{ $link->id }}" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete</button>
                    </div>
                </form>
                <form id="delete-nav-link-{{ $link->id }}" method="POST" action="{{ route('admin.navigation.destroy', $link) }}" onsubmit="return confirm('Delete this navigation link?')">
                    @csrf @method('DELETE')
                </form>
            </article>
        @empty
            <div class="nav-link-card text-secondary">No custom links yet. Add one above.</div>
        @endforelse
    </section>
</main>
@endsection
