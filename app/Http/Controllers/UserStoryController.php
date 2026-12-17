<?php

namespace App\Http\Controllers;

use App\Models\UserStory;
use App\Services\SafeImageUpload;
use App\Services\UserStoryNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserStoryController extends Controller
{
    public function store(Request $request, SafeImageUpload $images)
    {
        if (!Schema::hasTable('user_stories') || !Schema::hasColumn('user_stories', 'status')) {
            return back()->withErrors(['story_image' => 'Stories are temporarily unavailable until the story review update is installed. Please try again shortly.']);
        }

        $data = $request->validate([
            'story_image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120', 'dimensions:min_width=64,min_height=64,max_width=3000,max_height=3000'],
            'caption' => ['nullable', 'string', 'max:180'],
        ]);

        try {
            $path = $images->storeJpeg($data['story_image'], 'user-stories');
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages(['story_image' => $exception->getMessage()]);
        }

        try {
            $story = DB::transaction(function () use ($request, $data, $path): UserStory {
                // Lock the account row so simultaneous uploads cannot exceed the five-story limit.
                \App\Models\User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                $expired = UserStory::where('user_id', $request->user()->id)
                    ->where('status', 'approved')->where('expires_at', '<=', now())->get();
                foreach ($expired as $oldStory) Storage::disk('local')->delete($oldStory->image_path);
                UserStory::where('user_id', $request->user()->id)
                    ->where('status', 'approved')->where('expires_at', '<=', now())->delete();

                $activeCount = UserStory::where('user_id', $request->user()->id)
                    ->where(function ($query): void {
                        $query->where('status', 'pending')->orWhere(function ($approved): void {
                            $approved->where('status', 'approved')->where('expires_at', '>', now());
                        });
                    })->count();
                if ($activeCount >= 5) {
                    throw ValidationException::withMessages(['story_image' => 'You can have up to five stories awaiting review or currently live. Wait for one to expire or remove an existing story first.']);
                }

                return UserStory::create([
                    'user_id' => $request->user()->id,
                    'image_path' => $path,
                    'caption' => $data['caption'] ?? null,
                    'status' => 'pending',
                    'expires_at' => null,
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        app(UserStoryNotificationService::class)->submitted($story);
        return back()->with('story_success', 'Your story was submitted for admin review. We’ll notify you when it is approved and goes live.');
    }

    public function image(Request $request, UserStory $story): BinaryFileResponse
    {
        abort_unless($request->user(), 401);
        $isAdmin = (bool) $request->user()->is_admin;
        $isOwner = (int) $story->user_id === (int) $request->user()->id;
        $isLive = $story->status === 'approved' && $story->expires_at?->isFuture();
        $isReviewItem = in_array($story->status, ['pending', 'rejected'], true);
        abort_unless($isLive || (($isAdmin || $isOwner) && $isReviewItem), 404);
        $relative = str_replace('\\', '/', trim((string) $story->image_path));
        abort_unless(preg_match('#^user-stories/[A-Za-z0-9_-]+\.jpg$#i', $relative), 404);
        $disk = Storage::disk('local');
        $root = realpath($disk->path('user-stories'));
        $path = realpath($disk->path($relative));
        abort_unless($root && $path && is_file($path)
            && str_starts_with($path, $root . DIRECTORY_SEPARATOR), 404);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        abort_unless($mime === 'image/jpeg', 404);

        return response()->file($path, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function destroy(Request $request, UserStory $story)
    {
        abort_unless(Schema::hasTable('user_stories'), 404);
        abort_unless((int) $story->user_id === (int) $request->user()->id, 403);
        Storage::disk('local')->delete($story->image_path);
        $story->delete();

        return back()->with('success', 'Your story was deleted.');
    }
}
