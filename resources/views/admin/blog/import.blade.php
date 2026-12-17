@extends('adminlayout')

@push('styles')
<style>
.blog-import-page { max-width: 1040px; margin-inline:auto; }
.blog-import-hero { padding: clamp(1.1rem,3vw,1.8rem); border:1px solid rgba(44,177,83,.18); border-radius:22px; background:linear-gradient(130deg,rgba(41,177,78,.11),rgba(10,20,14,.03) 60%); }
.blog-import-step { height:100%; padding:1rem; border:1px solid rgba(128,150,134,.2); border-radius:16px; background:var(--bs-body-bg,#fff); }
.blog-pack-card { height:100%; padding:1rem; border:1px solid rgba(128,150,134,.22); border-radius:17px; transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease; }
.blog-pack-card:hover { transform:translateY(-2px); border-color:rgba(40,170,78,.5); box-shadow:0 10px 28px rgba(10,40,20,.08); }
.blog-pack-name { overflow-wrap:anywhere; }
.blog-import-article { border:0; border-bottom:1px solid rgba(128,150,134,.16); }
.blog-import-article:last-child { border-bottom:0; }
@media(max-width:575.98px) { .blog-import-page .btn { width:100%; } .blog-import-page .blog-import-article { padding:1rem!important; } }
</style>
@endpush

@section('content')
@php($availablePacks = $availablePacks ?? [])
<main class="blog-import-page container-fluid py-2">
    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
        <a href="{{ route('admin.blog.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i>Blog posts
        </a>
        <span class="small text-muted">Admin · Blog tools</span>
    </div>

    <section class="blog-import-hero mb-4">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
            <div>
                <span class="badge rounded-pill text-bg-success mb-2">DRAFT IMPORT</span>
                <h1 class="h3 fw-bold mb-2">Bring in article drafts</h1>
                <p class="text-muted mb-0">The importer scans the project’s blog-drafts folder and previews Markdown packs before adding posts to your editor.</p>
            </div>
            <div class="d-flex align-items-center gap-2 rounded-4 px-3 py-2 bg-body border">
                <i class="bi bi-shield-check text-success fs-5"></i>
                <span class="small fw-semibold">Imports stay unpublished</span>
            </div>
        </div>
        <div class="row g-3 mt-2">
            <div class="col-md-4"><div class="blog-import-step"><span class="small text-success fw-bold">01 · SELECT</span><div class="fw-semibold mt-1">Choose a detected pack</div><small class="text-muted">Or upload a Markdown file.</small></div></div>
            <div class="col-md-4"><div class="blog-import-step"><span class="small text-success fw-bold">02 · REVIEW</span><div class="fw-semibold mt-1">Check titles and excerpts</div><small class="text-muted">Existing titles are flagged.</small></div></div>
            <div class="col-md-4"><div class="blog-import-step"><span class="small text-success fw-bold">03 · IMPORT</span><div class="fw-semibold mt-1">Add new drafts</div><small class="text-muted">Edit and add cover art before publishing.</small></div></div>
        </div>
    </section>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Could not preview this pack.</strong>
            <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if(!empty($previewed))
        <section class="card border-0 shadow-sm mb-4">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3 border-bottom">
                <div>
                    <span class="small text-muted">PREVIEWING</span>
                    <h2 class="h5 fw-bold mb-1">{{ $sourceLabel }}</h2>
                    <p class="small text-muted mb-0">{{ count($articles) }} article draft(s) found · check each title before importing.</p>
                </div>
                <a href="{{ route('admin.blog.import') }}" class="btn btn-outline-secondary">Choose another pack</a>
            </div>
            <div class="alert alert-info rounded-0 mb-0 border-0 d-flex gap-2 align-items-start">
                <i class="bi bi-info-circle mt-1"></i>
                <div>New posts will be saved as drafts. Titles already in your blog will be skipped. You can generate up to two topic-matched cover images per import at low quality using the OpenAI key saved in Admin Settings → AI. Image API usage is billed separately from ChatGPT.</div>
            </div>
            <form method="POST" action="{{ route('admin.blog.import.save') }}">
            @csrf
            <div class="list-group list-group-flush">
                @foreach($articles as $articleIndex => $article)
                    <article class="blog-import-article list-group-item p-3 p-md-4">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge text-bg-secondary">{{ $article['category'] }}</span>
                            @if($article['exists'])
                                <span class="badge text-bg-warning">{{ !empty($article['duplicateInPack']) ? 'Repeated in this pack · will skip' : 'Already in blog · will skip' }}</span>
                            @else
                                <span class="badge text-bg-success">Ready as draft</span>
                            @endif
                        </div>
                        <h3 class="h6 fw-bold mb-2">{{ $article['title'] }}</h3>
                        <p class="text-muted mb-0">{{ $article['excerpt'] }}</p>
                        @unless($article['exists'])
                            <label class="form-check mt-3 mb-0">
                                <input class="form-check-input" type="checkbox" name="generate_cover_indices[]" value="{{ $articleIndex }}" @disabled(empty($openAiImageKeyConfigured))>
                                <span class="form-check-label small">Generate a low-quality GPT cover image for this article</span>
                            </label>
                        @endunless
                    </article>
                @endforeach
            </div>
            <div class="card-body d-flex flex-wrap gap-2 justify-content-between border-top">
                <a href="{{ route('admin.blog.index') }}" class="btn btn-outline-secondary">Back to posts</a>
                <button type="submit" class="btn btn-success" @disabled($newCount === 0)><i class="bi bi-file-earmark-check me-1"></i>Import {{ $newCount }} new draft(s)</button>
            </div>
            </form>
        </section>
    @else
        <section class="mb-4">
            <div class="d-flex align-items-end justify-content-between gap-2 mb-3">
                <div><h2 class="h5 fw-bold mb-1">Detected draft packs</h2><p class="small text-muted mb-0">Markdown files found in <code>docs/blog-drafts</code>.</p></div>
                <span class="badge rounded-pill text-bg-light border text-dark">{{ count($availablePacks) }} found</span>
            </div>
            @if(count($availablePacks))
                <div class="row g-3">
                    @foreach($availablePacks as $pack)
                        <div class="col-md-6">
                            <div class="blog-pack-card bg-body">
                                <div class="d-flex gap-3 align-items-start">
                                    <div class="rounded-3 bg-success-subtle text-success p-3"><i class="bi bi-file-earmark-text fs-4"></i></div>
                                    <div class="flex-grow-1 min-w-0">
                                        <h3 class="blog-pack-name h6 fw-bold mb-1">{{ $pack['name'] }}</h3>
                                        <p class="small text-muted mb-3">{{ number_format($pack['bytes'] / 1024, 1) }} KB · updated {{ \Illuminate\Support\Carbon::createFromTimestamp($pack['modified'])->format('M j, Y') }}</p>
                                        <form method="POST" action="{{ route('admin.blog.import.preview') }}">
                                            @csrf
                                            <input type="hidden" name="draft_file" value="{{ $pack['name'] }}">
                                            <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-eye me-1"></i>Preview this pack</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="border rounded-4 p-4 text-center text-muted bg-body"><i class="bi bi-folder2-open fs-2 d-block mb-2"></i>No Markdown packs found in the project folder.</div>
            @endif
        </section>

        <section class="card border-0 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <h2 class="h5 fw-bold mb-1">Upload a different pack</h2>
                <p class="small text-muted">Markdown or text file · maximum 256 KB.</p>
                <form method="POST" action="{{ route('admin.blog.import.preview') }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                    @csrf
                    <div class="col-md-8"><label for="draft-pack" class="form-label fw-semibold">Draft pack file</label><input id="draft-pack" name="draft_pack" type="file" class="form-control" accept=".md,.markdown,.txt,text/markdown,text/plain" required></div>
                    <div class="col-md-4"><button type="submit" class="btn btn-outline-success w-100"><i class="bi bi-upload me-1"></i>Preview uploaded pack</button></div>
                </form>
            </div>
        </section>
    @endif
</main>
@endsection
