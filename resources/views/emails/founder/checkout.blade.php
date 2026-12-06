@extends('emails.layouts.master')

@section('content')
    <p>Hello {{ $firstName ?? $user->firstName() }},</p>

    <p>Today marks the end of your complimentary 30-day Founder trial.</p>

    <p>We hope your experience with NumoniX has given you a new perspective on harmony and its possibilities through Functional Numeric Harmony.</p>

    <p>As one of our Founders, you now have the exclusive opportunity to continue enjoying full Tier 2 access at your protected Founder membership rate of <strong>&pound;25 per month</strong>, rather than the standard Tier 2 membership rate of &pound;49 per month.</p>

    <p>Your exclusive Founder rate will remain unchanged for as long as you maintain an uninterrupted Founder subscription. This rate will not be available to the general public.</p>

    <div class="cta-wrap">
        <a href="{{ $checkoutLink }}" class="button">Secure Your Founder Membership &ndash; &pound;25/month</a>
    </div>

    <p>Simply complete your subscription through our secure checkout to continue enjoying full access to NumoniX. This exclusive Founder offer remains open for {{ $offerValidityDays ?? config('cashier.founder_offer_validity_days', 14) }} days following your trial.</p>

    <p>If you choose not to subscribe, you can still explore our free Foundation content.</p>

    @if($showFeedbackInvitation ?? ! $user->founder_review_completed)
        <hr class="divider">

        <p>If you haven't already shared your experience with us, we would welcome your feedback.</p>

        <div class="cta-wrap">
            <a href="{{ $feedbackUrl }}" class="button-secondary">Share Your Feedback &ndash; Optional</a>
        </div>
    @endif

    <p>Thank you for being among the first to experience NumoniX and for being part of its journey.</p>

    <div class="signoff">
        <p style="margin-bottom:0;"><strong>NumoniX</strong><br><em>Harmony in Motion</em></p>
    </div>
@endsection
