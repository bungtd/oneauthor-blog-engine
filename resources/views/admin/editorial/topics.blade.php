@extends('layouts.admin')
@section('content')
<div>
    <h1 class="text-xl font-bold text-gray-900 mb-6">Topic Candidates</h1>
    <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
        @if($topics->count())
        <table class="w-full text-sm"><thead><tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase"><th class="px-3 py-2">Title</th><th class="px-3 py-2">Reader Problem</th><th class="px-3 py-2">Score</th><th class="px-3 py-2">Risk</th><th class="px-3 py-2">Status</th><th class="px-3 py-2"></th></tr></thead>
        <tbody class="divide-y divide-gray-50">@foreach($topics as $t)
        <tr class="hover:bg-gray-50">
            <td class="px-3 py-2 font-medium max-w-xs truncate">{{ $t->title }}</td>
            <td class="px-3 py-2 text-gray-500 text-xs max-w-xs truncate">{{ Str::limit($t->reader_problem, 80) }}</td>
            <td class="px-3 py-2"><span class="badge {{ $t->usefulness_score>=85?'badge-green':($t->usefulness_score>=70?'badge-yellow':'badge-red') }}">{{ $t->usefulness_score }}</span></td>
            <td class="px-3 py-2"><span class="badge {{ $t->risk_level==='high'?'badge-red':'badge-gray' }}">{{ $t->risk_level }}</span></td>
            <td class="px-3 py-2 text-xs">{{ $t->status }}</td>
            <td class="px-3 py-2">@if($t->status==='candidate')<form action="{{ route('admin.editorial.topics.approve',[$blog->blog_key,$t]) }}" method="POST" class="inline">@csrf<button class="text-xs text-blue-600 hover:underline mr-2">Approve</button></form><button onclick="document.getElementById('reject-{{$t->id}}').classList.toggle('hidden')" class="text-xs text-red-600 hover:underline">Reject</button><form id="reject-{{$t->id}}" action="{{ route('admin.editorial.topics.reject',[$blog->blog_key,$t]) }}" method="POST" class="hidden mt-1">@csrf<input type="text" name="reason" placeholder="Reason" class="input text-xs w-32 mr-1"><button class="text-xs text-red-600">OK</button></form>@endif</td>
        </tr>@endforeach</tbody></table>
        @else<p class="p-6 text-gray-400 text-sm text-center">No topics yet. Run Discover Topics.</p>@endif
    </div>
    <div class="mt-4">{{ $topics->links() }}</div>
</div>
@endsection
