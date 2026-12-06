@extends('emails.layouts.master')

@section('content')
    <p>Hello {{ $firstName ?? $user->firstName() }},</p>

    <p>We hope you have been enjoying your exclusive Founder access and discovering a new way to understand harmony through NumoniX.</p>

    <p>Your complimentary 30-day Founder trial is coming to an end on <strong>{{ $trialExpiryDate ?? ($user->founder_trial_ends_at ? $user->founder_trial_ends_at->format('j F Y') : '') }}</strong>.</p>

    <p>As one of our Founders, you have the exclusive opportunity to continue enjoying full access to NumoniX at your Founder membership rate of <strong>&pound;25 per month</strong>, which you can retain for as long as your subscription remains active.</p>

    <p>Your personal checkout link will be sent to you when your trial ends.</p>

    @if($showFeedbackInvitation ?? ! $user->founder_review_completed)
        <hr class="divider">

        <p><strong>We would love to hear from you.</strong></p>

        <p>As one of the first people to experience NumoniX, your feedback is particularly valuable in helping us shape its future. If you would like to share your experience, we invite you to complete our short feedback form.</p>

        <div class="cta-wrap">
            <a href="{{ $feedbackUrl }}" class="button-secondary">Share Your Feedback</a>
        </div>

        <p>Participation is entirely optional and does not affect your eligibility for Founder membership.</p>
    @endif

    <p>Thank you for being part of the NumoniX Founder's Programme.</p>

    <div class="signoff">
        <p style="margin-bottom:0;"><strong>NumoniX</strong><br><em>Harmony in Motion</em></p>
    </div>
@endsection
