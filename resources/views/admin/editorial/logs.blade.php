@extends('layouts.admin')
@section('content')
<div>
    <h1 class="text-xl font-bold text-gray-900 mb-6">Editorial Pipeline Logs</h1>
    <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
        @if($logs->count())
        <table class="w-full text-sm"><thead><tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase"><th class="px-3 py-2">Time</th><th class="px-3 py-2">Step</th><th class="px-3 py-2">Message</th></tr></thead>
        <tbody class="divide-y divide-gray-50">@foreach($logs as $l)
        <tr><td class="px-3 py-1.5 text-xs text-gray-500 w-40">{{ $l->created_at->format('M d H:i:s') }}</td><td class="px-3 py-1.5 text-xs text-gray-400 w-20">{{ $l->step }}</td><td class="px-3 py-1.5 text-xs {{ $l->level==='error'?'text-red-600':'text-gray-700' }}">{{ $l->message }}</td></tr>@endforeach</tbody></table>
        @else<p class="p-6 text-gray-400 text-sm text-center">No logs.</p>@endif
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</div>
@endsection
