@extends('layouts.public')

@section('title', $page->meta_title ?: $page->title . ' - ' . $blog->name)
@section('meta_description', $page->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($page->content_html), 160))
@if($page->robots_meta)
@section('meta')
    <meta name="robots" content="{{ $page->robots_meta }}">
@endsection
@endif

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm mb-8" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:underline opacity-70 hover:opacity-100">Home</a>
        <span class="opacity-40">›</span>
        <span class="opacity-60">{{ $page->title }}</span>
    </nav>

    {{-- Page Title --}}
    <h1 class="text-3xl md:text-4xl font-extrabold mb-8" style="font-family: {{ $theme['typography']['heading_font'] ?? 'serif' }};">
        {{ $page->title }}
    </h1>

    {{-- Page Content --}}
    <div class="article-content">
        {!! $page->content_html !!}
    </div>

</div>
@endsection
