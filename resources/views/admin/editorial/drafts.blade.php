@extends('layouts.admin')
@section('content')
<div>
    <h1 class="text-xl font-bold text-gray-900 mb-6">Editorial Drafts</h1>
    <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
        @if($drafts->count())
        <table class="w-full text-sm"><thead><tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase"><th class="px-3 py-2">Title</th><th class="px-3 py-2">Topic</th><th class="px-3 py-2">Sources</th><th class="px-3 py-2">Links</th><th class="px-3 py-2">Status</th><th class="px-3 py-2"></th></tr></thead>
        <tbody class="divide-y divide-gray-50">@foreach($drafts as $d)
        <tr class="hover:bg-gray-50">
            <td class="px-3 py-2 font-medium max-w-xs truncate">{{ $d->title }}</td>
            <td class="px-3 py-2 text-xs text-gray-500 max-w-xs truncate">{{ $d->topic->title ?? '—' }}</td>
            <td class="px-3 py-2 text-xs">{{ count($d->sources_used_json ?? []) }}</td>
            <td class="px-3 py-2 text-xs">{{ count($d->internal_links_used_json ?? []) }}</td>
            <td class="px-3 py-2"><span class="badge {{ $d->status==='draft'?'badge-green':($d->status==='needs_review'?'badge-yellow':'badge-gray') }}">{{ $d->status }}</span></td>
            <td class="px-3 py-2">@if($d->article_id)<a href="{{ route('admin.articles.edit',[$blog->blog_key,$d->article_id]) }}" class="text-xs text-blue-600 hover:underline">Edit Article</a>@endif</td>
        </tr>@endforeach</tbody></table>
        @else<p class="p-6 text-gray-400 text-sm text-center">No drafts yet.</p>@endif
    </div>
    <div class="mt-4">{{ $drafts->links() }}</div>
</div>
@endsection
