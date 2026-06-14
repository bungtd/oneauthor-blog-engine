@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-gray-800">Statistics</h1>

    <!-- Overview Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-sm text-gray-500">Total Views (All Time)</div>
            <div class="text-2xl font-bold text-gray-800">{{ number_format($totalViews ?? 0) }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-sm text-gray-500">Views Today</div>
            <div class="text-2xl font-bold text-blue-600">{{ number_format($viewsToday ?? 0) }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-sm text-gray-500">Total Articles</div>
            <div class="text-2xl font-bold text-gray-800">{{ number_format($articleCount ?? 0) }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-sm text-gray-500">Total Comments</div>
            <div class="text-2xl font-bold text-gray-800">{{ number_format($commentCount ?? 0) }}</div>
        </div>
    </div>

    <!-- Top Articles -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Top Articles (by Views)</h2>
            @if(isset($topArticles) && count($topArticles))
                <div class="space-y-3">
                    @foreach($topArticles as $index => $article)
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="text-sm font-bold text-gray-400 w-5">{{ $index + 1 }}.</span>
                            <span class="text-sm text-gray-700 truncate">{{ \Illuminate\Support\Str::limit($article->title, 40) }}</span>
                        </div>
                        <span class="text-sm text-gray-500 whitespace-nowrap ml-3">{{ number_format($article->views ?? 0) }} views</span>
                    </div>
                    @endforeach
                </div>
            @else
                <p class="text-gray-500 text-sm">No data available yet.</p>
            @endif
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Recent Activity</h2>
            @if(isset($recentActivity) && count($recentActivity))
                <div class="space-y-3">
                    @foreach($recentActivity as $activity)
                    <div class="flex items-center gap-3 text-sm">
                        <span class="text-xs text-gray-400 whitespace-nowrap">{{ $activity->created_at->format('M d, H:i') }}</span>
                        <span class="text-gray-700">{{ $activity->description }}</span>
                    </div>
                    @endforeach
                </div>
            @else
                <p class="text-gray-500 text-sm">No recent activity.</p>
            @endif
        </div>
    </div>

    <!-- Quick Stats by Category -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Articles by Category</h2>
        @if(isset($categoryStats) && count($categoryStats))
            <div class="space-y-3">
                @foreach($categoryStats as $stat)
                <div class="flex items-center gap-3">
                    <span class="text-sm text-gray-700 w-32 truncate">{{ $stat->name ?? 'Uncategorized' }}</span>
                    <div class="flex-1 bg-gray-200 rounded-full h-3 overflow-hidden">
                        @php $pct = $articleCount > 0 ? ($stat->count / $articleCount) * 100 : 0; @endphp
                        <div class="bg-blue-500 h-3 rounded-full" style="width: {{ max($pct, 2) }}%"></div>
                    </div>
                    <span class="text-sm text-gray-500 whitespace-nowrap">{{ $stat->count }} articles</span>
                </div>
                @endforeach
            </div>
        @else
            <p class="text-gray-500 text-sm">No data available yet.</p>
        @endif
    </div>

    <!-- Placeholder for Future Charts -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Views Over Time</h2>
        <div class="text-center py-8 text-gray-400">
            <p class="text-sm">Detailed charts and analytics coming soon.</p>
        </div>
    </div>
</div>
@endsection
