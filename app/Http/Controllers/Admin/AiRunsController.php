<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiArticleRun;
use App\Services\BlogResolver;

class AiRunsController extends Controller
{
    public function index()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $runs = AiArticleRun::where('blog_id', $blog->id)
            ->with(['provider', 'model'])
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return view('admin.ai.runs', compact('blog', 'runs'));
    }
}
