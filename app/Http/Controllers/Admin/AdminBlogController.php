<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Services\SafeImageUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminBlogController extends Controller
{
    public function index()
    {
        $posts = BlogPost::orderByDesc('created_at')->paginate(15);
        return view('admin.blog.index', compact('posts'));
    }

    public function create()
    {
        return view('admin.blog.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'        => 'required|string|max:255',
            'category'     => 'required|string|max:100',
            'excerpt'      => 'nullable|string|max:500',
            'content'      => 'required|string',
            'cover_image_url' => 'nullable|url|max:2048',
            'cover_image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=3000,max_height=2000',
            'remove_cover_image' => 'nullable|boolean',
            'is_published' => 'nullable|boolean',
        ]);

        $data['slug']         = BlogPost::uniqueSlug($data['title']);
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = $data['is_published'] ? now() : null;
        $this->applyCoverImage($request, $data, app(SafeImageUpload::class));

        $post = BlogPost::create($data);
        if ($post->is_published) {
            app(\App\Services\BlogPublicationNotificationService::class)->published($post);
        }

        return redirect()->route('admin.blog.index')->with('success', 'Post created successfully.');
    }

    public function edit(BlogPost $post)
    {
        return view('admin.blog.edit', compact('post'));
    }

    public function update(Request $request, BlogPost $post)
    {
        $data = $request->validate([
            'title'        => 'required|string|max:255',
            'category'     => 'required|string|max:100',
            'excerpt'      => 'nullable|string|max:500',
            'content'      => 'required|string',
            'cover_image_url' => 'nullable|url|max:2048',
            'cover_image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=3000,max_height=2000',
            'remove_cover_image' => 'nullable|boolean',
            'is_published' => 'nullable|boolean',
        ]);

        $wasPublished = $post->is_published;
        $data['is_published'] = $request->boolean('is_published');
        $this->applyCoverImage($request, $data, app(SafeImageUpload::class));

        // Set published_at when first publishing
        if ($data['is_published'] && !$post->is_published) {
            $data['published_at'] = now();
        } elseif (!$data['is_published']) {
            $data['published_at'] = null;
        }

        // Re-slug only if title changed
        if ($data['title'] !== $post->title) {
            $data['slug'] = BlogPost::uniqueSlug($data['title']);
        }

        $post->update($data);
        if (!$wasPublished && $post->is_published) {
            app(\App\Services\BlogPublicationNotificationService::class)->published($post);
        }

        return redirect()->route('admin.blog.index')->with('success', 'Post updated successfully.');
    }

    public function destroy(BlogPost $post)
    {
        $post->delete();
        return redirect()->route('admin.blog.index')->with('success', 'Post deleted.');
    }

    public function togglePublish(BlogPost $post)
    {
        $wasPublished = $post->is_published;
        $post->is_published = !$post->is_published;
        $post->published_at = $post->is_published ? ($post->published_at ?? now()) : null;
        $post->save();

        if (!$wasPublished && $post->is_published) {
            app(\App\Services\BlogPublicationNotificationService::class)->published($post);
        }

        $status = $post->is_published ? 'published' : 'unpublished';
        return back()->with('success', "Post {$status}.");
    }

    private function applyCoverImage(Request $request, array &$data, SafeImageUpload $images): void
    {
        if ($request->hasFile('cover_image_file')) {
            try {
                $data['cover_image'] = $images->storeJpeg($request->file('cover_image_file'), 'blog-covers', 88, 'public');
            } catch (\RuntimeException $exception) {
                throw ValidationException::withMessages(['cover_image_file' => $exception->getMessage()]);
            }
        } elseif ($request->boolean('remove_cover_image')) {
            $data['cover_image'] = null;
        } elseif (filled($data['cover_image_url'] ?? null)) {
            $data['cover_image'] = $data['cover_image_url'];
        }

        unset($data['cover_image_file'], $data['cover_image_url'], $data['remove_cover_image']);
    }
}
