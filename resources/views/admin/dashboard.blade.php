@extends('layouts.admin')

@section('content')
<div>
    <h1 class="text-xl font-bold text-gray-900 mb-6">Dashboard</h1>

    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-8">
        @foreach([
            ['Articles', $stats['articles']??0, ''],
            ['Published', $stats['published']??0, 'text-green-600'],
            ['Drafts', $stats['drafts']??0, 'text-yellow-600'],
            ['Categories', $stats['categories']??0, 'text-blue-600'],
            ['Comments', $stats['comments']??0, 'text-purple-600'],
            ['Pending', $stats['pending_comments']??0, 'text-red-600'],
        ] as [$label,$val,$color])
        <div class="stat-card">
            <div class="text-xs text-gray-500">{{ $label }}</div>
            <div class="text-xl font-bold {{ $color }}">{{ number_format($val) }}</div>
        </div>
        @endforeach
    </div>

    <div class="bg-white border border-gray-100 rounded-lg">
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
            <h2 class="font-semibold text-gray-900">Recent Articles</h2>
            <a href="{{ route('admin.articles.create', $blog->blog_key) }}" class="text-sm text-blue-600 hover:text-blue-800 font-medium">+ New</a>
        </div>
        @if(isset($recentArticles) && $recentArticles->count())
        <table class="w-full text-sm">
            <thead><tr class="border-b border-gray-100 text-left text-xs text-gray-500 uppercase tracking-wider"><th class="px-4 py-2">Title</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Author</th><th class="px-4 py-2">Date</th><th class="px-4 py-2"></th></tr></thead>
            <tbody>
                @foreach($recentArticles as $a)
                <tr class="border-b border-gray-50 hover:bg-gray-50">
                    <td class="px-4 py-2.5 font-medium text-gray-900 max-w-xs truncate">{{ \Str::limit($a->title,40) }}</td>
                    <td class="px-4 py-2.5">
                        @if($a->status==='published')<span class="badge badge-green">Published</span>
                        @elseif($a->status==='draft')<span class="badge badge-yellow">Draft</span>
                        @else<span class="badge badge-gray">{{ $a->status }}</span>@endif
                    </td>
                    <td class="px-4 py-2.5 text-gray-600">{{ $a->author?->name ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-gray-500 text-xs">{{ $a->published_at?->format('M d, Y') ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-right"><a href="{{ route('admin.articles.edit',[$blog->blog_key,$a]) }}" class="text-blue-600 hover:underline text-xs">Edit</a></td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <p class="p-6 text-gray-400 text-center text-sm">No articles yet. <a href="{{ route('admin.articles.create',$blog->blog_key) }}" class="text-blue-600 hover:underline">Write your first</a>.</p>
        @endif
    </div>
</div>
@endsection
