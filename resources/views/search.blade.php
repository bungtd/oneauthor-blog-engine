@extends('layouts.public')
@section('title','Search — '.$blog->name)
@section('content')
<div class="max-w-2xl mx-auto px-5 py-10">
    <h1 class="text-2xl font-bold text-[#1a1a1a] font-display mb-6">Search</h1>
    <form action="{{ route('search') }}" method="GET" class="flex gap-3"><input type="search" name="q" value="{{ $query }}" placeholder="Search guides and articles..." autofocus class="flex-1 input"><button type="submit" class="btn btn-primary">Search</button></form>
    @if(!empty(trim($query)))
    <p class="mt-5 text-sm text-[#6B6762]">@if($articles->total()>0)<b class="text-[#1a1a1a]">{{ $articles->total() }}</b> result{{ $articles->total()>1?'s':'' }} for <b>"{{ $query }}"</b>@else No results for <b>"{{ $query }}"</b>@endif</p>
    @if($articles->count())
    <div class="mt-4 divide-y divide-[#E8E3D9]">
        @foreach($articles as $a)
        <a href="{{ route('article.show',[$a->category->slug,$a->slug]) }}" class="flex gap-4 py-4 hover-card -mx-3 px-3 group">
            @if($a->featuredMedia)<img src="{{ $a->featuredMedia->url }}" alt="" class="card-thumb" loading="lazy">@endif
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 text-xs mb-1"><span class="category-label">{{ $a->category->name ?? '' }}</span><span class="text-[#6B6762]">{{ $a->published_at->format('M j') }}</span></div>
                <h2 class="text-base font-semibold text-[#1a1a1a] group-hover:text-[#2D5A3F] leading-snug">{!! preg_replace('/('.preg_quote($query,'/').')/i','<mark class="bg-yellow-100 rounded px-0.5">$1</mark>',e($a->title)) !!}</h2>
                <p class="text-sm text-[#6B6762] mt-1 line-clamp-2">{!! preg_replace('/('.preg_quote($query,'/').')/i','<mark class="bg-yellow-100 rounded px-0.5">$1</mark>',e(\Str::limit($a->excerpt,180))) !!}</p>
            </div>
        </a>
        @endforeach
    </div>
    @if($articles->hasPages())<div class="mt-8">{{ $articles->links() }}</div>@endif
    @else<p class="mt-12 text-center text-[#6B6762]">No matches. Try different keywords.</p>@endif
    @endif
</div>
@endsection
