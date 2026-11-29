<?php

namespace App\Http\Controllers;

use App\Models\UserStory;
use App\Services\SafeImageUpload;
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
        if (!Schema::hasTable('user_stories')) {
            return back()->withErrors(['story_image' => 'Stories are temporarily unavailable while account features are being updated. Please try again shortly.']);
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
            DB::transaction(function () use ($request, $data, $path): void {
                // Lock the account row so simultaneous uploads cannot exceed the five-story limit.
                \App\Models\User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                $expired = UserStory::where('user_id', $request->user()->id)->where('expires_at', '<=', now())->get();
                foreach ($expired as $oldStory) Storage::disk('local')->delete($oldStory->image_path);
                UserStory::where('user_id', $request->user()->id)->where('expires_at', '<=', now())->delete();

                if (UserStory::where('user_id', $request->user()->id)->where('expires_at', '>', now())->count() >= 5) {
                    throw ValidationException::withMessages(['story_image' => 'You can have up to five active stories. Wait for one to expire before adding another.']);
                }

                UserStory::create([
                    'user_id' => $request->user()->id,
                    'image_path' => $path,
                    'caption' => $data['caption'] ?? null,
                    'expires_at' => now()->addHours(24),
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('story_success', 'Your story is live for 24 hours.');
    }

    public function image(Request $request, UserStory $story): BinaryFileResponse
    {
        abort_unless($story->expires_at->isFuture(), 404);
        abort_unless($request->user(), 401);
        $path = Storage::disk('local')->path($story->image_path);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'image/jpeg',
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
