@extends('emails.layouts.master')

@section('content')
    <p>Hello {{ explode(' ', trim($user->name ?? 'there'))[0] }},</p>

    <p>We received a request to reset the password for your NumoniX account. Enter this code in the app to continue:</p>

    <div class="code-block">{{ $otp }}</div>

    <p>This code expires in 10 minutes.</p>

    <p>If you did not request a password reset, you can safely ignore this email. Your password will not be changed.</p>

    <p class="signoff"><strong>NumoniX</strong><br><em>Harmony in Motion</em></p>
@endsection
