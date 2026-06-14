@extends('layouts.admin')
@section('content')
<div class="max-w-4xl">
    <div class="flex items-center justify-between mb-6"><h1 class="text-xl font-bold text-gray-900">Preview: {{ $article->title }}</h1><a href="{{ route('admin.articles.edit',[$blog->blog_key,$article]) }}" class="btn btn-primary btn-sm">Edit</a></div>
    <div class="bg-white border border-gray-100 rounded-lg p-8">
        <h2 class="text-2xl font-bold font-display mb-4">{{ $article->title }}</h2>
        @if($article->excerpt)<p class="text-lg text-gray-500 mb-6">{{ $article->excerpt }}</p>@endif
        <div class="prose">{!! $article->content_html !!}</div>
    </div>
</div>
@endsection
