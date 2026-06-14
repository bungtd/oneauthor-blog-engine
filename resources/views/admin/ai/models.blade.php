@extends('layouts.admin')
@section('content')
<div>
    <h1 class="text-xl font-bold text-gray-900 mb-6">AI Models</h1>

    {{-- Add Form --}}
    <form action="{{ route('admin.ai.models.store',$blog->blog_key) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-5 mb-6">@csrf
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div><label class="block text-xs font-medium text-gray-600 mb-1">Provider</label><select name="provider_id" required class="input text-sm">@foreach($providers as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <div><label class="block text-xs font-medium text-gray-600 mb-1">Model Name</label><input type="text" name="model_name" required class="input text-sm" placeholder="gpt-4o"></div>
            <div><label class="block text-xs font-medium text-gray-600 mb-1">Display Name</label><input type="text" name="display_name" class="input text-sm" placeholder="GPT-4o"></div>
            <div><label class="block text-xs font-medium text-gray-600 mb-1">Context Window</label><input type="number" name="context_window" class="input text-sm" placeholder="128000"></div>
            <div class="flex items-end gap-2">
                <label class="flex items-center text-xs text-gray-600"><input type="checkbox" name="is_default" value="1" class="mr-1"> Default</label>
                <select name="status" class="input text-sm"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                <button type="submit" class="btn btn-primary btn-sm whitespace-nowrap">Add Model</button>
            </div>
        </div>
    </form>

    {{-- Fetch from API --}}
    <form action="{{ route('admin.ai.models.fetch',$blog->blog_key) }}" method="POST" class="flex items-center gap-3 mb-6 p-4 bg-[#F9F6F0] rounded-lg">@csrf
        <span class="text-sm text-gray-600">Auto-fetch models from:</span>
        <select name="provider_id" class="input text-sm w-auto"><option value="">— Select provider —</option>@foreach($providers as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
        <button type="submit" class="btn btn-primary btn-sm">Fetch Models</button>
        <span class="text-xs text-gray-400">Calls /v1/models endpoint</span>
    </form>

    {{-- Table --}}
    <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
        @if($models->count())
        <table class="w-full text-sm"><thead><tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase"><th class="px-4 py-3">Display Name</th><th class="px-4 py-3">Model ID</th><th class="px-4 py-3">Provider</th><th class="px-4 py-3">Context</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr></thead>
        <tbody class="divide-y divide-gray-100">
        @foreach($models as $m)
        <tr class="hover:bg-gray-50">
            <td class="px-4 py-2.5 font-medium">{{ $m->display_name }} @if($m->is_default)<span class="badge badge-blue text-[10px] ml-1">default</span>@endif</td>
            <td class="px-4 py-2.5 text-gray-500 text-xs font-mono">{{ $m->model_name }}</td>
            <td class="px-4 py-2.5 text-gray-600">{{ $m->provider->name ?? '—' }}</td>
            <td class="px-4 py-2.5 text-gray-500">{{ $m->context_window ? number_format($m->context_window) : '—' }}</td>
            <td class="px-4 py-2.5">@if($m->status==='active')<span class="badge badge-green">Active</span>@else<span class="badge badge-gray">Inactive</span>@endif</td>
            <td class="px-4 py-2.5 text-right">
                <button onclick="document.getElementById('edit-model-{{ $m->id }}').classList.toggle('hidden')" class="text-blue-600 hover:underline text-xs">Edit</button>
                <form action="{{ route('admin.ai.models.destroy',[$blog->blog_key,$m]) }}" method="POST" class="inline" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline text-xs ml-2">Delete</button></form>
                <div id="edit-model-{{ $m->id }}" class="hidden mt-2 text-left">
                    <form action="{{ route('admin.ai.models.update',[$blog->blog_key,$m]) }}" method="POST" class="grid grid-cols-2 gap-2 p-3 bg-gray-50 rounded">@csrf @method('PUT')
                        <select name="provider_id" class="input text-xs">@foreach($providers as $p)<option value="{{ $p->id }}" @selected($m->provider_id==$p->id)>{{ $p->name }}</option>@endforeach</select>
                        <input type="text" name="model_name" value="{{ $m->model_name }}" class="input text-xs">
                        <input type="text" name="display_name" value="{{ $m->display_name }}" class="input text-xs">
                        <input type="number" name="context_window" value="{{ $m->context_window }}" class="input text-xs" placeholder="Context window">
                        <div class="flex items-center gap-2"><label class="flex items-center text-xs"><input type="checkbox" name="is_default" value="1" @checked($m->is_default)> Default</label><select name="status" class="input text-xs"><option value="active" @selected($m->status==='active')>Active</option><option value="inactive" @selected($m->status==='inactive')>Inactive</option></select></div>
                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                    </form>
                </div>
            </td>
        </tr>
        @endforeach
        </tbody></table>
        @else<p class="p-6 text-gray-400 text-sm text-center">No models yet. Add one above or fetch from API.</p>@endif
    </div>
</div>
@endsection
