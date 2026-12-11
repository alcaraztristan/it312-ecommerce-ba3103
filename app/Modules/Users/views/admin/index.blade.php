@extends('layouts.app')

@section('title', 'Manage users')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.dashboard') }}" class="text-sm underline">Back to admin dashboard</a>
    <h1 class="text-2xl font-bold mt-2">Manage users</h1>
</div>

@if (session('status'))
    <p class="mb-4 text-sm text-green-700">{{ session('status') }}</p>
@endif
@error('role')
    <p class="mb-4 text-sm text-red-700">{{ $message }}</p>
@enderror

<div class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-left text-sm">
        <caption class="sr-only">Registered users and their roles</caption>
        <thead class="bg-gray-100">
            <tr>
                <th scope="col" class="px-4 py-3">Name</th>
                <th scope="col" class="px-4 py-3">Email</th>
                <th scope="col" class="px-4 py-3">Joined</th>
                <th scope="col" class="px-4 py-3">Role</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($users as $user)
                <tr class="border-t">
                    <th scope="row" class="px-4 py-3 font-medium">{{ $user->name }}</th>
                    <td class="px-4 py-3">{{ $user->email }}</td>
                    <td class="px-4 py-3">{{ $user->created_at?->format('M d, Y') }}</td>
                    <td class="px-4 py-3">
                        @if ($user->is(auth()->user()))
                            {{ ucfirst($user->role) }} (you)
                        @else
                            <form method="POST" action="{{ route('admin.users.role', $user) }}"
                                  class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="role" aria-label="Role for {{ $user->name }}" class="border rounded px-2 py-1">
                                    <option value="customer" @selected($user->role === 'customer')>Customer</option>
                                    <option value="admin" @selected($user->role === 'admin')>Admin</option>
                                </select>
                                <button type="submit" class="underline">Save</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-6">{{ $users->links() }}</div>
@endsection