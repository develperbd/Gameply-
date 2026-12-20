@extends('layouts.auth')

@section('title', 'Terms of use')

@section('content')
    <div class="eyebrow">Gameply policies</div>
    <h1>Terms of use</h1>
    <p class="intro">Draft platform rules for the Gameply entertainment service.</p>
    <h3>1. Account responsibility</h3>
    <p class="subtle">Keep your login credentials private and provide accurate account information. You are responsible for activity performed through your account. Notify the platform operator if you suspect unauthorized access.</p>
    <h3>2. Entertainment-only games</h3>
    <p class="subtle">Gameply's initial games are entertainment experiences. No real-money wagering, deposits, withdrawals, cash prizes, or redeemable balances are offered. Scores and practice selections have no monetary value.</p>
    <h3>3. Fair play and prohibited conduct</h3>
    <p class="subtle">Do not exploit defects, interfere with other users, automate abusive traffic, attempt unauthorized access, manipulate results, or disrupt platform services.</p>
    <h3>4. Platform availability and content</h3>
    <p class="subtle">Features may change during development. The operator may restrict access to protect users, platform integrity, or service availability.</p>
    <h3>5. Intellectual property</h3>
    <p class="subtle">Gameply software, names, artwork, and content may not be copied, redistributed, or commercially reused without permission or a valid license.</p>
    <h3>6. Policy updates</h3>
    <p class="subtle">These are starter terms for development and must be reviewed and completed by the operator before public launch. The final version should identify the legal operator, contact details, governing law, dispute process, and effective date.</p>
    <div class="links"><a href="{{ route('register') }}">Back to registration</a><a href="{{ route('privacy') }}">Privacy notice</a></div>
@endsection
