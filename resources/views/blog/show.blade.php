@extends('selllayout')

@section('seo_title', $post->title.' | KayXchange Blog')
@section('seo_description', $post->excerpt ?: \Illuminate\Support\Str::limit(trim(strip_tags($post->content)), 155))

@push('seo')
    <link rel="canonical" href="{{ url('/blog/'.$post->slug) }}">
    <meta name="robots" content="index,follow,max-image-preview:large">
    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $post->title }}">
    <meta property="og:description" content="{{ $post->excerpt ?: \Illuminate\Support\Str::limit(trim(strip_tags($post->content)), 155) }}">
    <meta property="og:url" content="{{ url('/blog/'.$post->slug) }}">
    @if($post->cover_image)
        <meta property="og:image" content="{{ (str_starts_with($post->cover_image, 'http://') || str_starts_with($post->cover_image, 'https://')) ? $post->cover_image : asset('storage/'.$post->cover_image) }}">
    @endif
    @php
        $articleSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $post->title,
        'description' => $post->excerpt ?: \Illuminate\Support\Str::limit(trim(strip_tags($post->content)), 155),
        'datePublished' => $post->published_at?->toIso8601String(),
        'dateModified' => $post->updated_at?->toIso8601String(),
        'mainEntityOfPage' => url('/blog/'.$post->slug),
        'image' => $post->cover_image ? ((str_starts_with($post->cover_image, 'http://') || str_starts_with($post->cover_image, 'https://')) ? $post->cover_image : asset('storage/'.$post->cover_image)) : null,
        'publisher' => ['@type' => 'Organization', 'name' => 'KayXchange', 'url' => url('/')],
        ];
    @endphp
    <script type="application/ld+json">@json($articleSchema)</script>
@endpush

@push('styles')
<style>
:root {
    --blog-green: #00cc00;
    --blog-dark: #070d07;
    --blog-card: #0f1a0f;
    --blog-card2: #162016;
    --blog-border: rgba(0,204,0,0.12);
    --blog-muted: #7a9a7a;
    --blog-text: #e0ece0;
}

.bls-breadcrumb { font-size: .78rem; color: var(--blog-muted); margin-bottom: 1.5rem; }
.bls-breadcrumb a { color: var(--blog-green); text-decoration: none; }
.bls-breadcrumb a:hover { text-decoration: underline; }

