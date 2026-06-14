@extends('layouts.admin')
@section('content')
<div>
    <h1 class="text-xl font-bold text-gray-900 mb-6">AI Article Queue</h1>
    <div class="flex flex-wrap gap-2 mb-4 text-sm">
        @foreach(['all','planned','approved','writing','drafted','quality_checked','needs_review','scheduled','published','rejected','failed'] as $s)
        <a href="?status={{ $s }}" class="px-3 py-1 rounded {{ $statusFilter===$s?'bg-gray-900 text-white':'bg-gray-100 text-gray-600 hover:bg-gray-200' }} capitalize">{{ str_replace('_',' ',$s) }}</a>
        @endforeach
    </div>
    <form action="{{ route('admin.ai.queue.execute', $blog->blog_key) }}" method="POST">
        @csrf
        <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
            <table class="w-full text-sm">
                <thead><tr class="border-b border-gray-100 text-left text-xs text-gray-500 uppercase tracking-wider"><th class="px-3 py-2.5 w-8"><input type="checkbox" onclick="document.querySelectorAll('.plan-cb').forEach(c=>c.checked=this.checked)"></th><th class="px-3 py-2.5">Title</th><th class="px-3 py-2.5">Category</th><th class="px-3 py-2.5">Risk</th><th class="px-3 py-2.5">Score</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Article</th></tr></thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($queue as $plan)
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 py-2"><input type="checkbox" name="ids[]" value="{{ $plan->id }}" class="plan-cb rounded"></td>
                        <td class="px-3 py-2 font-medium text-gray-900 max-w-[200px] truncate">{{ \Str::limit($plan->title,40) }}</td>
                        <td class="px-3 py-2 text-gray-500 text-xs">{{ $plan->category->name ?? '—' }}</td>
                        <td class="px-3 py-2"><span class="badge {{ $plan->risk_level==='high'?'badge-red':'badge-green' }}">{{ $plan->risk_level }}</span></td>
                        <td class="px-3 py-2 text-xs">{{ $plan->quality_score ?? '—' }}</td>
                        <td class="px-3 py-2"><span class="badge badge-gray">{{ $plan->status }}</span></td>
                        <td class="px-3 py-2 text-xs text-gray-400">{{ $plan->article_id ? '#'.$plan->article_id : '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="px-4 py-3 border-t border-gray-100 flex justify-between items-center">
                <button type="submit" class="btn btn-primary btn-sm">Execute Selected</button>
                <div>{{ $queue->links() }}</div>
            </div>
        </div>
    </form>
</div>
@endsection
