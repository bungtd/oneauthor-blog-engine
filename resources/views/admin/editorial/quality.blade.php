@extends('layouts.admin')
@section('content')
<div>
    <h1 class="text-xl font-bold text-gray-900 mb-6">Quality Review</h1>
    @php $drafts = \App\Models\EditorialArticleDraft::where('blog_id', $blog->id)->with('topic')->latest()->paginate(20) @endphp
    @foreach($drafts as $draft)
    @php
        $gate = app(\App\Services\Editorial\EditorialQualityGateV2::class);
        $eval = $draft->topic ? $gate->evaluate($draft, $draft->topic) : null;
    @endphp
    <div class="bg-white border border-gray-100 rounded-lg p-4 mb-4">
        <div class="flex items-center justify-between mb-2">
            <h3 class="font-medium text-sm">{{ $draft->title }}</h3>
            <span class="badge {{ $eval && $eval['total_score']>=85?'badge-green':($eval&&$eval['total_score']>=70?'badge-yellow':'badge-red') }}">{{ $eval['total_score'] ?? '—' }}/100</span>
        </div>
        @if($eval)
        <div class="grid grid-cols-3 md:grid-cols-5 gap-1 mb-2 text-[10px] text-gray-500">
            <span>Helpful: {{ $eval['scores']['helpfulness'] ?? 0 }}</span>
            <span>Reader: {{ $eval['scores']['reader_problem'] ?? 0 }}</span>
            <span>Sources: {{ $eval['scores']['source_reliability'] ?? 0 }}</span>
            <span>Claims: {{ $eval['scores']['claim_support'] ?? 0 }}</span>
            <span>Links: {{ $eval['scores']['internal_linking'] ?? 0 }}</span>
            <span>Images: {{ $eval['scores']['image_usefulness'] ?? 0 }}</span>
            <span>SEO: {{ $eval['scores']['seo'] ?? 0 }}</span>
            <span>Read: {{ $eval['scores']['readability'] ?? 0 }}</span>
            <span>Safety: {{ $eval['scores']['safety'] ?? 0 }}</span>
            <span>Orig: {{ $eval['scores']['originality'] ?? 0 }}</span>
        </div>
        @endif
        <p class="text-xs font-medium {{ $eval&&str_contains($eval['decision'],'review')?'text-yellow-700':'text-gray-700' }}">Decision: {{ $eval['decision'] ?? '—' }}</p>
        @if(!empty($eval['problems']))
        <ul class="mt-1 text-[11px] text-red-600 space-y-0.5">
            @foreach(array_slice($eval['problems'],0,5) as $p)<li>⚠ {{ $p }}</li>@endforeach
        </ul>
        @endif
    </div>
    @endforeach
    @if($drafts->isEmpty())<p class="text-gray-400 text-sm text-center py-10">No drafts to review.</p>@endif
    <div class="mt-4">{{ $drafts->links() }}</div>
</div>
@endsection
