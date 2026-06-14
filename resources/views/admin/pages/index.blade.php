@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800">Pages</h1>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Page Form -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">{{ isset($page) ? 'Edit Page' : 'Create Page' }}</h2>
                <form action="{{ isset($page) ? route('admin.pages.update', [$blog->blog_key, $page]) : route('admin.pages.store', $blog->blog_key) }}" method="POST" class="space-y-4">
                    @csrf
                    @if(isset($page)) @method('PUT') @endif

                    <div>
                        <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Title *</label>
                        <input type="text" name="title" id="title" value="{{ old('title', $page->title ?? '') }}" required
                               class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('title') border-red-500 @enderror">
                        @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="slug" class="block text-sm font-medium text-gray-700 mb-1">Slug</label>
                        <input type="text" name="slug" id="slug" value="{{ old('slug', $page->slug ?? '') }}"
                               placeholder="Auto-generated from title"
                               class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('slug') border-red-500 @enderror">
                        @error('slug') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="status" id="status"
                                class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="published" {{ old('status', $page->status ?? 'published') === 'published' ? 'selected' : '' }}>Published</option>
                            <option value="draft" {{ old('status', $page->status ?? '') === 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="archived" {{ old('status', $page->status ?? '') === 'archived' ? 'selected' : '' }}>Archived</option>
                        </select>
                        @error('status') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="content_html" class="block text-sm font-medium text-gray-700 mb-1">Content (HTML) *</label>
                        <textarea name="content_html" id="content_html" rows="8" required
                                  class="w-full border border-gray-300 rounded px-3 py-2 text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('content_html') border-red-500 @enderror">{{ old('content_html', $page->content_html ?? '') }}</textarea>
                        @error('content_html') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="meta_title" class="block text-sm font-medium text-gray-700 mb-1">Meta Title</label>
                        <input type="text" name="meta_title" id="meta_title" value="{{ old('meta_title', $page->meta_title ?? '') }}"
                               class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        @error('meta_title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="meta_description" class="block text-sm font-medium text-gray-700 mb-1">Meta Description</label>
                        <textarea name="meta_description" id="meta_description" rows="2"
                                  class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('meta_description') border-red-500 @enderror">{{ old('meta_description', $page->meta_description ?? '') }}</textarea>
                        @error('meta_description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700 transition">
                            {{ isset($page) ? 'Update' : 'Create' }}
                        </button>
                        @if(isset($page))
                            <a href="{{ route('admin.pages.index', $blog->blog_key) }}"
                               class="text-gray-600 text-sm px-3 py-2 hover:text-gray-800">Cancel Edit</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <!-- Pages Table -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow overflow-hidden">
                @if(isset($pages) && $pages->count())
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600">
                                <tr>
                                    <th class="px-4 py-3 text-left">Title</th>
                                    <th class="px-4 py-3 text-left">Slug</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-left">Updated</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($pages as $p)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 font-medium text-gray-800">{{ $p->title }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $p->slug }}</td>
                                    <td class="px-4 py-3">
                                        @if($p->status === 'published')
                                            <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-green-100 text-green-700">Published</span>
                                        @elseif($p->status === 'draft')
                                            <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-yellow-100 text-yellow-700">Draft</span>
                                        @else
                                            <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-700">{{ $p->status }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-500 text-xs">
                                        {{ $p->updated_at->format('M d, Y') }}
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.pages.edit', [$blog->blog_key, $p]) }}"
                                           class="text-blue-600 hover:text-blue-800 mr-3">Edit</a>
                                        <form action="{{ route('admin.pages.destroy', [$blog->blog_key, $p]) }}"
                                              method="POST" class="inline"
                                              onsubmit="return confirm('Delete this page?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-8 text-gray-500 text-center">No pages yet.</div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('title').addEventListener('input', function() {
        const slugInput = document.getElementById('slug');
        if (!slugInput.dataset.manual) {
            slugInput.value = this.value
                .toLowerCase()
                .replace(/[^\w\s-]/g, '')
                .replace(/[\s_]+/g, '-')
                .replace(/^-+|-+$/g, '');
        }
    });
    document.getElementById('slug').addEventListener('input', function() {
        this.dataset.manual = 'true';
    });
</script>
@endsection
