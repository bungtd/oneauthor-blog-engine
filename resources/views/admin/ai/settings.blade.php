@extends('layouts.admin')

@section('content')
<div class="max-w-4xl">
    <h1 class="text-xl font-bold text-gray-900 mb-6">AI Settings</h1>

    <form action="{{ route('admin.ai.settings.update', $blog->blog_key) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-6 space-y-6">
        @csrf @method('PUT')

        <div class="border-b border-gray-100 pb-6">
            <h3 class="text-base font-semibold text-gray-900 mb-4">Provider &amp; Models</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach([['default_provider_id','Default Provider',$providers,'id','name','status'], ['default_model_id','Default Model',$models,'id','display_name','provider.name']] as [$name,$label,$items,$idKey,$displayKey,$extraKey])
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ $label }}</label>
                    <select name="{{ $name }}" class="input">
                        <option value="">-- None --</option>
                        @foreach($items as $item)
                            <option value="{{ $item->$idKey }}" {{ $settings->$name == $item->$idKey ? 'selected' : '' }}>
                                {{ $item->$displayKey }}{{ $extraKey ? ' ('.data_get($item,$extraKey).')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endforeach
                @foreach([['planner_model_id','Planner Model'],['writer_model_id','Writer Model'],['reviewer_model_id','Reviewer Model']] as [$name,$label])
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ $label }}</label>
                    <select name="{{ $name }}" class="input">
                        <option value="">-- Use Default --</option>
                        @foreach($models as $m)<option value="{{ $m->id }}" {{ $settings->$name == $m->id ? 'selected' : '' }}>{{ $m->display_name }}</option>@endforeach
                    </select>
                </div>
                @endforeach
            </div>
        </div>

        <div class="border-b border-gray-100 pb-6">
            <h3 class="text-base font-semibold text-gray-900 mb-4">Generation</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Temperature</label><input type="number" step="0.1" name="temperature" value="{{ $settings->temperature }}" class="input"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Max Tokens</label><input type="number" name="max_tokens" value="{{ $settings->max_tokens }}" class="input"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Retry Attempts</label><input type="number" name="retry_attempts" value="{{ $settings->retry_attempts }}" class="input"></div>
            </div>
        </div>

        <div class="border-b border-gray-100 pb-6">
            <h3 class="text-base font-semibold text-gray-900 mb-4">Token Saving</h3>
            <div class="space-y-2">
                @foreach([['token_saving_mode','Enable Token Saving Mode',$settings->token_saving_mode],['use_compact_profile','Use Compact Profile',$settings->use_compact_profile],['store_full_prompts','Store Full Prompts',$settings->store_full_prompts]] as [$name,$label,$checked])
                <label class="flex items-center gap-2 cursor-pointer"><input type="hidden" name="{{ $name }}" value="0"><input type="checkbox" name="{{ $name }}" value="1" {{ $checked ? 'checked' : '' }} class="rounded border-gray-300"><span class="text-sm text-gray-700">{{ $label }}</span></label>
                @endforeach
            </div>
        </div>

        <div class="border-b border-gray-100 pb-6">
            <h3 class="text-base font-semibold text-gray-900 mb-4">Quality &amp; Scheduling</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Quality Threshold</label><input type="number" name="quality_threshold" value="{{ $settings->quality_threshold }}" class="input"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Min Articles/Day</label><input type="number" name="daily_min_articles" value="{{ $settings->daily_min_articles }}" class="input"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Max Articles/Day</label><input type="number" name="daily_max_articles" value="{{ $settings->daily_max_articles }}" class="input"></div>
            </div>
            <div class="mt-3 space-y-2">
                @foreach([['auto_schedule_enabled','Auto-Schedule Approved Articles',$settings->auto_schedule_enabled],['high_risk_requires_review','High-Risk Requires Human Review',$settings->high_risk_requires_review]] as [$name,$label,$checked])
                <label class="flex items-center gap-2 cursor-pointer"><input type="hidden" name="{{ $name }}" value="0"><input type="checkbox" name="{{ $name }}" value="1" {{ $checked ? 'checked' : '' }} class="rounded border-gray-300"><span class="text-sm text-gray-700">{{ $label }}</span></label>
                @endforeach
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Save AI Settings</button>
    </form>
</div>
@endsection
