@extends('layouts.auth')

@section('title', 'Create account')

@section('content')
    <div class="eyebrow">Join the arena</div>
    <h1>Create your account</h1>
    <p class="intro">Your player identity starts here.</p>

    @if ($errors->any())
        <div class="errors" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <label for="name">Display name</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="120" required autofocus>
        <label for="username">Username</label>
        <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" minlength="3" maxlength="40" pattern="[A-Za-z0-9_]+" required>
        <p class="subtle">3–40 characters; letters, numbers and underscore.</p>
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
        <p class="subtle">At least 12 characters, including letters and numbers.</p>
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
        <label class="remember"><input type="checkbox" name="terms" value="1" required> I agree to the <a href="{{ route('terms') }}">Terms of use</a> and have read the <a href="{{ route('privacy') }}">Privacy notice</a>.</label>
        <button class="button" type="submit">Create player account</button>
    </form>
    <div class="links"><span class="subtle">Already registered?</span><a href="{{ route('login') }}">Sign in</a></div>
@endsection
