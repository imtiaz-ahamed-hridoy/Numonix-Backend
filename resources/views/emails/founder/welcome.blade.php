@extends('emails.layouts.master')

@section('content')
    <p>Hello {{ $firstName ?? $user->firstName() }},</p>

    <p>We are delighted to invite you to join the NumoniX Founder's Programme.</p>

    <p>Following your application for Founding Access, you have been selected to experience NumoniX ahead of our official public launch, with 30 days of complimentary access to our highest membership tier.</p>

    <p>As one of our first members, you will have exclusive early access to:</p>

    <ul>
        <li>All premium lessons and quizzes</li>
        <li>Core Theory</li>
        <li>Full Functional Ear Training</li>
        <li>All Case Studies</li>
        <li>Harmonic Builder</li>
        <li>Advanced Insights</li>
        <li>FNH Composition Tools</li>
        <li>Learning progress tracking</li>
    </ul>

    <p>NumoniX is a continually evolving learning platform, with new educational content, case studies, exercises and learning resources added periodically to further enrich your experience and deepen your understanding of Functional Numeric Harmony.</p>

    <p>This is your opportunity to discover Functional Numeric Harmony, explore the full capabilities of NumoniX and be part of its journey from the very beginning.</p>

    <p>As a selected Founder, you will also have the exclusive opportunity to continue your membership at our Founder rate of &pound;25 per month following your complimentary trial. This rate will not be available to the general public.</p>

    <p>There is no obligation to subscribe.</p>

    <div class="cta-wrap">
        @if(!empty($activationUrl))
            <a href="{{ $activationUrl }}" class="button">Activate Your 30-Day Founder Access</a>
        @else
            <a href="{{ $setupUrl ?? route('password.request') }}" class="button">Activate Your 30-Day Founder Access</a>
        @endif
    </div>

    <p>Your 30-day trial begins upon activation. Towards the end of your trial, we will send you a reminder, followed by your personal link to secure your Founder membership.</p>

    <p>Thank you for your early interest in NumoniX. We look forward to welcoming you as one of our Founders.</p>

    <div class="signoff">
        <p style="margin-bottom:0;"><strong>NumoniX</strong><br><em>Harmony in Motion</em></p>
    </div>
@endsection
