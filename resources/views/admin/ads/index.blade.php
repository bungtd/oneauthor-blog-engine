@extends('layouts.admin')
@section('content')
<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-bold text-gray-900">Ad Codes</h1>
        <a href="{{ route('admin.ads.create', $blog->blog_key) }}" class="btn btn-primary btn-sm">+ New Ad Code</a>
    </div>
    <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
        @if(isset($adCodes) && $adCodes->count())
        <table class="w-full text-sm"><thead><tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase"><th class="px-4 py-3">Ad Space</th><th class="px-4 py-3">Provider</th><th class="px-4 py-3">Device</th><th class="px-4 py-3">Page</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr></thead>
        <tbody class="divide-y divide-gray-100">@foreach($adCodes as $ad)<tr class="hover:bg-gray-50"><td class="px-4 py-3 font-medium">{{ $ad->adSpace?->label ?? '—' }}</td><td class="px-4 py-3 text-gray-600">{{ $ad->provider }}</td><td class="px-4 py-3 text-gray-600 capitalize">{{ $ad->device ?? 'all' }}</td><td class="px-4 py-3 text-gray-600">{{ $ad->page_type ?? '—' }}</td><td class="px-4 py-3">@if($ad->status==='active')<span class="badge badge-green">Active</span>@elseif($ad->status==='inactive')<span class="badge badge-gray">Inactive</span>@elseif($ad->status==='paused')<span class="badge badge-yellow">Paused</span>@endif</td><td class="px-4 py-3 text-right space-x-2"><a href="{{ route('admin.ads.edit',[$blog->blog_key,$ad]) }}" class="text-blue-600 hover:underline text-xs">Edit</a><form action="{{ route('admin.ads.destroy',[$blog->blog_key,$ad]) }}" method="POST" class="inline" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline text-xs">Delete</button></form></td></tr>@endforeach</tbody></table>
        <div class="px-4 py-3 border-t">{{ $adCodes->links() }}</div>
        @else<p class="p-8 text-gray-400 text-center text-sm">No ad codes yet. <a href="{{ route('admin.ads.create',$blog->blog_key) }}" class="text-blue-600 hover:underline">Create your first</a>.</p>@endif
    </div>
</div>
@endsection
