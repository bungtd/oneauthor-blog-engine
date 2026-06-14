<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiSkill;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class AiSkillsController extends Controller
{
    public function index()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $skills = AiSkill::where(function ($q) use ($blog) {
            $q->where('blog_id', $blog->id)->orWhereNull('blog_id');
        })->orderBy('type')->orderBy('name')->get();

        return view('admin.ai.skills', compact('blog', 'skills'));
    }

    public function update(Request $request, AiSkill $skill)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'status' => 'required|in:draft,active,inactive',
            'prompt_template' => 'nullable|string|max:10000',
        ]);

        $skill->update($validated);

        return back()->with('success', 'Skill updated.');
    }
}
