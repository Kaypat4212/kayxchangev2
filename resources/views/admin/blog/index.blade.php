@extends('adminlayout')

@push('styles')
<style>
.blog-admin-header { min-width:0; gap:1rem; }
.blog-admin-header > div { min-width:0; }
.blog-admin-header h2 { font-size:clamp(1.15rem, 3vw, 1.65rem); line-height:1.2; overflow-wrap:anywhere; }
.blog-admin-header small { display:block; line-height:1.45; }
.blog-title-cell { min-width:180px; max-width:480px; overflow-wrap:anywhere; }
.blog-title-cell small { display:block; overflow-wrap:anywhere; }
.blog-admin-table td, .blog-admin-table th { vertical-align:middle; }
.blog-admin-actions { display:flex; flex-wrap:wrap; gap:.3rem; min-width:112px; }
.blog-admin-actions form { margin:0; }
@media(max-width:575.98px) {
    .blog-admin-header { align-items:flex-start !important; flex-direction:column; }
    .blog-admin-header .blog-header-actions { width:100%; }
    .blog-admin-header .blog-header-actions .btn { flex:1 1 auto; }
    .blog-admin-header h2 { font-size:1.2rem; }
    .blog-admin-table { min-width:620px; }
    .blog-admin-table th, .blog-admin-table td { padding:.55rem .5rem; font-size:.78rem; }
    .blog-title-cell { min-width:170px; }
    .blog-admin-actions .btn { min-width:34px; }
}
</style>
@endpush

@section('content')
<div class="admin-page-header blog-admin-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0"><i class="bi bi-journal-richtext me-2 text-warning"></i>Blog Posts</h2>
        <small class="text-muted">Manage educational articles for your users</small>
    </div>
    <div class="blog-header-actions d-flex flex-wrap gap-2">
        <a href="{{ route('admin.blog.import') }}" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-arrow-up me-1"></i>Import drafts
        </a>
        <a href="{{ route('admin.blog.create') }}" class="btn btn-success">
            <i class="bi bi-plus-lg me-1"></i>New Post
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        @if($posts->count())
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle blog-admin-table">
                <thead class="table-dark">
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Published</th>
                        <th style="width:170px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($posts as $post)
                    <tr>
                        <td class="blog-title-cell">
                            <div class="fw-semibold">{{ $post->title }}</div>
                            @if($post->excerpt)
                                <small class="text-muted" style="font-size:.76rem;">{{ Str::limit($post->excerpt, 80) }}</small>
                            @endif
                        </td>
                        <td><span class="badge bg-secondary">{{ $post->category }}</span></td>
                        <td>
                            @if($post->is_published)
                                <span class="badge bg-success">Published</span>
                            @else
                                <span class="badge bg-warning text-dark">Draft</span>
                            @endif
                        </td>
                        <td style="font-size:.82rem;white-space:nowrap;">
                            {{ $post->published_at ? $post->published_at->format('M d, Y') : '—' }}
                        </td>
                        <td>
                            <div class="blog-admin-actions">
                                <a href="{{ url('/blog/'.$post->slug) }}" target="_blank"
                                   class="btn btn-sm btn-outline-info" title="View">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('admin.blog.edit', $post) }}"
                                   class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" action="{{ route('admin.blog.toggle', $post) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-{{ $post->is_published ? 'warning' : 'success' }}"
                                            title="{{ $post->is_published ? 'Unpublish' : 'Publish' }}">
                                        <i class="bi bi-{{ $post->is_published ? 'eye-slash' : 'check-circle' }}"></i>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.blog.destroy', $post) }}"
                                      onsubmit="return confirm('Delete this post permanently?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $posts->links() }}</div>
        @else
            <div class="text-center text-muted py-5">
                <i class="bi bi-journal-x fs-1 d-block mb-2 opacity-25"></i>
                No posts yet. <a href="{{ route('admin.blog.create') }}">Create your first post</a>.
            </div>
        @endif
    </div>
</div>
@endsection
