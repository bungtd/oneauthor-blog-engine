@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800">Subscribers</h1>
    </div>

    <!-- Status Filter -->
    <form method="GET" action="{{ route('admin.subscribers.index', $blog->blog_key) }}" class="bg-white rounded-lg shadow p-4">
        <div class="flex flex-wrap items-center gap-3">
            <label class="text-sm text-gray-600">Filter by status:</label>
            <a href="{{ route('admin.subscribers.index', $blog->blog_key) }}"
               class="px-3 py-1 rounded text-sm {{ !request('status') ? 'bg-gray-800 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                All
            </a>
            <a href="{{ route('admin.subscribers.index', [$blog->blog_key, 'status' => 'active']) }}"
               class="px-3 py-1 rounded text-sm {{ request('status') === 'active' ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                Active
            </a>
            <a href="{{ route('admin.subscribers.index', [$blog->blog_key, 'status' => 'unsubscribed']) }}"
               class="px-3 py-1 rounded text-sm {{ request('status') === 'unsubscribed' ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                Unsubscribed
            </a>
        </div>
    </form>

    <!-- Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-sm text-gray-500">Total Subscribers</div>
            <div class="text-2xl font-bold text-gray-800">{{ $totalSubscribers ?? 0 }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-sm text-gray-500">Active</div>
            <div class="text-2xl font-bold text-green-600">{{ $activeSubscribers ?? 0 }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-sm text-gray-500">Unsubscribed</div>
            <div class="text-2xl font-bold text-red-600">{{ $unsubscribedSubscribers ?? 0 }}</div>
        </div>
    </div>

    <!-- Subscribers Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        @if(isset($subscribers) && $subscribers->count())
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-4 py-3 text-left">Email</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-left">Subscribed</th>
                            <th class="px-4 py-3 text-left">Unsubscribed</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($subscribers as $subscriber)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $subscriber->email }}</td>
                            <td class="px-4 py-3">
                                @if($subscriber->status === 'active')
                                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-green-100 text-green-700">Active</span>
                                @elseif($subscriber->status === 'unsubscribed')
                                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-red-100 text-red-700">Unsubscribed</span>
                                @else
                                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-700">{{ $subscriber->status }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-500 text-xs">
                                {{ $subscriber->subscribed_at ? $subscriber->subscribed_at->format('M d, Y H:i') : '—' }}
                            </td>
                            <td class="px-4 py-3 text-gray-500 text-xs">
                                {{ $subscriber->unsubscribed_at ? $subscriber->unsubscribed_at->format('M d, Y H:i') : '—' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-gray-200">
                {{ $subscribers->appends(request()->query())->links() }}
            </div>
        @else
            <div class="p-8 text-gray-500 text-center">No subscribers found.</div>
        @endif
    </div>
</div>
@endsection
