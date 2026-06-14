<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogWritingProfile;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class AiWritingProfileController extends Controller
{
    public function edit()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $profile = BlogWritingProfile::firstOrCreate(['blog_id' => $blog->id], [
            'language' => 'English',
            'audience' => 'general',
            'tone' => 'professional',
        ]);

        return view('admin.ai.writing-profile', compact('blog', 'profile'));
    }

    public function update(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'language' => 'required|string|max:50',
            'audience' => 'required|string|max:255',
            'tone' => 'required|string|max:255',
            'style' => 'nullable|string|max:500',
            'niche' => 'nullable|string|max:500',
            'must_include_json' => 'nullable|json',
            'avoid_json' => 'nullable|json',
            'high_risk_topics_json' => 'nullable|json',
            'safety_rule' => 'nullable|string|max:1000',
            'compact_profile_text' => 'nullable|string|max:5000',
        ]);

        // Decode JSON fields
        foreach (['must_include_json', 'avoid_json', 'high_risk_topics_json'] as $field) {
            if (isset($validated[$field]) && is_string($validated[$field])) {
                $validated[$field] = json_decode($validated[$field], true) ?? [];
            }
        }

        $profile = BlogWritingProfile::where('blog_id', $blog->id)->first();
        $profile->update($validated);

        return redirect()->route('admin.ai.writing-profile', $blog->blog_key)
            ->with('success', 'Writing profile updated.');
    }
}
