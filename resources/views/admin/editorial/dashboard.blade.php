@extends('layouts.admin')
@section('content')
<div>
    <h1 class="text-xl font-bold text-gray-900 mb-6">Editorial Engine v2</h1>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-8">
        <div class="stat-card"><div class="text-xs text-gray-500">Topics</div><div class="text-2xl font-bold text-gray-900">{{ $topics }}</div></div>
        <div class="stat-card"><div class="text-xs text-gray-500">Drafts</div><div class="text-2xl font-bold text-gray-900">{{ $drafts }}</div></div>
        <div class="stat-card"><div class="text-xs text-gray-500">Needs Review</div><div class="text-2xl font-bold text-red-600">{{ $needsReview }}</div></div>
        <div class="stat-card"><div class="text-xs text-gray-500">Ready</div><div class="text-2xl font-bold text-green-600">{{ $drafted }}</div></div>
    </div>
    <div class="flex gap-2 mb-6">
        <form action="{{ route('admin.editorial.discover', $blog->blog_key) }}" method="POST" class="inline">@csrf<button class="btn btn-primary btn-sm">Discover Topics</button></form>
        <form action="{{ route('admin.editorial.pipeline', $blog->blog_key) }}" method="POST" class="inline">@csrf<button class="btn btn-outline btn-sm">Run Pipeline</button></form>
        <a href="{{ route('admin.editorial.topics', $blog->blog_key) }}" class="btn btn-outline btn-sm">View Topics</a>
        <a href="{{ route('admin.editorial.drafts', $blog->blog_key) }}" class="btn btn-outline btn-sm">View Drafts</a>
    </div>
    <h3 class="text-sm font-semibold text-gray-700 mb-2">Recent Pipeline Activity</h3>
    <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
        @if($recentLogs->count())
        <table class="w-full text-sm"><tbody class="divide-y divide-gray-50">@foreach($recentLogs as $log)<tr><td class="px-3 py-1.5 text-xs text-gray-500 w-24">{{ $log->created_at->format('H:i:s') }}</td><td class="px-3 py-1.5 text-xs text-gray-400 w-16">{{ $log->step }}</td><td class="px-3 py-1.5 text-xs {{ $log->level==='error'?'text-red-600':'text-gray-700' }}">{{ $log->message }}</td></tr>@endforeach</tbody></table>
        @else<p class="p-4 text-gray-400 text-sm text-center">No pipeline activity yet.</p>@endif
    </div>
</div>
@endsection