.bls-cover {
    width: 100%;
    max-height: 300px;
    object-fit: cover;
    border-radius: 16px;
    margin-bottom: 1.5rem;
    border: 1px solid var(--blog-border);
}
.bls-cover-placeholder {
    width: 100%;
    height: 200px;
    border-radius: 16px;
    background: linear-gradient(135deg, #0a1f0a, #0d2a12);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 4rem;
    color: rgba(0,204,0,.2);
    margin-bottom: 1.5rem;
    border: 1px solid var(--blog-border);
}

.bls-cat {
    display: inline-block;
    font-size: .72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: var(--blog-green);
    background: rgba(0,204,0,.1);
    border-radius: 4px;
    padding: .2rem .6rem;
    margin-bottom: .75rem;
}
.bls-title { font-size: 1.7rem; font-weight: 800; color: #fff; line-height: 1.3; margin-bottom: .75rem; }
.bls-meta { display: flex; gap: 1rem; font-size: .78rem; color: var(--blog-muted); margin-bottom: 1.75rem; flex-wrap: wrap; }
.bls-meta span { display: flex; align-items: center; gap: .3rem; }

/* Article body */
.bls-body {
    font-size: .93rem;
    line-height: 1.8;
    color: var(--blog-text);
}
.bls-body h2, .bls-body h3 { color: #fff; margin-top: 1.75rem; margin-bottom: .6rem; }
.bls-body h2 { font-size: 1.25rem; border-left: 3px solid var(--blog-green); padding-left: .75rem; }
.bls-body h3 { font-size: 1.05rem; color: var(--blog-green); }
.bls-body p  { margin-bottom: 1rem; }
.bls-body ul, .bls-body ol { padding-left: 1.4rem; margin-bottom: 1rem; }
.bls-body li { margin-bottom: .35rem; }
.bls-body blockquote {
    border-left: 3px solid var(--blog-green);
    background: rgba(0,204,0,.05);
    padding: .75rem 1rem;
    border-radius: 0 8px 8px 0;
    color: var(--blog-muted);
    font-style: italic;
    margin: 1rem 0;
}
.bls-body code {
    background: rgba(255,255,255,.07);
    border-radius: 4px;
    padding: .1rem .4rem;
    font-size: .85em;
    color: #a8f0a8;
}
.bls-body strong { color: #fff; }
.bls-body a { color: var(--blog-green); }

/* Divider */
.bls-divider { border-top: 1px solid var(--blog-border); margin: 2rem 0; }
.bls-community-card { display:flex;align-items:center;gap:14px;padding:16px;border:1px solid rgba(0,204,0,.2);border-radius:16px;background:linear-gradient(120deg,rgba(0,204,0,.09),rgba(255,255,255,.025)); }
.bls-community-icon { width:44px;height:44px;display:grid;place-items:center;flex:0 0 44px;border-radius:14px;background:rgba(0,204,0,.12);color:#55e675;font-size:1.2rem; }
.bls-community-copy { display:grid;gap:3px;flex:1;min-width:0; }
.bls-community-copy strong { color:#f3fff5;font-size:.9rem; }
.bls-community-copy span { color:var(--blog-muted);font-size:.76rem;line-height:1.5; }
.bls-community-button { display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:nowrap;padding:10px 14px;border:1px solid rgba(0,204,0,.28);border-radius:11px;background:#00b935;color:#061107;text-decoration:none;font-size:.75rem;font-weight:700;transition:transform .18s,box-shadow .18s; }
.bls-community-button:hover { transform:translateY(-1px);box-shadow:0 8px 24px rgba(0,204,0,.18);color:#061107; }

/* Related posts */
.bls-related-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem; margin-top: 1rem; }
.bls-rel-card {
    background: var(--blog-card);
    border: 1px solid var(--blog-border);
    border-radius: 12px;
    padding: 1rem;
    text-decoration: none !important;
    color: inherit;
    transition: border-color .2s;
}
.bls-rel-card:hover { border-color: rgba(0,204,0,.3); }
.bls-rel-cat { font-size: .68rem; font-weight: 700; color: var(--blog-green); text-transform: uppercase; letter-spacing: .05em; margin-bottom: .4rem; }
.bls-rel-title { font-size: .85rem; font-weight: 600; color: #fff; line-height: 1.4; }
.bls-rel-date { font-size: .72rem; color: var(--blog-muted); margin-top: .5rem; }

@media(max-width:600px) { .bls-title { font-size: 1.3rem; }.bls-community-card{align-items:flex-start;flex-wrap:wrap}.bls-community-copy{flex-basis:calc(100% - 60px)}.bls-community-button{width:100%} }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 pb-5">
<div class="row justify-content-center">
<div class="col-xl-8 col-lg-9">

    <div class="bls-breadcrumb">
        <a href="{{ url('/blog') }}"><i class="bi bi-journal-richtext me-1"></i>Blog</a>
        <span class="mx-1">/</span>
        <span>{{ $post->category }}</span>
    </div>

    @if($post->cover_image)
        <img src="{{ (str_starts_with($post->cover_image, 'http://') || str_starts_with($post->cover_image, 'https://')) ? $post->cover_image : asset('storage/'.$post->cover_image) }}" alt="{{ $post->title }}" class="bls-cover">
    @else
        <div class="bls-cover-placeholder"><i class="bi bi-journal-text"></i></div>
    @endif

    <span class="bls-cat">{{ $post->category }}</span>
    <h1 class="bls-title">{{ $post->title }}</h1>

    <div class="bls-meta">
        <span><i class="bi bi-calendar3"></i>{{ $post->published_at?->format('F d, Y') }}</span>
        <span><i class="bi bi-clock"></i>{{ $post->readingTime() }} min read</span>
    </div>

    <div class="bls-body">
        {!! $post->content !!}
    </div>

    <div class="bls-divider"></div>

    <section class="bls-community-card">
        <div class="bls-community-icon"><i class="bi bi-chat-square-heart"></i></div>
        <div class="bls-community-copy">
            <strong>Continue the conversation</strong>
            <span>Share a thoughtful take or ask the KayXchange community about this article.</span>
        </div>
        @auth
            <a class="bls-community-button" href="{{ route('forum.create', ['blog' => $post->slug]) }}"><i class="bi bi-chat-dots-fill"></i>Discuss this article</a>
        @else
            <a class="bls-community-button" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right"></i>Sign in to discuss</a>
        @endauth
    </section>

    <div class="bls-divider"></div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <a href="{{ url('/blog') }}" class="btn btn-sm btn-outline-secondary" style="border-color:rgba(255,255,255,.15);color:rgba(255,255,255,.6);border-radius:8px;">
            <i class="bi bi-arrow-left me-1"></i>Back to Blog
        </a>
        <a href="{{ url('/blog?category='.urlencode($post->category)) }}"
           class="btn btn-sm" style="background:rgba(0,204,0,.1);border:1px solid rgba(0,204,0,.25);color:#00cc00;border-radius:8px;">
            <i class="bi bi-tag me-1"></i>More in {{ $post->category }}
        </a>
    </div>

    @if($related->count())
    <div class="bls-divider"></div>
    <div style="font-size:.82rem;font-weight:700;color:#fff;margin-bottom:.25rem;">Related Articles</div>
    <div class="bls-related-grid">
        @foreach($related as $rel)
        <a href="{{ url('/blog/'.$rel->slug) }}" class="bls-rel-card">
            <div class="bls-rel-cat">{{ $rel->category }}</div>
            <div class="bls-rel-title">{{ $rel->title }}</div>
            <div class="bls-rel-date"><i class="bi bi-calendar3 me-1"></i>{{ $rel->published_at?->format('M d, Y') }}</div>
        </a>
        @endforeach
    </div>
    @endif

</div>
</div>
</div>
@endsection
