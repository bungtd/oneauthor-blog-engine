@extends('layouts.admin')
@section('content')
<div>
    <h1 class="text-xl font-bold text-gray-900 mb-6">AI Runs</h1>
    <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-gray-100 text-left text-xs text-gray-500 uppercase tracking-wider"><th class="px-3 py-2.5">ID</th><th class="px-3 py-2.5">Provider</th><th class="px-3 py-2.5">Model</th><th class="px-3 py-2.5">Type</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Tokens</th><th class="px-3 py-2.5">Duration</th><th class="px-3 py-2.5">Error</th></tr></thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($runs as $run)
                <tr class="hover:bg-gray-50">
                    <td class="px-3 py-2 text-xs text-gray-500">#{{ $run->id }}</td>
                    <td class="px-3 py-2 text-gray-700">{{ $run->provider->name ?? '—' }}</td>
                    <td class="px-3 py-2 text-gray-700 text-xs">{{ $run->model->display_name ?? '—' }}</td>
                    <td class="px-3 py-2 text-xs text-gray-500">{{ $run->run_type }}</td>
                    <td class="px-3 py-2"><span class="badge {{ $run->status==='completed'?'badge-green':'badge-red' }}">{{ $run->status }}</span></td>
                    <td class="px-3 py-2 text-xs text-gray-500">{{ $run->total_tokens ?? '—' }}</td>
                    <td class="px-3 py-2 text-xs text-gray-500">{{ $run->duration_ms ? $run->duration_ms.'ms' : '—' }}</td>
                    <td class="px-3 py-2 text-xs text-red-500 max-w-[150px] truncate">{{ \Str::limit($run->error_message,50) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-gray-100">{{ $runs->links() }}</div>
    </div>
</div>
@endsection
