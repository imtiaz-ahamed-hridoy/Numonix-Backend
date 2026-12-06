@extends('emails.layouts.master')

@section('content')
    <p>Hello {{ $firstName ?? $user->firstName() }},</p>

    <p>Your requested data export is attached to this email as a JSON file.</p>

    <p>Please keep this file safe &mdash; it contains your personal data from NumoniX.</p>

    <div class="signoff">
        <p style="margin-bottom:0;"><strong>NumoniX</strong><br><em>Harmony in Motion</em></p>
    </div>
@endsection
