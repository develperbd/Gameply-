@extends('layouts.auth')

@section('title', 'Sign in')

@section('content')
    <div class="eyebrow">Welcome back</div>
    <h1>Sign in to Gameply</h1>
    <p class="intro">Continue to your games and player dashboard.</p>

    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="errors" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <label for="login">Email or username</label>
        <input id="login" name="login" type="text" value="{{ old('login') }}" autocomplete="username" maxlength="254" required autofocus placeholder="you@example.com or username">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Your password">
        <div class="row">
            <label class="remember"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <a class="subtle" href="{{ route('password.request') }}">Forgot password?</a>
        </div>
        <button class="button" type="submit">Sign in securely</button>
    </form>
    <div class="links"><span class="subtle">New to Gameply?</span><a href="{{ route('register') }}">Create an account</a></div>
@endsection
