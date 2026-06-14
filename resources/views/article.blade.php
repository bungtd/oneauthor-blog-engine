@extends('layouts.public')
@section('title', $article->meta_title ?: $article->title)
@section('meta_description', $article->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($article->excerpt ?? $article->content_html), 160))
@section('meta')
    @if($article->canonical_url)<link rel="canonical" href="{{ $article->canonical_url }}">@endif
    <meta name="robots" content="{{ $article->robots_meta ?? 'index,follow' }}">
    @include('components.seo-jsonld', ['article' => $article, 'blog' => $blog, 'category' => $category])
@endsection

@section('content')
<article>

    <header class="max-w-3xl mx-auto px-5 pt-10 pb-8">
        <nav class="flex items-center gap-1.5 text-xs text-[#6B6762] mb-6" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#2D5A3F]">Home</a><span>/</span>
            <a href="{{ route('category.show', $category->slug) }}" class="hover:text-[#2D5A3F]">{{ $category->name }}</a>
        </nav>
        <span class="category-label">{{ $category->name }}</span>
        <h1 class="mt-2 text-2xl md:text-4xl font-bold text-[#1a1a1a] leading-tight font-display">{{ $article->title }}</h1>
        @if($article->excerpt)<p class="mt-3 text-lg text-[#6B6762] leading-relaxed">{{ $article->excerpt }}</p>@endif
        <div class="flex flex-wrap items-center gap-3 mt-5 text-sm text-[#6B6762]">
            <span class="font-semibold text-[#1a1a1a]">{{ $article->author->name ?? 'Editor' }}</span>
            <span class="text-[#D4CEC3]">|</span>
            <time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->format('F j, Y') }}</time>
            @if($article->updated_content_at && $article->updated_content_at->gt($article->published_at))
            <span class="text-[#D4CEC3]">|</span><span>Updated {{ $article->updated_content_at->format('F j, Y') }}</span>
            @endif
        </div>
        @php $cc=$article->comments()->where('status','approved')->count(); $lc=$article->likes()->count(); @endphp
        @if($cc>0||$lc>0)
        <div class="flex items-center gap-4 mt-3 text-sm text-[#6B6762]">@if($cc>0)<span>{{ $cc }} comment{{ $cc>1?'s':'' }}</span>@endif @if($lc>0)<span>{{ $lc }} like{{ $lc>1?'s':'' }}</span>@endif</div>
        @endif
    </header>

    @if($article->featuredMedia)
    <div class="max-w-4xl mx-auto px-5 mb-10">
        <img src="{{ $article->featuredMedia->url }}" alt="{{ $article->featuredMedia->alt_text ?? $article->title }}" class="w-full rounded-2xl object-cover max-h-[500px]" loading="eager">
        @if($article->image_caption||$article->image_source_url)
        <p class="mt-3 text-xs text-[#6B6762] text-center italic">{{ $article->image_caption }}@if($article->image_source_url) @if($article->image_caption) &middot; @endif Source: <a href="{{ $article->image_source_url }}" class="text-[#2D5A3F] hover:underline" target="_blank" rel="noopener">{{ parse_url($article->image_source_url,PHP_URL_HOST)?:'link' }}</a>@endif</p>
        @endif
    </div>
    @endif

    @php $adT=$blog->adspaces->firstWhere('placement_key','article_top'); @endphp
    @if($adT&&$adT->is_active&&$adT->adCodes->isNotEmpty())<div class="max-w-3xl mx-auto px-5 mb-10 text-center">@foreach($adT->adCodes as $c){!! $c->code !!}@endforeach</div>@endif

    <div class="prose px-5">{!! $article->content_html !!}</div>

    @php $adB=$blog->adspaces->firstWhere('placement_key','article_bottom'); @endphp
    @if($adB&&$adB->is_active&&$adB->adCodes->isNotEmpty())<div class="max-w-3xl mx-auto px-5 my-10 text-center">@foreach($adB->adCodes as $c){!! $c->code !!}@endforeach</div>@endif

    {{-- FAQ — bottom border only, no card --}}
    @if($article->faq_json)
    @php $faqs=json_decode($article->faq_json,true); @endphp
    @if(is_array($faqs)&&count($faqs))
    <section class="max-w-3xl mx-auto px-5 mt-14">
        <h2 class="text-xl font-bold text-[#1a1a1a] font-display mb-6">Frequently Asked Questions</h2>
        <div class="divide-y divide-[#E8E3D9]">
            @foreach($faqs as $faq)
            <details class="group">
                <summary class="py-4 cursor-pointer font-medium text-[#1a1a1a] flex items-center justify-between select-none">
                    <span>{{ $faq['question']??'' }}</span>
                    <svg class="w-5 h-5 text-[#8BA888] group-open:rotate-180 transition-transform flex-shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </summary>
                <div class="pb-4 text-[#6B6762] leading-relaxed">{!! $faq['answer']??'' !!}</div>
            </details>
            @endforeach
        </div>
    </section>
    @endif
    @endif

    {{-- Sources — subtle bg, no border --}}
    @if($article->sources_json)
    @php $sources=json_decode($article->sources_json,true); @endphp
    @if(is_array($sources)&&count($sources))
    <section class="max-w-3xl mx-auto px-5 mt-14">
        <div class="bg-[#F9F6F0] rounded-lg p-6">
            <h2 class="text-sm font-bold text-[#6B6762] uppercase tracking-wider mb-3">Sources &amp; References</h2>
            <ol class="space-y-1.5 text-sm text-[#6B6762] list-decimal list-inside">
                @foreach($sources as $s)<li>@if(!empty($s['url']))<a href="{{ $s['url'] }}" target="_blank" rel="noopener" class="text-[#2D5A3F] hover:underline font-medium">{{ $s['title']??$s['url'] }}</a>@else{{ $s['title']??'Untitled' }}@endif @if(!empty($s['description']))&mdash; <span class="text-[#8A8580]">{{ $s['description'] }}</span>@endif</li>@endforeach
            </ol>
        </div>
    </section>
    @endif
    @endif

    {{-- Actions --}}
    <div class="max-w-3xl mx-auto px-5 mt-14 pt-6 border-t border-[#E8E3D9] flex items-center gap-3">
        @auth<form action="{{ route('like.toggle',$article->id) }}" method="POST">@csrf<button class="btn btn-outline btn-sm">Like</button></form>@else<a href="{{ route('login') }}" class="btn btn-outline btn-sm">Like</a>@endauth
        <button onclick="navigator.clipboard.writeText(window.location.href);var t=this;t.textContent='Copied!';setTimeout(()=>t.textContent='Share',2000)" class="btn btn-outline btn-sm">Share</button>
    </div>

    {{-- Related --}}
    @if($relatedArticles->isNotEmpty())
    <section class="max-w-3xl mx-auto px-5 mt-14">
        <h2 class="text-lg font-bold text-[#1a1a1a] font-display mb-4">Related Guides</h2>
        <div class="divide-y divide-[#E8E3D9]">@foreach($relatedArticles as $r)<x-public.article-card :article="$r" />@endforeach</div>
    </section>
    @endif

    {{-- Comments — bottom border divider, no card --}}
    <section class="max-w-3xl mx-auto px-5 mt-14">
        <h2 class="text-lg font-bold text-[#1a1a1a] font-display mb-6">Comments</h2>
        @auth
        <form action="{{ route('comments.store') }}" method="POST" class="mb-8">@csrf<input type="hidden" name="article_id" value="{{ $article->id }}"><textarea name="body" rows="3" placeholder="Join the discussion..." required class="input resize-y"></textarea><button class="mt-3 btn btn-primary btn-sm">Post Comment</button></form>
        @else<p class="mb-8 p-4 bg-[#F9F6F0] rounded-lg text-sm text-[#6B6762] text-center"><a href="{{ route('login') }}" class="text-[#2D5A3F] font-semibold hover:underline">Sign in</a> to leave a comment.</p>@endauth
        @php $comments=$article->comments()->where('status','approved')->whereNull('parent_id')->with(['user','replies'=>fn($q)=>$q->where('status','approved')->with('user')])->latest()->get(); @endphp
        <div class="divide-y divide-[#E8E3D9]">
        @forelse($comments as $c)
        <div class="py-4">
            <div class="flex items-center gap-2 mb-2 text-sm"><span class="font-semibold text-[#1a1a1a]">{{ $c->user->name??'Anonymous' }}</span><span class="text-[#6B6762] text-xs">{{ $c->created_at->diffForHumans() }}</span></div>
            <p class="text-[#6B6762] leading-relaxed text-sm">{{ $c->body }}</p>
            @foreach($c->replies as $r)
            <div class="ml-5 mt-3 pl-4 border-l-2 border-[#8BA888]"><div class="flex items-center gap-2 mb-1 text-sm"><span class="font-semibold text-[#1a1a1a]">{{ $r->user->name??'Anonymous' }}</span><span class="text-[#6B6762] text-xs">{{ $r->created_at->diffForHumans() }}</span></div><p class="text-[#6B6762] text-sm">{{ $r->body }}</p></div>
            @endforeach
        </div>
        @empty
        <p class="py-4 text-sm text-[#6B6762]">No comments yet.</p>
        @endforelse
        </div>
    </section>

    <div class="max-w-3xl mx-auto px-5 mt-16 mb-10"><x-public.newsletter /></div>
    @include('components.soft-prompt')
</article>
@endsection
