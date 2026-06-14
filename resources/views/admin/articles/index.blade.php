@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800">Articles</h1>
        <a href="{{ route('admin.articles.create', $blog->blog_key) }}"
           class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700 transition">
            + New Article
        </a>
    </div>

    <!-- Filters -->
    <form method="GET" action="{{ route('admin.articles.index', $blog->blog_key) }}" class="bg-white rounded-lg shadow p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-xs text-gray-500 mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Search articles..."
                       class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Status</label>
                <select name="status" class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Statuses</option>
                    <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="scheduled" {{ request('status') === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                    <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Category</label>
                <select name="category_id" class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Categories</option>
                    @foreach($categories ?? [] as $category)
                        <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="bg-gray-700 text-white px-4 py-2 rounded text-sm hover:bg-gray-800 transition w-full">
                    Filter
                </button>
            </div>
        </div>
    </form>

    <!-- Articles Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        @if(isset($articles) && $articles->count())
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-4 py-3 text-left">Title</th>
                            <th class="px-4 py-3 text-left">Category</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-left">Author</th>
                            <th class="px-4 py-3 text-left">Published</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($articles as $article)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-gray-800">
                                {{ \Illuminate\Support\Str::limit($article->title, 60) }}
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $article->category?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if($article->status === 'published')
                                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-green-100 text-green-700">Published</span>
                                @elseif($article->status === 'draft')
                                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-yellow-100 text-yellow-700">Draft</span>
                                @elseif($article->status === 'scheduled')
                                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-blue-100 text-blue-700">Scheduled</span>
                                @else
                                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-700">{{ $article->status }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $article->author?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-600">
                                {{ $article->published_at ? $article->published_at->format('M d, Y') : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('admin.articles.edit', [$blog->blog_key, $article]) }}"
                                   class="text-blue-600 hover:text-blue-800 mr-3">Edit</a>
                                <a href="{{ route('admin.articles.preview', [$blog->blog_key, $article]) }}"
                                   class="text-gray-600 hover:text-gray-800 mr-3">Preview</a>
                                <form action="{{ route('admin.articles.destroy', [$blog->blog_key, $article]) }}"
                                      method="POST" class="inline"
                                      onsubmit="return confirm('Delete this article?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800">Delete</button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-gray-200">
                {{ $articles->appends(request()->query())->links() }}
            </div>
        @else
            <div class="p-8 text-gray-500 text-center">
                No articles found.
                <a href="{{ route('admin.articles.create', $blog->blog_key) }}" class="text-blue-600 hover:underline ml-1">Create one</a>.
            </div>
        @endif
    </div>
</div>
@endsection
