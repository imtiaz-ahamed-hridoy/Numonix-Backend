@extends('emails.layouts.master')

@section('content')
    <p>Hello {{ $firstName ?? $user->firstName() }},</p>

    <p>Thank you for becoming a NumoniX Founder.</p>

    <p>Your payment has been successful, and your Founder membership is now active.</p>

    <p>As one of our earliest members, you are part of a select group of people supporting NumoniX from the very beginning. We are delighted to have you continue this journey with us.</p>

    <p>Your Founder membership includes:</p>

    <ul>
        <li>Full access to all premium lessons and quizzes</li>
        <li>Core Theory</li>
        <li>Full Functional Ear Training</li>
        <li>All Case Studies</li>
        <li>Harmonic Builder</li>
        <li>Advanced Insights</li>
        <li>FNH Composition Tools</li>
        <li>Learning progress tracking</li>
    </ul>

    <p>As NumoniX continues to evolve, new educational content, case studies, exercises and learning resources will be added periodically. Your Founder membership gives you ongoing access to this expanding library of content.</p>

    <p>Your membership renews monthly at your protected Founder rate of <strong>&pound;25 per month</strong>, which you will retain for as long as your subscription remains uninterrupted.</p>

    <p>You can manage or cancel your subscription at any time through your account settings.</p>

    <p>Simply open the NumoniX app and sign in to continue exploring Functional Numeric Harmony.</p>

    <p>Thank you for your support and for being part of the future of NumoniX.</p>

    <div class="signoff">
        <p style="margin-bottom:0;"><strong>NumoniX</strong><br><em>Harmony in Motion</em></p>
    </div>
@endsection
