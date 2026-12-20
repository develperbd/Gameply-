@extends('layouts.auth')

@section('title', 'Privacy notice')

@section('content')
    <div class="eyebrow">Gameply policies</div>
    <h1>Privacy notice</h1>
    <p class="intro">Draft overview of account data used by the platform.</p>
    <h3>1. Information collected</h3>
    <p class="subtle">The platform may process your display name, username, email address, password hash, account status, profile preferences, session data, and game activity needed to operate your account.</p>
    <h3>2. How information is used</h3>
    <p class="subtle">Information is used to authenticate accounts, provide games, protect platform integrity, recover accounts, administer permissions, and troubleshoot service issues.</p>
    <h3>3. Security and sharing</h3>
    <p class="subtle">Passwords are stored as hashes. Session and account data are protected using application security controls. Personal information should not be sold or shared for unrelated advertising. Service providers may process data only where required to operate platform functions.</p>
    <h3>4. Retention and account requests</h3>
    <p class="subtle">Data should be retained only as long as needed for service, security, and applicable legal obligations. The operator must publish a working contact method for access, correction, and deletion requests before public launch.</p>
    <h3>5. Cookies and sessions</h3>
    <p class="subtle">The platform uses session cookies for authentication and security. Essential session functionality is required for sign-in and protected game pages.</p>
    <h3>6. Draft status</h3>
    <p class="subtle">This is a starter notice, not a jurisdiction-specific legal policy. The operator must complete a data inventory, retention schedule, contact details, hosting/provider disclosures, and legal review before public launch.</p>
    <div class="links"><a href="{{ route('register') }}">Back to registration</a><a href="{{ route('terms') }}">Terms of use</a></div>
@endsection
