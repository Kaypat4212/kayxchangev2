<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteContent;
use App\Support\FooterContentDefaults;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SiteContentController extends Controller
{
    public function index()
    {
        $now = now();
        $defaults = [];
        foreach (FooterContentDefaults::items() as $key => [$label, $value]) {
            $defaults[] = ['key' => $key, 'group' => 'footer', 'label' => $label, 'value' => $value, 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('site_contents')->insertOrIgnore($defaults);

        $sections = SiteContent::orderBy('group')->orderBy('id')->get()->groupBy('group');
        return view('admin.site-content.index', compact('sections'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'content'   => 'required|array',
            'content.*' => 'nullable|string|max:5000',
        ]);

        foreach ($data['content'] as $key => $value) {
            if ($value === null || $value === '') continue;

            if (str_ends_with($key, '_url') && !preg_match('/^(https:\/\/[^\s]+|\/(?!\/)[^\s]*|mailto:[^\s]+|tel:\+?[0-9().\-\s]+)$/i', $value)) {
                return back()->withErrors(["content.{$key}" => 'Use an https link, a site path beginning with /, an email link, or a phone link.'])->withInput();
            }

            if ($key === 'contact_email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                return back()->withErrors(['content.'.$key => 'Enter a valid support email address.'])->withInput();
            }
        }

        $keys = array_keys($data['content']);
        $existingKeys = SiteContent::whereIn('key', $keys)->pluck('key')->all();
        $unknownKeys = array_values(array_diff($keys, $existingKeys));
        if ($unknownKeys) {
            throw ValidationException::withMessages([
                'content' => 'These fields were not registered and were not saved: '.implode(', ', $unknownKeys).'. Reload the editor and try again.',
            ]);
        }

        DB::transaction(function () use ($data): void {
            foreach ($data['content'] as $key => $value) {
                SiteContent::where('key', $key)->update(['value' => $value ?? '']);
            }
        });
        SiteContent::clearCache();

        return back()->with('success', count($data['content']).' site content fields saved successfully.');
    }
}
