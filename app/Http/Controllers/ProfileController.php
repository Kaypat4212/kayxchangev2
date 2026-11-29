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
use Illuminate\Validation\Rule;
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
        $request->validate([
            'kx_tag' => [
                'required',
                'string',
                'min:3',
                'max:20',
                'regex:/^[a-zA-Z0-9_]+$/',
                Rule::unique(User::class, 'kx_tag')->ignore($request->user()->id),
            ],
        ], [
            'kx_tag.regex'  => 'Tag may only contain letters, numbers, and underscores.',
            'kx_tag.unique' => 'That tag is already taken. Please choose another.',
            'kx_tag.min'    => 'Tag must be at least 3 characters.',
            'kx_tag.max'    => 'Tag may not be longer than 20 characters.',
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
        abort_unless($user->profile_picture && str_starts_with($user->profile_picture, 'user-profile/'), 404);
        $path = Storage::disk('local')->path($user->profile_picture);
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=300']);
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
