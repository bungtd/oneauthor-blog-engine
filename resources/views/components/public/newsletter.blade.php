{{-- Newsletter Block — subtle, no border --}}
<section class="{{ $class ?? 'bg-[#F9F6F0] rounded-lg px-6 py-8 text-center' }}">
    <h2 class="text-lg font-bold text-[#1a1a1a] font-display">{{ $title ?? 'Stay Updated' }}</h2>
    <p class="mt-1 text-sm text-[#6B6762]">{{ $subtitle ?? 'Get our latest guides delivered to your inbox. No spam, ever.' }}</p>
    <form action="{{ route('subscribe') }}" method="POST" class="flex flex-col sm:flex-row gap-2 max-w-sm mx-auto mt-4">@csrf
        <input type="email" name="email" placeholder="Enter your email" required class="flex-1 input text-sm">
        <button class="btn btn-primary btn-sm whitespace-nowrap">Subscribe Free</button>
    </form>
</section>
