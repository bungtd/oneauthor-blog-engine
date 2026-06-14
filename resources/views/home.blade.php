@extends('layouts.public')
@section('title', $blog->name)
@section('meta_description', $blog->seoSettings->site_description ?? '')

@section('content')

{{-- POPULAR GUIDES HERO — full width, cream background, featured layout --}}
@if($popularArticles->isNotEmpty())
@php $heroArticle = $popularArticles->first(); $restPopular = $popularArticles->slice(1); @endphp
<section class="bg-[#F9F6F0] border-b border-[#E8E3D9]">
    <div class="max-w-6xl mx-auto px-5 py-10 md:py-16">
        <p class="text-xs font-semibold text-[#C17B5B] uppercase tracking-wider mb-3">Popular This Week</p>

        {{-- Featured Popular Article (large) --}}
        <a href="{{ route('article.show', [$heroArticle->category->slug, $heroArticle->slug]) }}" class="group block mb-8">
            <div class="md:flex md:gap-8">
                @if($heroArticle->featuredMedia)
                <div class="md:w-3/5 flex-shrink-0 mb-5 md:mb-0">
                    <img src="{{ $heroArticle->featuredMedia->url }}" alt="{{ $heroArticle->featuredMedia->alt_text ?? '' }}" class="w-full aspect-[16/10] rounded-xl object-cover" loading="eager">
                </div>
                @endif
                <div class="md:w-2/5 flex flex-col justify-center">
                    <span class="category-label">{{ $heroArticle->category->name }}</span>
                    <h2 class="mt-2 text-xl sm:text-2xl md:text-3xl font-bold text-[#1a1a1a] leading-tight font-display group-hover:text-[#2D5A3F] transition-colors">{{ $heroArticle->title }}</h2>
                    <p class="mt-3 text-[#6B6762] leading-relaxed line-clamp-3 text-sm sm:text-base">{{ $heroArticle->excerpt }}</p>
                    <div class="flex items-center gap-2 mt-4 text-xs text-[#6B6762]">
                        <span>{{ $heroArticle->author->name ?? 'Editor' }}</span><span>&middot;</span><span>{{ $heroArticle->published_at->format('M j, Y') }}</span>
                    </div>
                </div>
            </div>
        </a>

        {{-- Remaining Popular Articles (grid of 4) --}}
        @if($restPopular->isNotEmpty())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($restPopular->take(4) as $article)
            <a href="{{ route('article.show', [$article->category->slug, $article->slug]) }}" class="group">
                @if($article->featuredMedia)
                <img src="{{ $article->featuredMedia->url }}" alt="{{ $article->featuredMedia->alt_text ?? '' }}" class="w-full aspect-[4/3] rounded-lg object-cover mb-3" loading="lazy">
                @endif
                <span class="category-label">{{ $article->category->name }}</span>
                <h3 class="mt-1 text-sm font-semibold text-[#1a1a1a] leading-snug group-hover:text-[#2D5A3F] transition-colors line-clamp-2">{{ $article->title }}</h3>
                <p class="mt-1 text-xs text-[#6B6762]">{{ $article->published_at->format('M j, Y') }}</p>
            </a>
            @endforeach
        </div>
        @endif

    </div>
</section>
@endif

{{-- MAIN LAYOUT: Latest Infinite Scroll (left) + Sidebar (right) --}}
<div class="max-w-6xl mx-auto px-5 py-10">
    <div class="lg:flex lg:gap-10">

        {{-- LEFT: Latest --}}
        <div class="flex-1 min-w-0">
            <section>
                <h2 class="text-lg font-bold text-[#1a1a1a] font-display mb-1">Latest Guides</h2>
                <div class="divide-y divide-[#E8E3D9]" id="article-feed">
                    @foreach($latestArticles as $article)
                        <x-public.article-card :article="$article" />
                    @endforeach
                </div>

                <div x-data="infiniteScroll()" x-init="init()">
                    <div x-show="loading" class="text-center py-6 text-sm text-[#6B6762]">
                        <svg class="animate-spin h-5 w-5 mx-auto mb-2 text-[#2D5A3F]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        Loading more guides...
                    </div>
                    <div x-show="!hasMore && page > 1" class="text-center py-8 text-sm text-[#6B6762]">
                        You&rsquo;ve reached the end. <a href="{{ route('search') }}" class="text-[#2D5A3F] hover:underline font-medium">Search for more</a>.
                    </div>
                    <div x-ref="trigger" class="h-1"></div>
                </div>
            </section>
        </div>

        {{-- RIGHT: Sidebar --}}
        <aside class="lg:w-72 flex-shrink-0 mt-10 lg:mt-0">
            <div class="lg:sticky lg:top-20 space-y-8">

                @if($trendingArticles->isNotEmpty())
                <section>
                    <h3 class="text-sm font-bold text-[#1a1a1a] uppercase tracking-wider mb-4">Trending Now</h3>
                    <div class="space-y-3">
                        @foreach($trendingArticles->take(5) as $a)
                        <a href="{{ route('article.show', [$a->category->slug, $a->slug]) }}" class="flex gap-2 group">
                            @if($a->featuredMedia)<img src="{{ $a->featuredMedia->url }}" alt="" class="w-14 h-14 rounded object-cover flex-shrink-0" loading="lazy">@endif
                            <div class="min-w-0">
                                <span class="category-label">{{ $a->category->name ?? '' }}</span>
                                <h4 class="text-sm font-medium text-[#1a1a1a] group-hover:text-[#2D5A3F] leading-snug line-clamp-2 transition-colors">{{ $a->title }}</h4>
                            </div>
                        </a>
                        @endforeach
                    </div>
                </section>
                @endif

                @php $ad = $blog->adspaces->firstWhere('placement_key', 'homepage_top'); @endphp
                @if($ad && $ad->is_active && $ad->adCodes->isNotEmpty())
                <section>@foreach($ad->adCodes as $c){!! $c->code !!}@endforeach</section>
                @endif

                <section class="bg-[#F9F6F0] rounded-lg p-5">
                    <h3 class="text-sm font-bold text-[#1a1a1a] mb-2">Newsletter</h3>
                    <p class="text-xs text-[#6B6762] mb-3">Get our best guides in your inbox.</p>
                    <form action="{{ route('subscribe') }}" method="POST">@csrf
                        <input type="email" name="email" placeholder="Your email" required class="input text-sm mb-2">
                        <button class="btn btn-primary btn-sm w-full">Subscribe</button>
                    </form>
                </section>
            </div>
        </aside>
    </div>
</div>

<script>
function infiniteScroll() {
    return {
        page: 1, loading: false, hasMore: true,
        init() {
            const observer = new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting && !this.loading && this.hasMore) this.loadMore();
            }, { rootMargin: '300px' });
            observer.observe(this.$refs.trigger);
        },
        async loadMore() {
            this.loading = true; this.page++;
            try {
                const resp = await fetch(`/load-more?page=${this.page}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (resp.ok) { const html = await resp.text(); if (html.trim()) document.getElementById('article-feed').insertAdjacentHTML('beforeend', html); else this.hasMore = false; }
                else this.hasMore = false;
            } catch (e) { this.hasMore = false; }
            this.loading = false;
        }
    }
}
</script>

@endsection
