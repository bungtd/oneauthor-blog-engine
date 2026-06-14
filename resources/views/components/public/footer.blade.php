{{-- Public Footer Component --}}
<footer class="bg-gray-50 border-t border-gray-100 mt-20">
    <div class="max-w-6xl mx-auto px-5 py-12">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-sm">
            <div>
                <h4 class="font-semibold text-gray-900 mb-3">{{ $blog->name }}</h4>
                <p class="text-gray-500 leading-relaxed text-sm">{{ $blog->seoSettings->site_description ?? 'Practical home guides.' }}</p>
            </div>
            <div>
                <h4 class="font-semibold text-gray-900 mb-3">Company</h4>
                <ul class="space-y-2 text-gray-500">
                    <li><a href="{{ route('page.about') }}" class="hover:text-gray-900 transition-colors">About</a></li>
                    <li><a href="{{ route('page.contact') }}" class="hover:text-gray-900 transition-colors">Contact</a></li>
                    <li><a href="{{ route('page.privacy') }}" class="hover:text-gray-900 transition-colors">Privacy Policy</a></li>
                    <li><a href="{{ route('page.terms') }}" class="hover:text-gray-900 transition-colors">Terms of Use</a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-semibold text-gray-900 mb-3">Resources</h4>
                <ul class="space-y-2 text-gray-500">
                    <li><a href="{{ route('page.disclaimer') }}" class="hover:text-gray-900 transition-colors">Disclaimer</a></li>
                    <li><a href="{{ route('page.editorial') }}" class="hover:text-gray-900 transition-colors">Editorial Policy</a></li>
                    <li><a href="{{ route('sitemap') }}" class="hover:text-gray-900 transition-colors">Sitemap</a></li>
                    <li><a href="{{ route('rss') }}" class="hover:text-gray-900 transition-colors">RSS Feed</a></li>
                </ul>
            </div>
            <div id="subscribe">
                <h4 class="font-semibold text-gray-900 mb-3">Newsletter</h4>
                <p class="text-gray-500 text-sm mb-3">Get our latest guides in your inbox.</p>
                <form action="{{ route('subscribe') }}" method="POST" class="flex gap-2">
                    @csrf
                    <input type="email" name="email" placeholder="Your email" required class="flex-1 input text-sm py-2">
                    <button type="submit" class="btn btn-primary btn-sm">Join</button>
                </form>
            </div>
        </div>
        <div class="border-t border-gray-200 mt-10 pt-6 text-center text-xs text-gray-400">
            &copy; {{ date('Y') }} {{ $blog->name }}. All rights reserved.
        </div>
    </div>
</footer>
