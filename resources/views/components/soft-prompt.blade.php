<!-- Push notification soft prompt component -->
<!-- Shows after 2 article reads or 60% scroll using Alpine.js -->
@php
    $vapidKey = config('oneauthor.push.vapid_public_key', '');
    $readThreshold = config('oneauthor.push.soft_prompt_after_articles', 2);
    $scrollThreshold = config('oneauthor.push.soft_prompt_after_scroll', 60);
@endphp
<div
    x-data="{
        visible: false,
        dismissed: false,
        subscribed: false,
        reads: 0,
        init() {
            // Save that the user read this article (increment counter)
            const key = 'article_reads';
            const current = parseInt(localStorage.getItem(key) || '0');
            localStorage.setItem(key, current + 1);
            this.reads = current + 1;

            // Check local storage for dismissal or subscription
            this.dismissed = localStorage.getItem('push_soft_prompt_dismissed') === 'true';
            this.subscribed = localStorage.getItem('push_subscribed') === 'true';

            if (this.dismissed || this.subscribed) return;

            // Show after threshold article reads
            const readThreshold = {{ $readThreshold }};
            if (this.reads >= readThreshold) {
                setTimeout(() => { this.visible = true; }, 2000);
                return;
            }

            // Or show after scroll threshold
            const scrollThreshold = {{ $scrollThreshold }};
            let scrolled = false;
            window.addEventListener('scroll', () => {
                if (scrolled || this.dismissed || this.subscribed) return;
                const scrollPercent = (window.scrollY / (document.documentElement.scrollHeight - window.innerHeight)) * 100;
                if (scrollPercent >= scrollThreshold) {
                    scrolled = true;
                    setTimeout(() => { this.visible = true; }, 1000);
                }
            });
        },
        dismiss() {
            this.visible = false;
            this.dismissed = true;
            localStorage.setItem('push_soft_prompt_dismissed', 'true');
        },
        async subscribeToPush() {
            if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                this.dismiss();
                return;
            }

            try {
                const registration = await navigator.serviceWorker.ready;
                let subscription = await registration.pushManager.getSubscription();

                if (!subscription) {
                    const vapidKey = {!! json_encode($vapidKey) !!};
                    subscription = await registration.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: vapidKey ? urlBase64ToUint8Array(vapidKey) : undefined,
                    });
                }

                const rawKey = subscription.getKey ? subscription.getKey('p256dh') : '';
                const key = rawKey ? btoa(String.fromCharCode.apply(null, new Uint8Array(rawKey))) : '';
                const rawAuthSecret = subscription.getKey ? subscription.getKey('auth') : '';
                const authSecret = rawAuthSecret ? btoa(String.fromCharCode.apply(null, new Uint8Array(rawAuthSecret))) : '';

                const response = await fetch('{{ route('push.subscribe') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=\"csrf-token\"]')?.getAttribute('content'),
                    },
                    body: JSON.stringify({
                        endpoint: subscription.endpoint,
                        public_key: key,
                        auth_token: authSecret,
                    }),
                });

                if (response.ok) {
                    this.subscribed = true;
                    localStorage.setItem('push_subscribed', 'true');
                    this.visible = false;
                }
            } catch (err) {
                console.error('Push subscription failed:', err);
                this.dismiss();
            }
        }
    }"
    x-show="visible"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 translate-y-4"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 translate-y-4"
    x-cloak
    class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 w-full max-w-md px-4"
>
    <div class="bg-white rounded-xl shadow-2xl border border-gray-200 p-5">
        <div class="flex items-start gap-4">
            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-[#D4E0D0] flex items-center justify-center">
                <svg class="w-5 h-5 text-[#2D5A3F]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="font-semibold text-gray-800 text-sm">Stay Updated</h3>
                <p class="text-xs text-gray-500 mt-1">
                    Get notified when we publish new guides and tips.
                </p>
                <div class="flex gap-2 mt-3">
                    <button @click="subscribeToPush()"
                            class="px-4 py-1.5 bg-[#2D5A3F] text-white text-xs font-medium rounded-full hover:bg-[#1E3D2A] transition">
                        Allow Notifications
                    </button>
                    <button @click="dismiss()"
                            class="px-3 py-1.5 text-xs text-gray-500 hover:text-gray-700 transition">
                        Not Now
                    </button>
                </div>
            </div>
            <button @click="dismiss()" class="flex-shrink-0 text-gray-400 hover:text-gray-600" title="Close">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
    </div>
</div>

<script>
// Helper: convert base64 VAPID key to Uint8Array
function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - base64String.length % 4) % 4);
    const base64 = (base64String + padding).replace(/\-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}
</script>
