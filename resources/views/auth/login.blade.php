@extends('layouts.auth')
@section('title','Sign In')
@section('content')
<h1 class="text-lg font-bold text-[#1a1a1a] font-display mb-5">Sign In</h1>
<form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="mb-4">
        <label class="block text-sm font-medium text-[#5C574F] mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus class="input @error('email') border-red-400 @enderror">
        @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <div class="mb-4">
        <label class="block text-sm font-medium text-[#5C574F] mb-1">Password</label>
        <input type="password" name="password" required class="input @error('password') border-red-400 @enderror">
        @error('password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <div class="mb-5"><label class="flex items-center text-sm text-[#6B6762]"><input type="checkbox" name="remember" class="mr-2 rounded border-[#E8E3D9]"> Remember me</label></div>
    <button type="submit" class="btn btn-primary w-full">Sign In</button>
</form>
<p class="mt-4 text-center text-sm text-[#6B6762]"><a href="{{ route('password.request') }}" class="text-[#2D5A3F] hover:underline font-medium">Forgot password?</a></p>
<p class="mt-2 text-center text-sm text-[#6B6762]">No account? <a href="{{ route('register') }}" class="text-[#2D5A3F] font-semibold hover:underline">Register</a></p>
@endsection
