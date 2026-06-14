<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiExecutionLog;
use App\Services\BlogResolver;

class AiLogsController extends Controller
{
    public function index()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $logs = AiExecutionLog::where('blog_id', $blog->id)
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return view('admin.ai.logs', compact('blog', 'logs'));
    }
}
