@extends('layouts.auth')

@section('title', 'Reset password')

@section('content')
    <div class="eyebrow">Account recovery</div>
    <h1>Forgot your password?</h1>
    <p class="intro">Enter your account email. If an account matches, we will send a reset link.</p>

    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="errors" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        <button class="button" type="submit">Send reset link</button>
    </form>
    <div class="links"><a href="{{ route('login') }}">Back to sign in</a></div>
@endsection
