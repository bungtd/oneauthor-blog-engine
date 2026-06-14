@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800">Comments</h1>
    </div>

    <!-- Status Filter -->
    <form method="GET" action="{{ route('admin.comments.index', $blog->blog_key) }}" class="bg-white rounded-lg shadow p-4">
        <div class="flex flex-wrap items-center gap-3">
            <label class="text-sm text-gray-600">Filter by status:</label>
            <a href="{{ route('admin.comments.index', $blog->blog_key) }}"
               class="px-3 py-1 rounded text-sm {{ !request('status') ? 'bg-gray-800 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                All
            </a>
            <a href="{{ route('admin.comments.index', [$blog->blog_key, 'status' => 'pending']) }}"
               class="px-3 py-1 rounded text-sm {{ request('status') === 'pending' ? 'bg-yellow-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                Pending
            </a>
            <a href="{{ route('admin.comments.index', [$blog->blog_key, 'status' => 'approved']) }}"
               class="px-3 py-1 rounded text-sm {{ request('status') === 'approved' ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                Approved
            </a>
            <a href="{{ route('admin.comments.index', [$blog->blog_key, 'status' => 'hidden']) }}"
               class="px-3 py-1 rounded text-sm {{ request('status') === 'hidden' ? 'bg-gray-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                Hidden
            </a>
            <a href="{{ route('admin.comments.index', [$blog->blog_key, 'status' => 'spam']) }}"
               class="px-3 py-1 rounded text-sm {{ request('status') === 'spam' ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                Spam
            </a>
        </div>
    </form>

    <!-- Comments Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        @if(isset($comments) && $comments->count())
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-4 py-3 text-left">Author</th>
                            <th class="px-4 py-3 text-left">Comment</th>
                            <th class="px-4 py-3 text-left">Article</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-left">Date</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($comments as $comment)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-800">{{ $comment->user?->name ?? 'Anonymous' }}</div>
                                <div class="text-xs text-gray-500">{{ $comment->user?->email ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-gray-700 max-w-xs">
                                <div class="truncate">{{ \Illuminate\Support\Str::limit($comment->body, 80) }}</div>
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                {{ \Illuminate\Support\Str::limit($comment->article?->title ?? '—', 40) }}
                            </td>
                            <td class="px-4 py-3">
                                @if($comment->status === 'approved')
                                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-green-100 text-green-700">Approved</span>
                                @elseif($comment->status === 'pending')
                                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-yellow-100 text-yellow-700">Pending</span>
                                @elseif($comment->status === 'hidden')
                                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-700">Hidden</span>
                                @elseif($comment->status === 'spam')
                                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-red-100 text-red-700">Spam</span>
                                @else
                                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-700">{{ $comment->status }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-500 text-xs">
                                {{ $comment->created_at->format('M d, Y H:i') }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($comment->status !== 'approved')
                                    <form action="{{ route('admin.comments.approve', [$blog->blog_key, $comment]) }}" method="POST" class="inline" title="Approve">
                                        @csrf
                                        <button type="submit" class="text-green-600 hover:text-green-800 mr-2">✓ Approve</button>
                                    </form>
                                @endif
                                @if($comment->status !== 'hidden')
                                    <form action="{{ route('admin.comments.hide', [$blog->blog_key, $comment]) }}" method="POST" class="inline" title="Hide">
                                        @csrf
                                        <button type="submit" class="text-gray-600 hover:text-gray-800 mr-2">Hide</button>
                                    </form>
                                @endif
                                @if($comment->status !== 'spam')
                                    <form action="{{ route('admin.comments.spam', [$blog->blog_key, $comment]) }}" method="POST" class="inline" title="Mark as Spam">
                                        @csrf
                                        <button type="submit" class="text-yellow-600 hover:text-yellow-800 mr-2">Spam</button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.comments.destroy', [$blog->blog_key, $comment]) }}"
                                      method="POST" class="inline"
                                      onsubmit="return confirm('Permanently delete this comment?')">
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
                {{ $comments->appends(request()->query())->links() }}
            </div>
        @else
            <div class="p-8 text-gray-500 text-center">No comments found.</div>
        @endif
    </div>
</div>
@endsection
