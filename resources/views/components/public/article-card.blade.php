{{-- Seamless article card — no border, no shadow, no outline --}}
@props(['article', 'size' => 'default'])

@if($size === 'featured')
<a href="{{ route('article.show', [$article->category->slug, $article->slug]) }}" class="group block">
    @if($article->featuredMedia)
    <img src="{{ $article->featuredMedia->url }}" alt="{{ $article->featuredMedia->alt_text ?? '' }}" class="card-thumb-lg mb-4" loading="eager">
    @endif
    @if($article->category)<span class="category-label">{{ $article->category->name }}</span>@endif
    <h2 class="mt-2 text-xl md:text-2xl font-bold text-[#1a1a1a] leading-snug font-display group-hover:text-[#2D5A3F] transition-colors">{{ $article->title }}</h2>
    @if($article->excerpt)<p class="mt-2 text-[#6B6762] leading-relaxed line-clamp-2">{{ $article->excerpt }}</p>@endif
    <div class="flex items-center gap-2 mt-3 text-xs text-[#6B6762]">
        <span>{{ $article->author->name ?? 'Editor' }}</span><span>&middot;</span><span>{{ $article->published_at->format('M j, Y') }}</span>
    </div>
</a>
@else
<a href="{{ route('article.show', [$article->category->slug, $article->slug]) }}" class="group flex gap-4 py-4 hover-card -mx-3 px-3">
    @if($article->featuredMedia)
    <img src="{{ $article->featuredMedia->url }}" alt="{{ $article->featuredMedia->alt_text ?? '' }}" class="card-thumb" loading="lazy">
    @endif
    <div class="min-w-0 flex-1">
        @if($article->category)<span class="category-label">{{ $article->category->name }}</span>@endif
        <h3 class="mt-1 text-[15px] font-semibold text-[#1a1a1a] leading-snug group-hover:text-[#2D5A3F] transition-colors line-clamp-2">{{ $article->title }}</h3>
        @if($article->excerpt)<p class="mt-1 text-sm text-[#6B6762] line-clamp-2 leading-relaxed">{{ $article->excerpt }}</p>@endif
        <div class="flex items-center gap-2 mt-2 text-xs text-[#6B6762]">
            <span>{{ $article->author->name ?? 'Editor' }}</span><span>&middot;</span><span>{{ $article->published_at->format('M j, Y') }}</span>
        </div>
    </div>
</a>
@endif
