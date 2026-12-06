<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Founder Checkout Link Unavailable | NumoniX</title>
    <style>
        :root{--navy:#122f51;--blue:#0c4175;--muted:#526174;--line:#d9e1ea;--paper:#f6f8fb}
        *{box-sizing:border-box}
        body{margin:0;background:var(--paper);color:var(--navy);font:16px/1.6 system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
        header{background:#fff;text-align:center;padding:28px 24px 24px;border-bottom:1px solid var(--line)}
        header img{display:block;width:225px;max-width:78%;height:auto;margin:0 auto}
        main{max-width:600px;padding:36px 20px 52px;margin:auto}
        .card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:38px 28px;text-align:center;box-shadow:0 4px 20px #122f5107}
        .badge{display:inline-block;padding:5px 14px;border-radius:999px;background:#fff3e4;border:1px solid #e3bf8c;color:#6b4316;font-size:12px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;margin-bottom:16px}
        h1{font-family:Georgia,serif;font-weight:600;font-size:26px;margin:0 0 14px;line-height:1.25}
        p{color:var(--muted);max-width:460px;margin:14px auto;font-size:15px}
        .btn{display:inline-block;margin-top:16px;padding:12px 24px;border-radius:8px;background:var(--blue);color:#fff;text-decoration:none;font-weight:700;font-size:15px}
        footer{color:var(--muted);font-size:12px;text-align:center;margin:24px 0 0}
        footer a{color:var(--blue)}
    </style>
</head>
<body>
<header>
    <img src="{{ asset('images/email/numonix-logo-light.png') }}" alt="NumoniX &mdash; Harmony in Motion">
</header>
<main>
    <section class="card">
        <div class="badge">Offer Unavailable</div>
        @if(($reason ?? 'expired') === 'invalid')
            <h1>This checkout link is not valid.</h1>
            <p>We could not verify this Founder checkout link. Please check your most recent email from NumoniX or sign in to the app to view standard membership options.</p>
        @elseif(($reason ?? 'expired') === 'unavailable')
            <h1>Checkout is temporarily unavailable.</h1>
            <p>We could not prepare your checkout session right now. Please try again in a few moments or contact our support team for assistance.</p>
        @else
            <h1>Your exclusive Founder offer has expired.</h1>
            <p>The {{ config('cashier.founder_offer_validity_days', 14) }}-day validity period for your exclusive &pound;25/month Founder offer has ended{{ ! empty($expiresAt) ? ' (expired on ' . $expiresAt->format('j F Y') . ')' : '' }}.</p>
            <p>You still retain access to our free Foundation content inside the NumoniX app, and you can upgrade to our standard Tier 1 (&pound;34/month) or Tier 2 (&pound;49/month) plans at any time.</p>
        @endif

        <a href="mailto:support@numonix.app" class="btn">Contact Support</a>
    </section>

    <footer>
        <a href="mailto:support@numonix.app">support@numonix.app</a> &middot; <a href="https://numonix.app/privacy-policy/" target="_blank" rel="noopener">Privacy Policy</a><br>
        &copy; {{ date('Y') }} Novavec Ltd. All rights reserved.
    </footer>
</main>
</body>
</html>
