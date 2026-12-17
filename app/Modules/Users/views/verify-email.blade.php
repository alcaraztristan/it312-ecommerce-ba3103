@extends('layouts.app')

@section('title', 'Verify your email')

@section('content')
<div class="max-w-md mx-auto bg-white rounded shadow p-6">
    <h1 class="text-2xl font-bold mb-3">Verify your email</h1>
    <p class="text-sm text-gray-600 mb-4">
        We sent a verification link to {{ auth()->user()->email }}. Click the link in that email to verify your address.
    </p>
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="bg-gray-900 text-white rounded px-4 py-2">Resend verification email</button>
    </form>
</div>
@endsection