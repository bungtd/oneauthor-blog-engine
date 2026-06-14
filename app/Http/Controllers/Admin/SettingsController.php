<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        // Load all settings for this blog as key-value pairs
        $settings = Setting::where('blog_id', $blog->id)
            ->pluck('value_json', 'key')
            ->map(fn ($json) => json_decode($json, true))
            ->toArray();

        // Merge config defaults for known settings keys
        $defaults = [
            'adsense_approval_mode' => config('oneauthor.adsense.approval_mode', 'manual'),
            'interstitial_enabled' => config('oneauthor.interstitial.enabled', false),
            'stats_views_hidden_public' => config('oneauthor.stats.views_hidden_public', true),
        ];

        foreach ($defaults as $key => $default) {
            if (!isset($settings[$key])) {
                $settings[$key] = $default;
            }
        }

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.adsense_approval_mode' => 'nullable|in:auto,manual,disabled',
            'settings.interstitial_enabled' => 'nullable|boolean',
            'settings.stats_views_hidden_public' => 'nullable|boolean',
        ]);

        // Rule: Interstitial must be disabled when AdSense approval mode is disabled
        $adsenseMode = $validated['settings']['adsense_approval_mode'] ?? null;
        if ($adsenseMode === 'disabled') {
            $validated['settings']['interstitial_enabled'] = false;
        }

        foreach ($validated['settings'] as $key => $value) {
            if (empty($key)) {
                continue;
            }

            // Ensure boolean values are stored properly
            if (in_array($key, ['interstitial_enabled', 'stats_views_hidden_public'])) {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }

            Setting::updateOrCreate(
                ['blog_id' => $blog->id, 'key' => $key],
                ['value_json' => json_encode($value)]
            );
        }

        // Clear blog cache if domain changed
        if ($request->filled('domain')) {
            $blog->update(['domain' => $request->domain]);
            app(BlogResolver::class)->clearCache($blog);
        }

        return redirect()->route('admin.settings.edit', ['blog_key' => $blog->blog_key])
            ->with('success', 'Settings updated.');
    }
}
