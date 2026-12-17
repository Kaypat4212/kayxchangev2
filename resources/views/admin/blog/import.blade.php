@extends('adminlayout')

@section('content')
<div class="container-fluid py-2" style="max-width:980px">
    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
        <a href="{{ route('admin.blog.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i>Blog posts
        </a>
        <div>
            <h1 class="h4 mb-1">Import article drafts</h1>
            <p class="text-muted mb-0">Upload a Markdown pack, preview the articles, then add them to the editor as unpublished drafts.</p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Could not import this file.</strong>
            <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if(!empty($previewed))
        <div class="alert alert-info d-flex gap-2 align-items-start">
            <i class="bi bi-info-circle mt-1"></i>
            <div>Review the titles and excerpts below. New articles will be saved as drafts. Existing titles are marked and will be skipped. Cover images are not included; add them from each post’s edit page.</div>
        </div>
    @endif

    @if(empty($previewed))
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.blog.import.preview') }}" enctype="multipart/form-data">
                    @csrf
                    <label for="draft-pack" class="form-label fw-semibold">Draft pack file</label>
                    <input id="draft-pack" name="draft_pack" type="file" class="form-control" accept=".md,.markdown,.txt,text/markdown,text/plain" required>
                    <div class="form-text">Markdown or text · maximum 256 KB. The pack should use numbered article headings and include SEO title, excerpt and draft sections.</div>
                    <button type="submit" class="btn btn-success mt-3"><i class="bi bi-eye me-1"></i>Preview drafts</button>
                </form>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="list-group list-group-flush">
                @foreach($articles as $article)
                    <div class="list-group-item p-3 p-md-4">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge text-bg-secondary">{{ $article['category'] }}</span>
                            @if($article['exists'])
                                <span class="badge text-bg-warning">Already in blog · will skip</span>
                            @else
                                <span class="badge text-bg-success">New draft</span>
                            @endif
                        </div>
                        <h2 class="h6 fw-bold mb-2">{{ $article['title'] }}</h2>
                        <p class="text-muted mb-0">{{ $article['excerpt'] }}</p>
                    </div>
                @endforeach
            </div>
            <div class="card-body d-flex flex-wrap gap-2 justify-content-between border-top">
                <a href="{{ route('admin.blog.import') }}" class="btn btn-outline-secondary">Choose another file</a>
                <form method="POST" action="{{ route('admin.blog.import.save') }}">
                    @csrf
                    <button type="submit" class="btn btn-success"><i class="bi bi-file-earmark-check me-1"></i>Import {{ count($articles) }} draft(s)</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
