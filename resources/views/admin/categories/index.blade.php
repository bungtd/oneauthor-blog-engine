@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800">Categories</h1>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Category Form -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">{{ isset($category) ? 'Edit Category' : 'Create Category' }}</h2>
                <form action="{{ isset($category) ? route('admin.categories.update', [$blog->blog_key, $category]) : route('admin.categories.store', $blog->blog_key) }}" method="POST" class="space-y-4">
                    @csrf
                    @if(isset($category)) @method('PUT') @endif

                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Name *</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $category->name ?? '') }}" required
                               class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('name') border-red-500 @enderror">
                        @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="slug" class="block text-sm font-medium text-gray-700 mb-1">Slug</label>
                        <input type="text" name="slug" id="slug" value="{{ old('slug', $category->slug ?? '') }}"
                               placeholder="Auto-generated from name"
                               class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('slug') border-red-500 @enderror">
                        @error('slug') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea name="description" id="description" rows="3"
                                  class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('description') border-red-500 @enderror">{{ old('description', $category->description ?? '') }}</textarea>
                        @error('description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="color" class="block text-sm font-medium text-gray-700 mb-1">Color</label>
                        <div class="flex gap-2">
                            <input type="color" name="color" id="color" value="{{ old('color', $category->color ?? '#3B82F6') }}"
                                   class="h-9 w-9 border border-gray-300 rounded cursor-pointer">
                            <input type="text" name="color" id="color_hex" value="{{ old('color', $category->color ?? '#3B82F6') }}"
                                   class="flex-1 border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   oninput="document.getElementById('color').value = this.value"
                                   onchange="document.getElementById('color').value = this.value">
                        </div>
                        @error('color') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="sort_order" class="block text-sm font-medium text-gray-700 mb-1">Sort Order</label>
                            <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}"
                                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            @error('sort_order') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex items-end pb-1">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="is_visible" value="1" {{ old('is_visible', $category->is_visible ?? true) ? 'checked' : '' }}
                                       class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="text-sm text-gray-700">Visible</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700 transition">
                            {{ isset($category) ? 'Update' : 'Create' }}
                        </button>
                        @if(isset($category))
                            <a href="{{ route('admin.categories.index', $blog->blog_key) }}"
                               class="text-gray-600 text-sm px-3 py-2 hover:text-gray-800">Cancel Edit</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <!-- Categories Table -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow overflow-hidden">
                @if(isset($categories) && $categories->count())
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600">
                                <tr>
                                    <th class="px-4 py-3 text-left">Name</th>
                                    <th class="px-4 py-3 text-left">Slug</th>
                                    <th class="px-4 py-3 text-left">Articles</th>
                                    <th class="px-4 py-3 text-left">Visible</th>
                                    <th class="px-4 py-3 text-left">Order</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($categories as $cat)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 font-medium text-gray-800">
                                        <span class="inline-block w-3 h-3 rounded-full mr-2 align-middle" style="background-color: {{ $cat->color ?? '#3B82F6' }}"></span>
                                        {{ $cat->name }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $cat->slug }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $cat->articles_count ?? 0 }}</td>
                                    <td class="px-4 py-3">
                                        @if($cat->is_visible)
                                            <span class="text-green-600">✓</span>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $cat->sort_order }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.categories.index', [$blog->blog_key, 'edit_id' => $cat->id]) }}"
                                           class="text-blue-600 hover:text-blue-800 mr-3">Edit</a>
                                        <form action="{{ route('admin.categories.destroy', [$blog->blog_key, $cat]) }}"
                                              method="POST" class="inline"
                                              onsubmit="return confirm('Delete this category?')">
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
                    <div class="p-8 text-gray-500 text-center">No categories yet.</div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('color').addEventListener('input', function() {
        document.getElementById('color_hex').value = this.value;
    });
</script>
@endsection
