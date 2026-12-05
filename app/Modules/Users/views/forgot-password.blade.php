@extends('layouts.app')

@section('title', 'Forgot password')

@section('content')
<div class="max-w-sm mx-auto bg-white rounded shadow p-6">
    <h1 class="text-xl font-bold mb-4">Forgot your password?</h1>
    <p class="text-sm text-gray-600 mb-4">Enter your email and we'll send you a link to reset it.</p>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required class="w-full border rounded px-3 py-2">
        </div>
        <button class="w-full bg-gray-900 text-white rounded py-2">Send reset link</button>
    </form>
    <p class="text-sm mt-4"><a href="{{ route('login') }}" class="underline">Back to login</a></p>
</div>
@endsection