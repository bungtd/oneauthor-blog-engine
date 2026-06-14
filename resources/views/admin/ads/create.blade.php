@extends('layouts.admin')
@section('content')
<div class="max-w-2xl">
    <h1 class="text-xl font-bold text-gray-900 mb-6">Create Ad Code</h1>
    <form action="{{ route('admin.ads.store',$blog->blog_key) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-6 space-y-4">@csrf
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Ad Space *</label><select name="adspace_id" required class="input">@foreach($adSpaces as $as)<option value="{{ $as->id }}">{{ $as->label }} ({{ $as->placement_key }})</option>@endforeach</select></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Provider *</label><select name="provider" required class="input"><option value="adsense">Google AdSense</option><option value="custom">Custom</option><option value="none">None (placeholder)</option></select></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Device</label><select name="device" class="input"><option value="all">All Devices</option><option value="desktop">Desktop</option><option value="mobile">Mobile</option></select></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Page Type</label><select name="page_type" class="input"><option value="">All Pages</option>@foreach($pageTypes as $pt)<option value="{{ $pt }}">{{ ucfirst($pt) }}</option>@endforeach</select></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Ad Code *</label><textarea name="ad_code" rows="6" required class="input font-mono text-xs" placeholder="<script async src='...'></script>"></textarea></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="input"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><input type="text" name="notes" class="input" placeholder="Optional"></div>
        <button type="submit" class="btn btn-primary">Create</button>
    </form>
</div>
@endsection
