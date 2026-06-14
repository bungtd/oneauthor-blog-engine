@extends('layouts.admin')
@section('content')
<div>
    <h1 class="text-xl font-bold text-gray-900 mb-6">AI Skills</h1>
    <div class="bg-white border border-gray-100 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-gray-100 text-left text-xs text-gray-500 uppercase tracking-wider"><th class="px-3 py-2.5">Name</th><th class="px-3 py-2.5">Slug</th><th class="px-3 py-2.5">Type</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">AI Created</th><th class="px-3 py-2.5">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($skills as $skill)
                <tr class="hover:bg-gray-50">
                    <td class="px-3 py-2 font-medium text-gray-900">{{ $skill->name }}</td>
                    <td class="px-3 py-2 text-xs text-gray-500">{{ $skill->slug }}</td>
                    <td class="px-3 py-2 text-xs text-gray-500">{{ $skill->type }}</td>
                    <td class="px-3 py-2"><span class="badge {{ $skill->status==='active'?'badge-green':'badge-yellow' }}">{{ $skill->status }}</span></td>
                    <td class="px-3 py-2 text-xs text-gray-500">{{ $skill->created_by_ai ? 'Yes' : 'No' }}</td>
                    <td class="px-3 py-2">
                        <form action="{{ route('admin.ai.skills.update',[$blog->blog_key,$skill]) }}" method="POST">
                            @csrf @method('PUT')
                            <select name="status" onchange="this.form.submit()" class="text-xs border border-gray-200 rounded px-1.5 py-0.5">
                                <option value="draft" {{ $skill->status==='draft'?'selected':'' }}>Draft</option>
                                <option value="active" {{ $skill->status==='active'?'selected':'' }}>Active</option>
                                <option value="inactive" {{ $skill->status==='inactive'?'selected':'' }}>Inactive</option>
                            </select>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
