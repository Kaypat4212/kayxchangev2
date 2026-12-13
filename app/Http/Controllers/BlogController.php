<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $category = $request->get('category');

        $posts = BlogPost::published()
            ->when($category, fn($q) => $q->where('category', $category))
            ->paginate(9)
            ->withQueryString();

        $categories = BlogPost::published()
            ->select('category')
            ->distinct()
            ->reorder('category', 'asc')   // clear the scope's published_at order — DISTINCT requires this
            ->pluck('category');

        return view('blog.index', compact('posts', 'categories', 'category'));
    }

    public function show(string $slug)
    {
        $post = BlogPost::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $related = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->where('category', $post->category)
            ->limit(3)
            ->get();

        return view('blog.show', compact('post', 'related'));
    }

    public function cover(string $slug)
    {
        $post = BlogPost::where('slug', $slug)->firstOrFail();
        abort_unless($post->is_published || (bool) auth()->user()?->is_admin, 404);

        $path = ltrim(str_replace('\\', '/', trim((string) $post->cover_image)), '/');
        // Older posts may have stored the public URL prefix in the database.
        $path = preg_replace('#^(?:public/)?storage/#i', '', $path);
        abort_if($path === '' || str_contains($path, '..') || !preg_match('/^[A-Za-z0-9_\/. -]+\.(?:jpe?g|png|webp|gif)$/i', $path), 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, basename($path), [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }
}
