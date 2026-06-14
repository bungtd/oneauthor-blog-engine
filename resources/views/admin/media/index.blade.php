@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800">Media Library</h1>
    </div>

    <!-- Upload Form -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Upload New Media</h2>
        <form action="{{ route('admin.media.store', $blog->blog_key) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-blue-400 transition cursor-pointer"
                 id="drop-zone">
                <div class="text-4xl mb-2">🖼</div>
                <p class="text-gray-600 text-sm">Drag and drop files here, or click to browse</p>
                <p class="text-xs text-gray-400 mt-1">Supported: JPG, PNG, GIF, WebP, SVG, PDF (Max 10MB)</p>
                <input type="file" name="file" id="file-input" class="hidden" accept="image/*,.pdf,.svg">
            </div>
            @error('file') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="alt_text" class="block text-sm font-medium text-gray-700 mb-1">Alt Text</label>
                    <input type="text" name="alt_text" id="alt_text" value="{{ old('alt_text') }}"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label for="caption" class="block text-sm font-medium text-gray-700 mb-1">Caption</label>
                    <input type="text" name="caption" id="caption" value="{{ old('caption') }}"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>

            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700 transition">
                Upload
            </button>
        </form>
    </div>

    <!-- Media Grid -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">
            Media Files
            @if(isset($media) && $media->count())
                <span class="text-sm font-normal text-gray-500">({{ $media->total() }} items)</span>
            @endif
        </h2>

        @if(isset($media) && $media->count())
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-4">
                @foreach($media as $item)
                <div class="group relative border border-gray-200 rounded-lg overflow-hidden bg-gray-50 hover:shadow-md transition">
                    @if(\Illuminate\Support\Str::startsWith($item->mime_type, 'image/'))
                        <div class="aspect-square bg-gray-100 flex items-center justify-center overflow-hidden">
                            <img src="{{ $item->url }}" alt="{{ $item->alt_text ?? $item->original_filename }}"
                                 class="object-cover w-full h-full" loading="lazy">
                        </div>
                    @else
                        <div class="aspect-square bg-gray-100 flex items-center justify-center">
                            <div class="text-center text-gray-400">
                                <div class="text-3xl">📄</div>
                                <div class="text-xs mt-1">{{ $item->mime_type }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="p-2">
                        <div class="text-xs text-gray-700 truncate" title="{{ $item->original_filename }}">
                            {{ $item->original_filename }}
                        </div>
                        <div class="text-xs text-gray-400">{{ $item->width }}×{{ $item->height }} · {{ number_format($item->size / 1024, 1) }} KB</div>
                    </div>

                    <!-- Hover actions -->
                    <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-40 transition flex items-center justify-center opacity-0 group-hover:opacity-100">
                        <div class="flex gap-2">
                            <a href="{{ $item->url }}" target="_blank" class="bg-white text-gray-800 p-2 rounded-full shadow hover:bg-gray-100 text-xs" title="View">
                                👁
                            </a>
                            <button onclick="navigator.clipboard.writeText('{{ $item->url }}')"
                                    class="bg-white text-gray-800 p-2 rounded-full shadow hover:bg-gray-100 text-xs" title="Copy URL">
                                📋
                            </button>
                            <form action="{{ route('admin.media.destroy', [$blog->blog_key, $item]) }}" method="POST"
                                  onsubmit="return confirm('Delete this media file?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="bg-white text-red-600 p-2 rounded-full shadow hover:bg-red-50 text-xs" title="Delete">
                                    🗑
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="border-t border-gray-200 pt-4">
                {{ $media->appends(request()->query())->links() }}
            </div>
        @else
            <div class="text-center py-12 text-gray-500">
                <div class="text-4xl mb-3">📁</div>
                <p>No media files yet. Upload your first image above.</p>
            </div>
        @endif
    </div>
</div>

<script>
    // Drag and drop + click to upload
    const dropZone = document.getElementById('drop-zone');
    const fileInput = document.getElementById('file-input');

    dropZone.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', () => {
        if (fileInput.files.length) {
            dropZone.querySelector('p:first-of-type').textContent = fileInput.files[0].name;
        }
    });

    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('border-blue-500', 'bg-blue-50');
    });
    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('border-blue-500', 'bg-blue-50');
    });
    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('border-blue-500', 'bg-blue-50');
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            dropZone.querySelector('p:first-of-type').textContent = e.dataTransfer.files[0].name;
        }
    });
</script>
@endsection
