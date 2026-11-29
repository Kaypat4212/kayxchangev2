@extends('adminnavlayout')
@section('title', 'Page studio')
@section('content')
<style>
.ps-wrap{max-width:1320px;margin:0 auto;padding:28px 14px 70px;color:#e7edf4}.ps-hero,.ps-card{border:1px solid rgba(255,255,255,.1);border-radius:18px;background:#121a22}.ps-hero{padding:24px;margin-bottom:18px;background:linear-gradient(130deg,#101b24,#12251a)}.ps-hero h1{color:#fff;font-weight:850}.ps-muted{color:#9aabba}.ps-card{padding:18px;margin-bottom:14px}.ps-card h2{color:#f3f8f4}.ps-input{background:#0a1218;color:#eef8f0;border-color:rgba(255,255,255,.15)}.ps-input:focus{background:#0a1218;color:#fff}.ps-card summary{cursor:pointer;list-style:none}.ps-card summary::-webkit-details-marker{display:none}body.light-mode .ps-wrap{color:#203328}body.light-mode .ps-hero,body.light-mode .ps-card{background:#fff;border-color:#dce9df}body.light-mode .ps-hero h1,body.light-mode .ps-card h2{color:#193322}body.light-mode .ps-muted{color:#617267}body.light-mode .ps-input,body.light-mode .ps-input:focus{background:#fff;color:#203328;border-color:#cddbd0}
</style>
<main class="ps-wrap">
    <header class="ps-hero"><div class="text-success small fw-bold text-uppercase">Safe page copy controls</div><h1 class="h2 mt-2 mb-2">Site Page Studio</h1><p class="ps-muted mb-0">Edit a page headline, intro, supplemental copy, and SEO text. The copy block is plain text and escaped before display; this editor cannot change templates, run PHP, or edit payment logic. Homepage and About full section fields remain in Site Content.</p></header>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @foreach($pages as $pageKey => [$label,$path])
        @php($copy = $copies->get($pageKey))
        <details class="ps-card">
            <summary class="d-flex justify-content-between align-items-center gap-3"><span><h2 class="h5 fw-bold mb-1">{{ $label }}</h2><span class="ps-muted small">{{ $path }} · {{ $copy?->updated_at ? 'Updated '.$copy->updated_at->diffForHumans() : 'Using page defaults' }}</span></span><span class="btn btn-sm btn-outline-success">Edit page</span></summary>
            <form method="POST" action="{{ route('admin.pages.update',$pageKey) }}" class="row g-3 mt-1">
                @csrf @method('PUT')
                <div class="col-md-6"><label class="form-label" for="seo-title-{{ $pageKey }}">SEO title</label><input class="form-control ps-input" id="seo-title-{{ $pageKey }}" name="seo_title" maxlength="100" value="{{ old('seo_title',$copy?->seo_title) }}"></div>
                <div class="col-md-6"><label class="form-label" for="seo-desc-{{ $pageKey }}">SEO description</label><input class="form-control ps-input" id="seo-desc-{{ $pageKey }}" name="seo_description" maxlength="180" value="{{ old('seo_description',$copy?->seo_description) }}"></div>
                <div class="col-md-6"><label class="form-label" for="headline-{{ $pageKey }}">Page headline</label><input class="form-control ps-input" id="headline-{{ $pageKey }}" name="headline" maxlength="160" value="{{ old('headline',$copy?->headline) }}"></div>
                <div class="col-md-6"><label class="form-label" for="intro-{{ $pageKey }}">Intro line</label><input class="form-control ps-input" id="intro-{{ $pageKey }}" name="intro" maxlength="300" value="{{ old('intro',$copy?->intro) }}"></div>
                <div class="col-12"><label class="form-label" for="body-{{ $pageKey }}">Additional page copy</label><textarea class="form-control ps-input" id="body-{{ $pageKey }}" name="body" rows="4" maxlength="10000">{{ old('body',$copy?->body) }}</textarea><div class="ps-muted small mt-1">Plain text only. Use blank fields to hide this additional copy. It will appear above the page content.</div></div>
                <div class="col-12"><button class="btn btn-success fw-bold">Save {{ $label }} copy</button></div>
            </form>
        </details>
    @endforeach
</main>
@endsection
