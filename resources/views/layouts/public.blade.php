<!DOCTYPE html>
<html lang="{{ $blog->language ?? 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $blog->name ?? 'OneAuthor')</title>
    <meta name="description" content="@yield('meta_description', $blog->seoSettings->site_description ?? '')">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    @yield('meta')
    @vite('resources/css/app.css')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}</style>
    @yield('styles')
</head>
<body class="min-h-screen flex flex-col">

    {{-- HEADER — clean, warm, branded --}}
    <header class="sticky top-0 z-50 bg-[#FFFDF9]/95 backdrop-blur-sm border-b-2 border-[#E8E3D9]">
        <div class="max-w-6xl mx-auto px-5 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center">
                <span class="text-xl font-display tracking-tight">
                    <span class="text-[#2D5A3F] font-bold">Home</span><span class="text-[#C17B5B] font-bold">Nest</span><span class="text-[#2D5A3F] font-bold">Guide</span>
                </span>
            </a>
            <nav class="hidden lg:flex items-center gap-1 text-sm font-medium text-[#5C574F]">
                @php
                    $allCats = \App\Models\Category::where('blog_id', $blog->id)->where('is_visible', true)->orderBy('sort_order')->get();
                    $mainCats = $allCats->take(4);
                    $moreCats = $allCats->slice(4);
                @endphp
                @foreach($mainCats as $cat)
                    <a href="{{ route('category.show', $cat->slug) }}" class="px-3 py-1.5 rounded hover:bg-[#F5F0E8] hover:text-[#2D5A3F] transition-colors">{{ $cat->name }}</a>
                @endforeach
                @if($moreCats->isNotEmpty())
                <div class="relative group">
                    <button class="px-3 py-1.5 rounded hover:bg-[#F5F0E8] hover:text-[#2D5A3F] transition-colors flex items-center gap-0.5">
                        More <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="absolute top-full left-0 mt-1 bg-white border border-[#E8E3D9] rounded-lg shadow-sm py-1 min-w-[140px] hidden group-hover:block">
                        @foreach($moreCats as $cat)
                            <a href="{{ route('category.show', $cat->slug) }}" class="block px-4 py-1.5 text-sm hover:bg-[#F9F6F0] hover:text-[#2D5A3F]">{{ $cat->name }}</a>
                        @endforeach
                    </div>
                </div>
                @endif
            </nav>
            <div class="flex items-center gap-3">
                <a href="{{ route('search') }}" class="text-[#5C574F] hover:text-[#2D5A3F] transition-colors p-1.5" aria-label="Search">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </a>
                <a href="#subscribe" class="hidden sm:inline-flex btn btn-outline btn-sm">Subscribe</a>
                @if(auth()->check() && auth()->user()->isBlogAdmin($blog))
                <a href="{{ route('admin.dashboard', $blog->blog_key) }}" class="hidden sm:inline text-sm text-[#5C574F] hover:text-[#2D5A3F]">Admin</a>
                @endif
                @auth
                <form action="{{ route('logout') }}" method="POST" class="hidden sm:inline">@csrf<button class="text-sm text-[#5C574F] hover:text-red-600">Logout</button></form>
                @endauth
                <button onclick="document.getElementById('mnav').classList.toggle('hidden')" class="lg:hidden text-[#2C2C2C] p-1" aria-label="Menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
        </div>
        <div id="mnav" class="hidden lg:hidden border-t-2 border-[#E8E3D9] bg-[#FFFDF9]">
            <div class="px-5 py-3 space-y-1">
                @foreach($mainCats as $cat)
                    <a href="{{ route('category.show', $cat->slug) }}" class="block py-2.5 text-sm font-medium text-[#5C574F]">{{ $cat->name }}</a>
                @endforeach
                @if($moreCats->isNotEmpty())
                    <details class="py-2.5 text-sm font-medium text-[#5C574F]">
                        <summary class="cursor-pointer">More</summary>
                        <div class="pl-3 mt-1 space-y-1">
                        @foreach($moreCats as $cat)
                            <a href="{{ route('category.show', $cat->slug) }}" class="block py-1.5 text-sm">{{ $cat->name }}</a>
                        @endforeach
                        </div>
                    </details>
                @endif
                <hr class="border-[#E8E3D9] my-2">
                <a href="{{ route('search') }}" class="block py-2.5 text-sm">Search</a>
                <a href="#subscribe" class="block py-2.5 text-sm">Subscribe</a>
                <hr class="border-[#E8E3D9] my-2">
                <div class="py-2 text-[11px] text-[#8A8580] space-y-1.5">
                    <a href="{{ route('page.about') }}" class="block hover:text-[#2D5A3F]">About</a>
                    <a href="{{ route('page.contact') }}" class="block hover:text-[#2D5A3F]">Contact</a>
                    <a href="{{ route('page.privacy') }}" class="block hover:text-[#2D5A3F]">Privacy</a>
                    <a href="{{ route('page.terms') }}" class="block hover:text-[#2D5A3F]">Terms</a>
                    <a href="{{ route('page.disclaimer') }}" class="block hover:text-[#2D5A3F]">Disclaimer</a>
                    <a href="{{ route('page.editorial') }}" class="block hover:text-[#2D5A3F]">Editorial Policy</a>
                </div>
                @if(auth()->check() && auth()->user()->isBlogAdmin($blog))
                <a href="{{ route('admin.dashboard', $blog->blog_key) }}" class="block py-2.5 text-sm">Admin Dashboard</a>
                @endif
                @auth
                <form action="{{ route('logout') }}" method="POST">@csrf<button class="block w-full text-left py-2.5 text-sm text-red-600">Logout</button></form>
                @endauth
            </div>
        </div>
        {{-- Secondary bar: static pages for Google --}}
        <div class="hidden lg:block border-t border-[#E8E3D9] bg-[#FFFDF9]">
            <div class="max-w-6xl mx-auto px-5 flex justify-center gap-6 py-1.5 text-[11px] text-[#8A8580]">
                <a href="{{ route('page.about') }}" class="hover:text-[#2D5A3F] transition-colors">About</a>
                <a href="{{ route('page.contact') }}" class="hover:text-[#2D5A3F] transition-colors">Contact</a>
                <a href="{{ route('page.privacy') }}" class="hover:text-[#2D5A3F] transition-colors">Privacy</a>
                <a href="{{ route('page.terms') }}" class="hover:text-[#2D5A3F] transition-colors">Terms</a>
                <a href="{{ route('page.disclaimer') }}" class="hover:text-[#2D5A3F] transition-colors">Disclaimer</a>
                <a href="{{ route('page.editorial') }}" class="hover:text-[#2D5A3F] transition-colors">Editorial Policy</a>
            </div>
        </div>
    </header>

    <main class="flex-1">@yield('content')</main>

    {{-- FOOTER --}}
    <footer class="bg-[#2C2C2C] text-white mt-20">
        <div class="max-w-6xl mx-auto px-5 py-14">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-sm">
                <div>
                    <h4 class="font-display font-bold text-lg mb-3">{{ $blog->name }}</h4>
                    <p class="text-white/75 leading-relaxed text-sm">{{ $blog->seoSettings->site_description ?? 'Practical home guides.' }}</p>
                </div>
                <div>
                    <h4 class="font-semibold mb-3">Company</h4>
                    <ul class="space-y-2 text-white/75"><li><a href="{{ route('page.about') }}" class="hover:text-white transition-colors">About</a></li><li><a href="{{ route('page.contact') }}" class="hover:text-white transition-colors">Contact</a></li><li><a href="{{ route('page.privacy') }}" class="hover:text-white transition-colors">Privacy</a></li><li><a href="{{ route('page.terms') }}" class="hover:text-white transition-colors">Terms</a></li></ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-3">Resources</h4>
                    <ul class="space-y-2 text-white/75"><li><a href="{{ route('page.disclaimer') }}" class="hover:text-white transition-colors">Disclaimer</a></li><li><a href="{{ route('page.editorial') }}" class="hover:text-white transition-colors">Editorial Policy</a></li><li><a href="{{ route('sitemap') }}" class="hover:text-white transition-colors">Sitemap</a></li><li><a href="{{ route('rss') }}" class="hover:text-white transition-colors">RSS</a></li></ul>
                </div>
                <div id="subscribe">
                    <h4 class="font-semibold mb-3">Newsletter</h4>
                    <p class="text-white/75 text-sm mb-3">Get our latest guides.</p>
                    <form action="{{ route('subscribe') }}" method="POST" class="flex flex-col sm:flex-row gap-2">@csrf
                        <input type="email" name="email" placeholder="Your email" required class="flex-1 px-3 py-2 rounded-lg text-sm text-[#2C2C2C] bg-white border-0 focus:outline-none min-w-0">
                        <button class="btn btn-primary btn-sm whitespace-nowrap">Join</button>
                    </form>
                </div>
            </div>
            <div class="border-t border-white/10 mt-10 pt-6 text-center text-xs text-white/50">&copy; {{ date('Y') }} {{ $blog->name }}</div>
        </div>
    </footer>

    @yield('scripts')
    <script>
    // Register service worker for push notifications
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/service-worker.js', { scope: '/' }).catch(function(err) {
            console.log('Service worker registration failed:', err);
        });
    }
    </script>
</body>
</html>
