@extends('layouts.app')

@section('title', 'Protected Share Link')

@section('content')
    <div class="max-w-md mx-auto px-4 py-16">
        <form method="POST" action="{{ route('drive.public.unlock', $link->token) }}" class="rounded-xl border border-white/10 bg-white/5 p-6 space-y-4">
            @csrf
            <h1 class="text-xl font-semibold text-white">Password Required</h1>
            <p class="text-sm text-muted">Enter the password to access <strong>{{ $link->item->name }}</strong>.</p>
            <input type="password" name="password" required autofocus placeholder="Enter password" class="input w-full">
            @error('password')
                <p class="text-xs text-red-400">{{ $message }}</p>
            @enderror
            <button type="submit" class="tag border-accent text-accent w-full justify-center">Unlock</button>
        </form>
    </div>
@endsection
