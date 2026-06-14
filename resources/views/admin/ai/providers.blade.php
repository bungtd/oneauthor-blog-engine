@extends('layouts.admin')
@section('content')
<div>
    <h1 class="text-xl font-bold text-gray-900 mb-6">AI Providers</h1>

    {{-- Add Form --}}
    <form action="{{ route('admin.ai.providers.store',$blog->blog_key) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-5 mb-6">@csrf
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div><label class="block text-xs font-medium text-gray-600 mb-1">Name</label><input type="text" name="name" required class="input text-sm" placeholder="OpenAI"></div>
            <div><label class="block text-xs font-medium text-gray-600 mb-1">Slug</label><input type="text" name="slug" required class="input text-sm" placeholder="openai"></div>
            <div><label class="block text-xs font-medium text-gray-600 mb-1">Type</label><select name="type" class="input text-sm">@foreach($types as $val=>$label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select></div>
            <div><label class="block text-xs font-medium text-gray-600 mb-1">Base URL</label><input type="text" name="base_url" class="input text-sm" placeholder="https://api.openai.com"></div>
            <div><label class="block text-xs font-medium text-gray-600 mb-1">API Key (encrypted)</label><input type="password" name="api_key" class="input text-sm" placeholder="sk-..."></div>
            <div><label class="block text-xs font-medium text-gray-600 mb-1">Status</label><select name="status" class="input text-sm"><option value="active">Active</option><option value="inactive">Inactive</option><option value="needs_config">Needs Config</option></select></div>
            <div class="flex items-end"><button type="submit" class="btn btn-primary btn-sm w-full">Add Provider</button></div>
        </div>
    </form>

    {{-- Table --}}
    <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
        @if($providers->count())
        <table class="w-full text-sm"><thead><tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase"><th class="px-4 py-3">Name</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Base URL</th><th class="px-4 py-3">Key</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr></thead>
        <tbody class="divide-y divide-gray-100">
        @foreach($providers as $p)
        <tr class="hover:bg-gray-50">
            <td class="px-4 py-2.5 font-medium">{{ $p->name }}</td>
            <td class="px-4 py-2.5 text-gray-600">{{ $p->type }}</td>
            <td class="px-4 py-2.5 text-gray-500 text-xs">{{ $p->base_url ?: '—' }}</td>
            <td class="px-4 py-2.5 text-gray-500 text-xs">{{ $p->getDecryptedApiKey() ? '••••••••' : '—' }}</td>
            <td class="px-4 py-2.5">@if($p->status==='active')<span class="badge badge-green">Active</span>@elseif($p->status==='needs_config')<span class="badge badge-yellow">Needs Config</span>@else<span class="badge badge-gray">Inactive</span>@endif</td>
            <td class="px-4 py-2.5 text-right">
                <button onclick="document.getElementById('edit-provider-{{ $p->id }}').classList.toggle('hidden')" class="text-blue-600 hover:underline text-xs">Edit</button>
                <form action="{{ route('admin.ai.providers.destroy',[$blog->blog_key,$p]) }}" method="POST" class="inline" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline text-xs ml-2">Delete</button></form>
                <div id="edit-provider-{{ $p->id }}" class="hidden mt-2 text-left">
                    <form action="{{ route('admin.ai.providers.update',[$blog->blog_key,$p]) }}" method="POST" class="grid grid-cols-2 gap-2 p-3 bg-gray-50 rounded">@csrf @method('PUT')
                        <input type="text" name="name" value="{{ $p->name }}" class="input text-xs">
                        <input type="text" name="slug" value="{{ $p->slug }}" class="input text-xs">
                        <select name="type" class="input text-xs">@foreach($types as $val=>$label)<option value="{{ $val }}" @selected($p->type===$val)>{{ $label }}</option>@endforeach</select>
                        <input type="text" name="base_url" value="{{ $p->base_url }}" class="input text-xs" placeholder="Base URL">
                        <input type="password" name="api_key" class="input text-xs col-span-2" placeholder="Leave empty to keep current key">
                        <select name="status" class="input text-xs"><option value="active" @selected($p->status==='active')>Active</option><option value="inactive" @selected($p->status==='inactive')>Inactive</option><option value="needs_config" @selected($p->status==='needs_config')>Needs Config</option></select>
                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                    </form>
                </div>
            </td>
        </tr>
        @endforeach
        </tbody></table>
        @else<p class="p-6 text-gray-400 text-sm text-center">No providers yet. Add one above.</p>@endif
    </div>
</div>
@endsection
