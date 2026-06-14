@extends('layouts.admin')

@section('content')
<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-bold text-gray-900">AI Article Planner</h1>
        <div class="flex items-center gap-2">
            <form action="{{ route('admin.ai.planner.generate', $blog->blog_key) }}" method="POST">
                @csrf
                <input type="hidden" name="days" value="7">
                <button type="submit" class="btn btn-primary btn-sm">Generate 7-Day Plan</button>
            </form>
            <a href="{{ request()->url() }}" class="btn btn-outline btn-sm text-xs">Refresh</a>
            <form action="{{ route('admin.ai.queue.execute', $blog->blog_key) }}" method="POST" class="inline">@csrf<button class="btn btn-outline btn-sm">Execute Approved</button></form>
            <form action="{{ route('admin.ai.planner.generate', $blog->blog_key) }}" method="POST" class="inline">@csrf<input type="hidden" name="days" value="1"><button class="btn btn-outline btn-sm">1-Day</button></form>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 mb-6">
        @foreach(['planned','approved','writing','drafted','quality_checked','needs_review','scheduled','published','rejected','failed'] as $status)
        <div class="stat-card text-center">
            <div class="text-xs text-gray-500 capitalize">{{ str_replace('_',' ',$status) }}</div>
            <div class="text-lg font-bold text-gray-900">{{ $statusCounts[$status] ?? 0 }}</div>
        </div>
        @endforeach
    </div>

    <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-gray-100 text-left text-xs text-gray-500 uppercase tracking-wider"><th class="px-3 py-2.5">Date</th><th class="px-3 py-2.5">Title</th><th class="px-3 py-2.5">Category</th><th class="px-3 py-2.5">Risk</th><th class="px-3 py-2.5">Score</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($plans as $plan)
                <tr class="hover:bg-gray-50">
                    <td class="px-3 py-2 text-gray-500 text-xs">{{ $plan->planned_date->format('M d') }}</td>
                    <td class="px-3 py-2 font-medium text-gray-900 max-w-[200px] truncate">{{ \Str::limit($plan->title, 40) }}</td>
                    <td class="px-3 py-2 text-gray-500 text-xs">{{ $plan->category->name ?? '—' }}</td>
                    <td class="px-3 py-2">
                        <span class="badge {{ $plan->risk_level==='high'?'badge-red':($plan->risk_level==='medium'?'badge-yellow':'badge-green') }}">{{ $plan->risk_level }}</span>
                    </td>
                    <td class="px-3 py-2 text-gray-900 text-xs">{{ $plan->quality_score ?? '—' }}</td>
                    <td class="px-3 py-2"><span class="badge badge-gray">{{ $plan->status }}</span></td>
                    <td class="px-3 py-2">
                        @if(in_array($plan->status,['planned','needs_review']))
                        <form action="{{ route('admin.ai.planner.approve',[$blog->blog_key,$plan]) }}" method="POST" class="inline">@csrf<button class="text-xs text-blue-600 hover:underline mr-2">Approve</button></form>
                        <form action="{{ route('admin.ai.planner.reject',[$blog->blog_key,$plan]) }}" method="POST" class="inline">@csrf<button class="text-xs text-red-600 hover:underline">Reject</button></form>
                        @endif
                        @if($plan->status==='rejected')
                        <form action="{{ route('admin.ai.planner.regenerate',[$blog->blog_key,$plan]) }}" method="POST" class="inline">@csrf<button class="text-xs text-blue-600 hover:underline">Regenerate</button></form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-gray-100">{{ $plans->links() }}</div>
    </div>
</div>
@endsection
