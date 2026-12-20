@extends('layouts.auth')

@section('title', 'Choose a new password')

@section('content')
    <div class="eyebrow">Secure recovery</div>
    <h1>Choose a new password</h1>
    <p class="intro">Create a new password for your Gameply account.</p>

    @if ($errors->any())
        <div class="errors" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" autocomplete="email" required autofocus>
        <label for="password">New password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
        <label for="password_confirmation">Confirm new password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
        <button class="button" type="submit">Update password</button>
    </form>
    <div class="links"><a href="{{ route('login') }}">Back to sign in</a></div>
@endsection
