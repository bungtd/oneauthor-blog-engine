@extends('layouts.auth')
@section('title', 'Reset Password')
@section('content')
<h1 class="text-xl font-bold mb-4">Reset Password</h1>
<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="mb-4">
        <label class="block text-sm font-medium mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required
            class="w-full px-3 py-2 border rounded">
    </div>
    <div class="mb-4">
        <label class="block text-sm font-medium mb-1">New Password</label>
        <input type="password" name="password" required
            class="w-full px-3 py-2 border rounded @error('password') border-red-500 @enderror">
        @error('password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <div class="mb-4">
        <label class="block text-sm font-medium mb-1">Confirm Password</label>
        <input type="password" name="password_confirmation" required class="w-full px-3 py-2 border rounded">
    </div>
    <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700">Reset Password</button>
</form>
@endsection
