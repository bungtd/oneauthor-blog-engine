@extends('layouts.admin')
@section('content')
<div class="max-w-2xl">
    <h1 class="text-xl font-bold text-gray-900 mb-6">Edit Ad Code</h1>
    <form action="{{ route('admin.ads.update',[$blog->blog_key,$adCode]) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-6 space-y-4">@csrf @method('PUT')
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Ad Space *</label><select name="adspace_id" required class="input">@foreach($adSpaces as $as)<option value="{{ $as->id }}" @selected(old('adspace_id',$adCode->adspace_id)==$as->id)>{{ $as->label }} ({{ $as->placement_key }})</option>@endforeach</select></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Provider *</label><select name="provider" required class="input"><option value="adsense" @selected($adCode->provider==='adsense')>Google AdSense</option><option value="custom" @selected($adCode->provider==='custom')>Custom</option><option value="none" @selected($adCode->provider==='none')>None</option></select></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Device</label><select name="device" class="input"><option value="all" @selected($adCode->device==='all')>All</option><option value="desktop" @selected($adCode->device==='desktop')>Desktop</option><option value="mobile" @selected($adCode->device==='mobile')>Mobile</option></select></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Page Type</label><select name="page_type" class="input"><option value="" @selected(!$adCode->page_type)>All Pages</option>@foreach($pageTypes as $pt)<option value="{{ $pt }}" @selected($adCode->page_type===$pt)>{{ ucfirst($pt) }}</option>@endforeach</select></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Ad Code *</label><textarea name="ad_code" rows="6" required class="input font-mono text-xs">{{ old('ad_code',$adCode->ad_code) }}</textarea></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="input"><option value="active" @selected($adCode->status==='active')>Active</option><option value="inactive" @selected($adCode->status==='inactive')>Inactive</option></select></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><input type="text" name="notes" value="{{ old('notes',$adCode->notes) }}" class="input"></div>
        <div class="flex gap-2"><button type="submit" class="btn btn-primary">Save</button><a href="{{ route('admin.ads.index',$blog->blog_key) }}" class="btn btn-outline btn-sm">Cancel</a></div>
    </form>
</div>
@endsection
