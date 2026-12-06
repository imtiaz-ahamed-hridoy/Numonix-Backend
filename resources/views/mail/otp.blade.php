@extends('emails.layouts.master')

@section('content')
    <p>Hello {{ explode(' ', trim($user->name ?? 'there'))[0] }},</p>

    <p>Welcome to NumoniX. To finish setting up your account, enter this code in the app:</p>

    <div class="code-block">{{ $otp }}</div>

    <p>This code expires in 10 minutes. If you didn't create a NumoniX account, you can safely ignore this email.</p>

    <p class="signoff"><strong>NumoniX</strong><br><em>Harmony in Motion</em></p>
@endsection
