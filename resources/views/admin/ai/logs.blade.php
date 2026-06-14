@extends('layouts.admin')
@section('content')
<div>
    <h1 class="text-xl font-bold text-gray-900 mb-6">AI Execution Logs</h1>
    <p class="text-xs text-gray-400 mb-4">API keys and full prompts are never stored here.</p>
    <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-gray-100 text-left text-xs text-gray-500 uppercase tracking-wider"><th class="px-3 py-2.5">Time</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Message</th><th class="px-3 py-2.5">Detail</th></tr></thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($logs as $log)
                <tr class="hover:bg-gray-50">
                    <td class="px-3 py-2 text-xs text-gray-500 whitespace-nowrap">{{ $log->created_at->format('M d H:i') }}</td>
                    <td class="px-3 py-2"><span class="badge {{ $log->status==='completed'?'badge-green':'badge-red' }}">{{ $log->status }}</span></td>
                    <td class="px-3 py-2 text-gray-700">{{ $log->message }}</td>
                    <td class="px-3 py-2 text-xs text-gray-400 max-w-[200px] truncate">{{ \Str::limit($log->error_detail,60) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-gray-100">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
