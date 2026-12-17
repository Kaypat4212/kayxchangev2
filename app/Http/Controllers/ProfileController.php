<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Services\SafeImageUpload;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Update the user's KX tag.
     */
    public function updateKxTag(Request $request): RedirectResponse
    {
        $request->merge(['kx_tag' => strtolower(ltrim(trim((string) $request->input('kx_tag', '')), '@'))]);
        $request->validate([
            'kx_tag' => [
                'required',
                'string',
                'min:3',
                'max:20',
                'regex:/^[a-zA-Z0-9_]+$/',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    $taken = User::whereRaw('LOWER(kx_tag) = ?', [strtolower((string) $value)])
                        ->where('id', '<>', $request->user()->id)
                        ->exists();
                    if ($taken) $fail('That username is already taken. Please choose another.');
                },
            ],
        ], [
            'kx_tag.regex'  => 'Username may only contain letters, numbers, and underscores.',
            'kx_tag.unique' => 'That username is already taken. Please choose another.',
            'kx_tag.min'    => 'Username must be at least 3 characters.',
            'kx_tag.max'    => 'Username may not be longer than 20 characters.',
        ]);

        $request->user()->update(['kx_tag' => strtolower($request->kx_tag)]);

        return Redirect::route('profile.edit')->with('status', 'tag-updated');
    }

    public function updatePhoto(Request $request, SafeImageUpload $images): RedirectResponse
    {
        $data = $request->validate([
            'profile_photo' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:3072', 'dimensions:min_width=64,min_height=64,max_width=3000,max_height=3000'],
        ]);

        try {
            $path = $images->storeJpeg($data['profile_photo'], 'user-profile/' . $request->user()->id);
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['profile_photo' => $exception->getMessage()]);
        }

        $oldPath = $request->user()->profile_picture;
        $request->user()->forceFill(['profile_picture' => $path])->save();
        if ($oldPath && str_starts_with($oldPath, 'user-profile/')) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('status', 'profile-photo-updated');
    }

    public function photo(Request $request, User $user): BinaryFileResponse
    {
        abort_unless($request->user(), 401);
        $relativePath = str_replace('\\', '/', trim((string) $user->profile_picture));
        $expectedPrefix = 'user-profile/' . $user->getKey() . '/';
        abort_unless(str_starts_with($relativePath, $expectedPrefix)
            && preg_match('#^user-profile/\d+/[^/]+\.(?:jpe?g|png|webp)$#i', $relativePath), 404);

        $disk = Storage::disk('local');
        $directory = realpath($disk->path($expectedPrefix));
        $path = realpath($disk->path($relativePath));
        abort_unless($directory && $path && is_file($path)
            && str_starts_with($path, $directory . DIRECTORY_SEPARATOR), 404);

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response()->file($path, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
