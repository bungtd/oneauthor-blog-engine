@extends('layouts.admin')

@section('content')
<div class="max-w-3xl space-y-6">
    <h1 class="text-xl font-bold text-gray-900">Settings</h1>

    <form action="{{ route('admin.settings.update', $blog->blog_key) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-6 space-y-5">
        @csrf
        @method('PUT')

        <!-- Blog Info -->
        <div class="border-b border-gray-200 pb-5">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Blog Information</h3>

            <div>
                <label for="blog_name" class="block text-sm font-medium text-gray-700 mb-1">Blog Name</label>
                <input type="text" name="blog_name" id="blog_name" value="{{ old('blog_name', $blog->name) }}"
                       class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('blog_name') border-red-500 @enderror">
                @error('blog_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mt-3">
                <label for="domain" class="block text-sm font-medium text-gray-700 mb-1">Domain</label>
                <input type="text" name="domain" id="domain" value="{{ old('domain', $blog->domain) }}"
                       class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('domain') border-red-500 @enderror">
                @error('domain') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <!-- Localization -->
        <div class="border-b border-gray-200 pb-5">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Localization</h3>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="language" class="block text-sm font-medium text-gray-700 mb-1">Language</label>
                    <select name="language" id="language"
                            class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="en" {{ old('language', $blog->language) === 'en' ? 'selected' : '' }}>English</option>
                        <option value="es" {{ old('language', $blog->language) === 'es' ? 'selected' : '' }}>Spanish</option>
                        <option value="fr" {{ old('language', $blog->language) === 'fr' ? 'selected' : '' }}>French</option>
                        <option value="de" {{ old('language', $blog->language) === 'de' ? 'selected' : '' }}>German</option>
                        <option value="pt" {{ old('language', $blog->language) === 'pt' ? 'selected' : '' }}>Portuguese</option>
                        <option value="ar" {{ old('language', $blog->language) === 'ar' ? 'selected' : '' }}>Arabic</option>
                        <option value="cs" {{ old('language', $blog->language) === 'cs' ? 'selected' : '' }}>Czech</option>
                    </select>
                    @error('language') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="country_target" class="block text-sm font-medium text-gray-700 mb-1">Country Target</label>
                    <input type="text" name="country_target" id="country_target" value="{{ old('country_target', $blog->country_target) }}"
                           placeholder="e.g. US, GB, CZ"
                           maxlength="2"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('country_target') border-red-500 @enderror">
                    @error('country_target') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="timezone" class="block text-sm font-medium text-gray-700 mb-1">Timezone</label>
                    <select name="timezone" id="timezone"
                            class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        @foreach(['UTC', 'America/New_York', 'America/Chicago', 'America/Denver', 'America/Los_Angeles', 'Europe/London', 'Europe/Paris', 'Europe/Berlin', 'Europe/Prague', 'Asia/Tokyo', 'Asia/Shanghai', 'Australia/Sydney'] as $tz)
                            <option value="{{ $tz }}" {{ old('timezone', $blog->timezone) === $tz ? 'selected' : '' }}>{{ $tz }}</option>
                        @endforeach
                    </select>
                    @error('timezone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <!-- Theme -->
        <div class="border-b border-gray-200 pb-5">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Appearance</h3>

            <div>
                <label for="theme_key" class="block text-sm font-medium text-gray-700 mb-1">Theme</label>
                <select name="theme_key" id="theme_key"
                        class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="default" {{ old('theme_key', $blog->theme_key) === 'default' ? 'selected' : '' }}>Default Theme</option>
                </select>
                @error('theme_key') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <!-- Blog Status -->
        <div class="border-b border-gray-200 pb-5">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Status</h3>

            <div>
                <label for="blog_status" class="block text-sm font-medium text-gray-700 mb-1">Blog Status</label>
                <select name="blog_status" id="blog_status"
                        class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="active" {{ old('blog_status', $blog->status) === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="maintenance" {{ old('blog_status', $blog->status) === 'maintenance' ? 'selected' : '' }}>Maintenance Mode</option>
                    <option value="inactive" {{ old('blog_status', $blog->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
                @error('blog_status') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <!-- AdSense & Interstitial -->
        <div class="border-b border-gray-200 pb-5">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Monetization</h3>

            <div>
                <label for="adsense_approval_mode" class="block text-sm font-medium text-gray-700 mb-1">AdSense Approval Mode</label>
                <select name="settings[adsense_approval_mode]" id="adsense_approval_mode"
                        class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="manual" {{ ($settings['adsense_approval_mode'] ?? 'manual') === 'manual' ? 'selected' : '' }}>Manual (place codes manually)</option>
                    <option value="auto" {{ ($settings['adsense_approval_mode'] ?? '') === 'auto' ? 'selected' : '' }}>Auto (inject on approval)</option>
                    <option value="disabled" {{ ($settings['adsense_approval_mode'] ?? '') === 'disabled' ? 'selected' : '' }}>Disabled</option>
                </select>
                @error('settings.adsense_approval_mode') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mt-3">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="hidden" name="settings[interstitial_enabled]" value="0">
                    <input type="checkbox" name="settings[interstitial_enabled]" value="1"
                           {{ ($settings['interstitial_enabled'] ?? false) ? 'checked' : '' }}
                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <span class="text-sm text-gray-700">Enable Interstitials (popups, overlays)</span>
                </label>
                @error('settings.interstitial_enabled') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mt-3">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="hidden" name="settings[stats_views_hidden_public]" value="0">
                    <input type="checkbox" name="settings[stats_views_hidden_public]" value="1"
                           {{ ($settings['stats_views_hidden_public'] ?? true) ? 'checked' : '' }}
                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <span class="text-sm text-gray-700">Hide view counts from public pages</span>
                </label>
                @error('settings.stats_views_hidden_public') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <!-- Custom Settings (key-value) -->
        <div>
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Custom Settings</h3>
            <p class="text-xs text-gray-500 mb-3">Additional key-value settings for your blog&apos;s functionality.</p>

            @if(isset($customSettings) && $customSettings->count())
                @foreach($customSettings as $setting)
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ $setting->key }}</label>
                        <input type="text" name="settings[{{ $setting->key }}]"
                               value="{{ old("settings.{$setting->key}", $setting->value_json) }}"
                               class="w-full border border-gray-300 rounded px-3 py-2 text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                @endforeach
            @else
                <p class="text-sm text-gray-500 italic mb-3">No custom settings defined yet.</p>
            @endif

            <div id="custom-settings-container"></div>

            <button type="button" onclick="addCustomSetting()"
                    class="text-sm text-blue-600 hover:text-blue-800 mt-2 inline-block">
                + Add Custom Setting
            </button>
        </div>

        <div class="border-t border-gray-200 pt-5">
            <button type="submit" class="btn btn-primary">Save Settings</button>
        </div>
    </form>
</div>

<script>
    function addCustomSetting() {
        const container = document.getElementById('custom-settings-container');
        const idx = container.children.length;
        const div = document.createElement('div');
        div.className = 'flex gap-2 mb-2';
        div.innerHTML = `
            <input type="text" name="new_settings[${idx}][key]" placeholder="Key"
                   class="flex-1 border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            <input type="text" name="new_settings[${idx}][value]" placeholder="Value"
                   class="flex-1 border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            <button type="button" onclick="this.parentElement.remove()"
                    class="text-red-500 hover:text-red-700 text-sm px-2">✕</button>
        `;
        container.appendChild(div);
    }
</script>
@endsection
