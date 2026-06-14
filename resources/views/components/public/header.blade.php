{{-- Public Header Component --}}
<header class="bg-white border-b border-gray-100 sticky top-0 z-50">
    <div class="max-w-6xl mx-auto px-5 h-16 flex items-center justify-between">
        <a href="{{ route('home') }}" class="text-lg font-bold text-gray-900 tracking-tight">
            {{ $blog->name }}
        </a>
        <nav class="hidden lg:flex items-center gap-6 text-sm text-gray-600">
            @foreach($categories as $cat)
                <a href="{{ route('category.show', $cat->slug) }}" class="hover:text-gray-900 transition-colors">{{ $cat->name }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-3">
            <a href="{{ route('search') }}" class="text-gray-400 hover:text-gray-700 transition-colors p-1" aria-label="Search">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </a>
            <a href="#subscribe" class="hidden sm:inline-flex btn btn-primary btn-sm">Subscribe</a>
            <button onclick="document.getElementById('mobile-nav').classList.toggle('hidden')" class="lg:hidden text-gray-600 p-1" aria-label="Menu" aria-expanded="false">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>
    <div id="mobile-nav" class="hidden lg:hidden border-t border-gray-100 bg-white">
        <div class="px-5 py-3 space-y-1">
            @foreach($categories as $cat)
                <a href="{{ route('category.show', $cat->slug) }}" class="block py-2.5 text-sm text-gray-700">{{ $cat->name }}</a>
            @endforeach
            <hr class="border-gray-100 my-1">
            <a href="{{ route('search') }}" class="block py-2.5 text-sm text-gray-700">Search</a>
            <a href="#subscribe" class="block py-2.5 text-sm text-gray-700">Subscribe</a>
        </div>
    </div>
</header>
