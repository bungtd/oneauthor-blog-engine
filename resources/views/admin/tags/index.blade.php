@extends('layouts.admin')
@section('content')
<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-bold text-gray-900">Tags</h1>
        <a href="{{ route('admin.tags.create', $blog->blog_key) }}" class="btn btn-primary btn-sm">+ New Tags</a>
    </div>
    @if(isset($tags) && $tags->count())
    <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
        <table class="w-full text-sm"><thead><tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase"><th class="px-4 py-3">Name</th><th class="px-4 py-3">Slug</th><th class="px-4 py-3">Articles</th><th class="px-4 py-3"></th></tr></thead>
        <tbody class="divide-y divide-gray-100">@foreach($tags as $t)<tr class="hover:bg-gray-50"><td class="px-4 py-3 font-medium">{{ $t->name }}</td><td class="px-4 py-3 text-gray-500">{{ $t->slug }}</td><td class="px-4 py-3">{{ $t->articles_count }}</td><td class="px-4 py-3 text-right space-x-2"><a href="{{ route('admin.tags.edit',[$blog->blog_key,$t]) }}" class="text-blue-600 hover:underline text-xs">Edit</a><form action="{{ route('admin.tags.destroy',[$blog->blog_key,$t]) }}" method="POST" class="inline">@csrf @method('DELETE')<button onclick="return confirm('Delete?')" class="text-red-600 hover:underline text-xs">Delete</button></form></td></tr>@endforeach</tbody></table>
        <div class="px-4 py-3 border-t">{{ $tags->links() }}</div>
    </div>
    @else<p class="text-gray-400 text-sm">No tags yet.</p>@endif
</div>
@endsection
