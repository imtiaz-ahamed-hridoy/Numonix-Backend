<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thank You | NumoniX Founding Member Feedback</title>
    <style>
        :root{--navy:#122f51;--blue:#0c4175;--muted:#526174;--line:#d9e1ea;--paper:#f6f8fb}
        *{box-sizing:border-box}
        body{margin:0;background:var(--paper);color:var(--navy);font:16px/1.6 system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
        header{background:#fff;color:var(--navy);text-align:center;padding:28px 24px 24px;border-bottom:1px solid var(--line)}
        header img{display:block;width:225px;max-width:78%;height:auto;margin:0 auto}
        main{max-width:640px;padding:36px 20px 52px;margin:auto}
        .thanks{background:#fff;border:1px solid var(--line);border-radius:16px;padding:42px 26px;text-align:center;box-shadow:0 4px 20px #122f5107}
        .checkmark{border:1px solid #b3d8c1;background:#e8f5ec;color:#16713c;border-radius:50%;width:58px;height:58px;display:grid;place-items:center;margin:0 auto 20px;font-size:28px}
        h1{font-family:Georgia,serif;font-weight:600;font-size:28px;margin:0 0 14px;line-height:1.25}
        p{color:var(--muted);max-width:480px;margin:14px auto;font-size:15px}
        footer{color:var(--muted);font-size:12px;text-align:center;margin:24px 0 0}
        footer a{color:var(--blue)}
    </style>
</head>
<body>
<header>
    <img src="{{ asset('images/email/numonix-logo-light.png') }}" alt="NumoniX &mdash; Harmony in Motion">
</header>
<main>
    <section class="thanks">
        <div class="checkmark" aria-hidden="true">&#10003;</div>
        <h1>Thank you for sharing your feedback.</h1>
        <p>As one of the first people to experience NumoniX, your insights are particularly valuable to us. Your feedback will help inform the continued development and improvement of NumoniX.</p>
        <p>Your trial status and eligibility for your exclusive Founder rate (&pound;25/month) remain unaffected.</p>
        <p><strong>NumoniX</strong><br><em>Harmony in Motion</em></p>
    </section>

    <footer>
        <a href="mailto:support@numonix.app">support@numonix.app</a> &middot; <a href="https://numonix.app/privacy-policy/" target="_blank" rel="noopener">Privacy Policy</a><br>
        &copy; {{ date('Y') }} Novavec Ltd. All rights reserved.
    </footer>
</main>
</body>
</html>
