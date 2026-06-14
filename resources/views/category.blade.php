@extends('layouts.public')
@section('title', $category->name . ' — ' . $blog->name)
@section('meta_description', \Illuminate\Support\Str::limit($category->description, 160))
@section('content')
<div class="max-w-3xl mx-auto px-5 py-10">
    <nav class="flex items-center gap-1.5 text-xs text-[#6B6762] mb-8"><a href="{{ route('home') }}" class="hover:text-[#2D5A3F]">Home</a><span>/</span><span>{{ $category->name }}</span></nav>
    <h1 class="text-2xl md:text-3xl font-bold text-[#1a1a1a] font-display">{{ $category->name }}</h1>
    @if($category->description)<p class="mt-2 text-base text-[#6B6762]">{{ $category->description }}</p>@endif
    @php $ad=$blog->adspaces->firstWhere('placement_key','category_top'); @endphp
    @if($ad&&$ad->is_active&&$ad->adCodes->isNotEmpty())<div class="mt-8 text-center">@foreach($ad->adCodes as $c){!! $c->code !!}@endforeach</div>@endif
    @if($articles->count())
    <div class="mt-8 divide-y divide-[#E8E3D9]">@foreach($articles as $a)<x-public.article-card :article="$a"/>@endforeach</div>
    <div class="mt-10">{{ $articles->links() }}</div>
    @else
    <p class="mt-12 text-center text-[#6B6762]">No articles yet. <a href="{{ route('home') }}" class="text-[#2D5A3F] hover:underline font-medium">Browse all guides</a>.</p>
    @endif
</div>
@endsection
