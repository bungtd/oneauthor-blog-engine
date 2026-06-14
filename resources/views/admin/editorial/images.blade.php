@extends('layouts.admin')
@section('content')
<div>
    <h1 class="text-xl font-bold text-gray-900 mb-6">Image Assets</h1>
    @php $images = \App\Models\EditorialImageAsset::where('blog_id', $blog->id)->with('topic')->latest()->paginate(20) @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($images as $img)
        <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
            @if($img->image_url)<img src="{{ $img->image_url }}" alt="{{ $img->alt_text }}" class="w-full h-48 object-cover">@else<div class="w-full h-48 bg-gray-100 flex items-center justify-center text-gray-400 text-xs">No preview</div>@endif
            <div class="p-3 text-xs space-y-1">
                <p class="font-medium truncate">{{ $img->alt_text }}</p>
                <p class="text-gray-500">Provider: {{ $img->provider }} | License: {{ $img->license ?? '—' }}</p>
                <p class="text-gray-500">Creator: {{ $img->creator_name ?? '—' }}</p>
                @if($img->topic)<p class="text-gray-400">Topic: {{ Str::limit($img->topic->title, 60) }}</p>@endif
                <div class="flex gap-2 pt-1">
                    <form action="{{ route('admin.editorial.images.select',[$blog->blog_key,$img]) }}" method="POST" class="inline">@csrf<button class="text-xs text-green-600 hover:underline">Select</button></form>
                    <form action="{{ route('admin.editorial.images.reject',[$blog->blog_key,$img]) }}" method="POST" class="inline">@csrf<button class="text-xs text-red-600 hover:underline">Reject</button></form>
                </div>
                <span class="badge {{ $img->status==='candidate'?'badge-yellow':($img->status==='selected'?'badge-green':'badge-gray') }}">{{ $img->status }}</span>
            </div>
        </div>
        @endforeach
    </div>
    @if($images->isEmpty())<p class="text-gray-400 text-sm text-center py-10">No images yet. Run the editorial pipeline to discover images.</p>@endif
    <div class="mt-4">{{ $images->links() }}</div>
</div>
@endsection
