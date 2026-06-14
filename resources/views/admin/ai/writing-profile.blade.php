@extends('layouts.admin')

@section('content')
<div class="max-w-3xl">
    <h1 class="text-xl font-bold text-gray-900 mb-6">Writing Profile</h1>

    <form action="{{ route('admin.ai.writing-profile.update', $blog->blog_key) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-6 space-y-5">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Language</label><input type="text" name="language" value="{{ $profile->language }}" class="input"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Audience</label><input type="text" name="audience" value="{{ $profile->audience }}" class="input"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Tone</label><input type="text" name="tone" value="{{ $profile->tone }}" class="input"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Style</label><input type="text" name="style" value="{{ $profile->style }}" class="input"></div>
        </div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Niche</label><input type="text" name="niche" value="{{ $profile->niche }}" class="input"></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Must Include (JSON)</label><textarea name="must_include_json" rows="3" class="input font-mono text-xs">{{ json_encode($profile->must_include_json, JSON_PRETTY_PRINT) }}</textarea></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Avoid (JSON)</label><textarea name="avoid_json" rows="3" class="input font-mono text-xs">{{ json_encode($profile->avoid_json, JSON_PRETTY_PRINT) }}</textarea></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">High-Risk Topics (JSON)</label><textarea name="high_risk_topics_json" rows="3" class="input font-mono text-xs">{{ json_encode($profile->high_risk_topics_json, JSON_PRETTY_PRINT) }}</textarea></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Safety Rule</label><textarea name="safety_rule" rows="2" class="input">{{ $profile->safety_rule }}</textarea></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Compact Profile Text</label><textarea name="compact_profile_text" rows="5" class="input font-mono text-xs">{{ $profile->compact_profile_text }}</textarea></div>
        <button type="submit" class="btn btn-primary">Save Profile</button>
    </form>
</div>
@endsection
