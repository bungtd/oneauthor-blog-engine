@extends('layouts.auth')
@section('title', 'Forgot Password')
@section('content')
<h1 class="text-xl font-bold mb-4">Forgot Password</h1>
<p class="text-sm text-gray-600 mb-4">Enter your email and we'll send you a reset link.</p>
@if(session('status'))<div class="mb-4 p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <div class="mb-4">
        <label class="block text-sm font-medium mb-1">Email</label>
        <input type="email" name="email" required
            class="w-full px-3 py-2 border rounded @error('email') border-red-500 @enderror">
        @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700">Send Reset Link</button>
</form>
<p class="mt-4 text-center text-sm"><a href="{{ route('login') }}" class="text-blue-600 hover:underline">Back to Login</a></p>
@endsection
