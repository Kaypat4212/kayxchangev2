<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Services\SafeImageUpload;
use Illuminate\Support\Facades\DB;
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

    public function importForm()
    {
        return view('admin.blog.import', ['availablePacks' => $this->availableDraftPacks()]);
    }

    public function previewImport(Request $request)
    {
        $request->validate([
            'draft_pack' => 'nullable|file|max:256',
            'draft_file' => 'nullable|string|max:120',
        ]);

        if ($request->hasFile('draft_pack')) {
            $file = $request->file('draft_pack');
            $extension = strtolower($file->getClientOriginalExtension());
            if (!in_array($extension, ['md', 'markdown', 'txt'], true)) {
                throw ValidationException::withMessages(['draft_pack' => 'Choose a Markdown (.md) or text (.txt) draft pack.']);
            }
            $markdown = file_get_contents($file->getRealPath());
            $sourceLabel = $file->getClientOriginalName();
        } else {
            $selectedName = trim((string) $request->input('draft_file'));
            $selectedPack = collect($this->availableDraftPacks())->firstWhere('name', $selectedName);
            if (!$selectedPack) {
                throw ValidationException::withMessages(['draft_file' => 'Choose one of the detected draft packs or upload a Markdown file.']);
            }
            $markdown = file_get_contents($selectedPack['path']);
            $sourceLabel = $selectedPack['name'];
        }

        if (!is_string($markdown) || $markdown === '' || str_contains($markdown, "\0") || !mb_check_encoding($markdown, 'UTF-8')) {
            throw ValidationException::withMessages(['draft_pack' => 'The file must contain valid UTF-8 text.']);
        }

        $articles = $this->parseDraftPack($markdown);
        if ($articles === []) {
            throw ValidationException::withMessages(['draft_pack' => 'No numbered article drafts were found. Use headings like “## 1. Article title”.']);
        }

        session(['admin_blog_import_pack' => $markdown, 'admin_blog_import_source' => $sourceLabel]);
        $seenTitles = [];
        foreach ($articles as &$article) {
            $normalizedTitle = Str::lower($article['title']);
            $article['exists'] = BlogPost::query()
                ->whereRaw('LOWER(title) = ?', [$normalizedTitle])
                ->exists();
            if (isset($seenTitles[$normalizedTitle])) {
                $article['exists'] = true;
                $article['duplicateInPack'] = true;
            }
            $seenTitles[$normalizedTitle] = true;
        }
        unset($article);

        return view('admin.blog.import', [
            'articles' => $articles,
            'previewed' => true,
            'sourceLabel' => $sourceLabel,
            'newCount' => count(array_filter($articles, fn (array $article) => !$article['exists'])),
            'availablePacks' => $this->availableDraftPacks(),
        ]);
    }

    public function saveImportedDrafts(Request $request)
    {
        $markdown = session('admin_blog_import_pack');
        if (!is_string($markdown) || $markdown === '') {
            return redirect()->route('admin.blog.import')->withErrors(['draft_pack' => 'Your preview expired. Upload the draft pack again.']);
        }

        $articles = $this->parseDraftPack($markdown);
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($articles, &$created, &$skipped) {
            foreach ($articles as $article) {
                $duplicate = BlogPost::query()
                    ->whereRaw('LOWER(title) = ?', [Str::lower($article['title'])])
                    ->exists();
                if ($duplicate) {
                    $skipped++;
                    continue;
                }

                BlogPost::create([
                    'title' => $article['title'],
                    'slug' => BlogPost::uniqueSlug($article['title']),
                    'category' => $article['category'],
                    'excerpt' => $article['excerpt'],
                    'content' => $article['content'],
                    'is_published' => false,
                    'published_at' => null,
                ]);
                $created++;
            }
        });

        session()->forget('admin_blog_import_pack');
        session()->forget('admin_blog_import_source');
        $message = "Imported {$created} unpublished draft(s).";
        if ($skipped > 0) {
            $message .= " {$skipped} duplicate(s) were skipped.";
        }

        return redirect()->route('admin.blog.index')->with('success', $message);
    }

    private function parseDraftPack(string $markdown): array
    {
        preg_match_all('/^##\s+\d+\.\s+(.+)\s*$/m', $markdown, $matches, PREG_OFFSET_CAPTURE);
        $articles = [];
        $count = count($matches[0]);

        for ($index = 0; $index < $count; $index++) {
            $start = $matches[0][$index][1];
            $end = $index + 1 < $count ? $matches[0][$index + 1][1] : strlen($markdown);
            $chunk = substr($markdown, $start, $end - $start);
            if (!preg_match('/^##\s+\d+\.\s+(.+)\s*$/m', $chunk, $heading)) {
                continue;
            }

            preg_match('/^\*\*SEO title:\*\*\s*(.+)$/m', $chunk, $seo);
            preg_match('/^\*\*Category:\*\*\s*(.+)$/m', $chunk, $categoryMatch);
            preg_match('/^\*\*Excerpt:\*\*\s*(.+)$/m', $chunk, $excerpt);
            preg_match('/\*\*Draft\*\*\s*(.*?)(?=\n\*\*Sources:\*\*)/s', $chunk, $body);
            preg_match('/\*\*Sources:\*\*\s*(.*?)(?=\n\*\*Factuality check:\*\*)/s', $chunk, $sources);

            $title = trim($seo[1] ?? $heading[1]);
            $draftBody = trim($body[1] ?? '');
            $sourceNotes = trim($sources[1] ?? '');
            if ($title === '' || $draftBody === '') {
                continue;
            }

            $contentMarkdown = $draftBody;
            if ($sourceNotes !== '') {
                $contentMarkdown .= "\n\n## Sources\n\n" . $sourceNotes;
            }

            $defaultCategory = match ($index) {
                0 => 'Crypto News',
                1 => 'Ethereum',
                2 => 'Market Insights',
                3 => 'Global Regulation',
                4 => 'Security',
                default => 'Crypto News',
            };
            $category = Str::limit(trim($categoryMatch[1] ?? $defaultCategory), 100, '');

            $articles[] = [
                'title' => Str::limit($title, 255, ''),
                'category' => $category,
                'excerpt' => Str::limit(trim($excerpt[1] ?? ''), 500, ''),
                'content' => Str::markdown($contentMarkdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
            ];
        }

        return $articles;
    }

    private function availableDraftPacks(): array
    {
        $directory = realpath(base_path('docs/blog-drafts'));
        if ($directory === false || !is_dir($directory)) {
            return [];
        }

        $packs = [];
        foreach (scandir($directory) ?: [] as $filename) {
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (!in_array($extension, ['md', 'markdown'], true)) {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $filename;
            $realPath = realpath($path);
            if ($realPath === false || dirname($realPath) !== $directory || !is_file($realPath)) {
                continue;
            }

            $size = filesize($realPath);
            if ($size === false || $size > 262144) {
                continue;
            }

            $packs[] = [
                'name' => basename($realPath),
                'path' => $realPath,
                'bytes' => $size,
                'modified' => filemtime($realPath) ?: 0,
            ];
        }

        usort($packs, fn (array $a, array $b) => $b['modified'] <=> $a['modified']);

        return $packs;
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
