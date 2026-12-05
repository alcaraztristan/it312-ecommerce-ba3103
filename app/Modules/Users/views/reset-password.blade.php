@extends('layouts.app')

@section('title', 'Reset password')

@section('content')
<div class="max-w-sm mx-auto bg-white rounded shadow p-6">
    <h1 class="text-xl font-bold mb-4">Choose a new password</h1>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ old('email', $email) }}">
        <div>
            <label class="block text-sm mb-1">New password</label>
            <input type="password" name="password" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm mb-1">Confirm new password</label>
            <input type="password" name="password_confirmation" required class="w-full border rounded px-3 py-2">
        </div>
        <button class="w-full bg-gray-900 text-white rounded py-2">Reset password</button>
    </form>
</div>
@endsection