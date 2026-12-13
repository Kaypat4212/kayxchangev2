<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformNavLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminNavigationController extends Controller
{
    public function index(): View
    {
        return view('admin.navigation.index', [
            'links' => PlatformNavLink::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        PlatformNavLink::create($this->validated($request));
        return back()->with('success', 'Navigation link added.');
    }

    public function update(Request $request, PlatformNavLink $platformNavLink): RedirectResponse
    {
        $platformNavLink->update($this->validated($request));
        return back()->with('success', 'Navigation link updated.');
    }

    public function destroy(PlatformNavLink $platformNavLink): RedirectResponse
    {
        $platformNavLink->delete();
        return back()->with('success', 'Navigation link deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'url' => ['required', 'string', 'max:500', function ($attribute, $value, $fail): void {
                $url = trim((string) $value);
                $isLocal = str_starts_with($url, '/') && !str_starts_with($url, '//') && !preg_match('/[\r\n]/', $url);
                $parts = parse_url($url);
                $isWeb = filter_var($url, FILTER_VALIDATE_URL)
                    && in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
                    && !empty($parts['host']);
                if (!$isLocal && !$isWeb) $fail('Use a site path such as /blog or a full http/https URL.');
            }],
            'icon' => ['nullable', 'string', 'max:60', 'regex:/^bi(?:\s+bi-[a-z0-9-]+)?$/'],
            'audience' => ['required', 'in:all,guest,user'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['icon'] = trim($data['icon'] ?? '') ?: 'bi bi-link-45deg';
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}
