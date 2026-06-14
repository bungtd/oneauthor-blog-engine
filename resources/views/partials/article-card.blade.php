<a href="{{ route('article.show', [$article->category->slug, $article->slug]) }}" class="group block">
    <div class="border border-gray-100 rounded-lg overflow-hidden hover:border-gray-300 transition-colors h-full bg-white">
        @if($article->featuredMedia)
        <div class="aspect-[16/10] bg-gray-100 overflow-hidden">
            <img src="{{ $article->featuredMedia->url }}" alt="{{ $article->featuredMedia->alt_text ?? $article->title }}" class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-500" loading="lazy">
        </div>
        @endif
        <div class="p-4">
            @if($article->category)
            <span class="text-xs font-medium text-blue-600 uppercase tracking-wider">{{ $article->category->name }}</span>
            @endif
            <h3 class="mt-1.5 text-[15px] font-semibold text-gray-900 leading-snug group-hover:text-blue-600 transition-colors line-clamp-2">{{ $article->title }}</h3>
            @if($article->excerpt)<p class="mt-1.5 text-sm text-gray-500 line-clamp-2 leading-relaxed">{{ $article->excerpt }}</p>@endif
            <div class="flex items-center gap-2 mt-3 text-xs text-gray-400">
                <span>{{ $article->author->name ?? 'Editor' }}</span>
                <span>&middot;</span>
                <span>{{ $article->published_at->format('M j, Y') }}</span>
            </div>
        </div>
    </div>
</a>
