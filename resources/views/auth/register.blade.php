@extends('layouts.auth')
@section('title','Register')
@section('content')
<h1 class="text-lg font-bold text-[#1a1a1a] font-display mb-5">Create Account</h1>
<form method="POST" action="{{ route('register') }}">
    @csrf
    <div class="mb-4">
        <label class="block text-sm font-medium text-[#5C574F] mb-1">Name</label>
        <input type="text" name="name" value="{{ old('name') }}" required autofocus class="input @error('name') border-red-400 @enderror">
        @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <div class="mb-4">
        <label class="block text-sm font-medium text-[#5C574F] mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required class="input @error('email') border-red-400 @enderror">
        @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <div class="mb-4">
        <label class="block text-sm font-medium text-[#5C574F] mb-1">Password</label>
        <input type="password" name="password" required class="input @error('password') border-red-400 @enderror">
        @error('password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <div class="mb-5">
        <label class="block text-sm font-medium text-[#5C574F] mb-1">Confirm Password</label>
        <input type="password" name="password_confirmation" required class="input">
    </div>
    <button type="submit" class="btn btn-primary w-full">Register</button>
</form>
<p class="mt-4 text-center text-sm text-[#6B6762]">Already have an account? <a href="{{ route('login') }}" class="text-[#2D5A3F] font-semibold hover:underline">Sign in</a></p>
@endsection
