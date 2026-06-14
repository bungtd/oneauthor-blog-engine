<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\BlogResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $query = Media::where('blog_id', $blog->id)
            ->with('uploader:id,name');

        if ($request->filled('type')) {
            // Filter by mime type group: image, video, document, other
            $map = [
                'image'    => 'image/',
                'video'    => 'video/',
                'document' => ['application/', 'text/'],
            ];
            if ($request->type === 'image') {
                $query->where('mime_type', 'like', 'image/%');
            } elseif ($request->type === 'video') {
                $query->where('mime_type', 'like', 'video/%');
            } elseif ($request->type === 'document') {
                $query->where(function ($q) {
                    $q->where('mime_type', 'like', 'application/%')
                      ->orWhere('mime_type', 'like', 'text/%');
                });
            }
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('original_filename', 'like', '%'.$request->search.'%')
                  ->orWhere('alt_text', 'like', '%'.$request->search.'%');
            });
        }

        $media = $query->latest()->paginate(40);

        return view('admin.media.index', compact('media'));
    }

    public function create()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        return view('admin.media.create');
    }

    public function store(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'file'       => 'required|file|max:30720', // 30MB max
            'alt_text'   => 'nullable|string|max:255',
            'caption'    => 'nullable|string|max:500',
        ]);

        $file = $request->file('file');

        // Store in blog-specific directory
        $disk = config('filesystems.default', 'public');
        $directory = 'blogs/'.$blog->blog_key.'/media';
        $path = $file->store($directory, $disk);

        // Get image dimensions if applicable
        $width = null;
        $height = null;
        if (str_starts_with($file->getMimeType(), 'image/')) {
            try {
                [$width, $height] = getimagesize($file->getRealPath());
            } catch (\Exception $e) {
                // ignore
            }
        }

        $media = Media::create([
            'blog_id'           => $blog->id,
            'uploaded_by'       => $request->user()->id,
            'disk'              => $disk,
            'path'              => $path,
            'url'               => Storage::disk($disk)->url($path),
            'original_filename' => $file->getClientOriginalName(),
            'mime_type'         => $file->getMimeType(),
            'size'              => $file->getSize(),
            'width'             => $width,
            'height'            => $height,
            'alt_text'          => $validated['alt_text'] ?? null,
            'caption'           => $validated['caption'] ?? null,
        ]);

        return redirect()->route('admin.media.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Media uploaded.');
    }

    public function edit($blogKey, Media $media)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        return view('admin.media.edit', compact('media'));
    }

    public function update(Request $request, $blogKey, Media $media)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'alt_text'     => 'nullable|string|max:255',
            'caption'      => 'nullable|string|max:500',
            'source_url'   => 'nullable|url|max:2048',
            'creator_name' => 'nullable|string|max:255',
            'license_note' => 'nullable|string|max:255',
        ]);

        $media->update($validated);

        return redirect()->route('admin.media.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Media updated.');
    }

    public function destroy($blogKey, Media $media)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        // Delete the file from storage
        if ($media->disk && $media->path) {
            Storage::disk($media->disk)->delete($media->path);
        }

        $media->delete();

        return redirect()->route('admin.media.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Media deleted.');
    }
}
