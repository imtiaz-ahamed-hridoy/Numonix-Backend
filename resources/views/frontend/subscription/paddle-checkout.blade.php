<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Secure Checkout | NumoniX</title>
    <style>
        :root{--navy:#122f51;--blue:#0c4175;--muted:#526174;--line:#d9e1ea;--paper:#f6f8fb}
        *{box-sizing:border-box}
        body{margin:0;background:var(--paper);color:var(--navy);font:16px/1.6 system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
        header{background:#fff;text-align:center;padding:24px 20px;border-bottom:1px solid var(--line)}
        header img{display:block;width:210px;max-width:76%;height:auto;margin:0 auto 10px}
        .env{display:inline-block;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700;background:#edf4fb;color:var(--blue);border:1px solid #bfd1e5}
        main{max-width:560px;padding:36px 20px 56px;margin:auto}
        .card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:34px 28px;text-align:center;box-shadow:0 4px 20px #122f5108}
        h1{font-family:Georgia,serif;font-weight:600;font-size:26px;margin:0 0 10px}
        p{color:var(--muted);font-size:15px;margin:0 0 20px}
        .summary{background:#f8fafc;border:1px solid var(--line);border-radius:10px;padding:16px;text-align:left;margin-bottom:24px}
        .summary-row{display:flex;justify-content:space-between;font-size:14px;padding:4px 0}
        .summary-row strong{color:var(--navy)}
        .btn{display:inline-block;width:100%;padding:14px 22px;border:0;border-radius:9px;background:var(--blue);color:#fff;font:inherit;font-weight:700;cursor:pointer}
        .btn:hover{background:#082f59}
        .btn:disabled{opacity:.6;cursor:not-allowed}
        .status{margin-top:16px;padding:12px 14px;border-radius:8px;background:#fff3e4;border:1px solid #e3bf8c;color:#6b4316;font-size:14px;display:none}
        footer{color:var(--muted);font-size:12px;text-align:center;margin:24px 0 0}
        footer a{color:var(--blue)}
    </style>
</head>
<body>
<header>
    <img src="{{ asset('images/email/numonix-logo-light.png') }}" alt="NumoniX &mdash; Harmony in Motion">
    <div class="env">{{ config('cashier.sandbox') ? 'Paddle Sandbox Checkout' : 'Secure Checkout' }}</div>
</header>

<main>
    <section class="card">
        <h1>Complete Your NumoniX Membership</h1>

        @if(!empty($transactionId))
            <p>Your personalised checkout session is ready. If the payment window does not open automatically, click the button below.</p>

            @if(!empty($summary))
                <div class="summary">
                    <div class="summary-row">
                        <span>Membership</span>
                        <strong>{{ $summary['label'] }}</strong>
                    </div>
                    <div class="summary-row">
                        <span>Billing</span>
                        <strong>{{ $summary['amount'] }}</strong>
                    </div>
                    <div class="summary-row">
                        <span>Reference</span>
                        <strong>{{ $transactionId }}</strong>
                    </div>
                </div>
            @endif

            <button type="button" id="open-checkout-btn" class="btn">Open Secure Checkout</button>
            <div id="checkout-error" class="status" role="alert"></div>
        @else
            <p>No active checkout transaction was provided. Please open the link directly from your NumoniX app or invitation email.</p>
        @endif
    </section>

    <footer>
        <a href="mailto:support@numonix.app">support@numonix.app</a> &middot; <a href="https://numonix.app/privacy-policy/" target="_blank" rel="noopener">Privacy Policy</a><br>
        &copy; {{ date('Y') }} Novavec Ltd. All rights reserved.
    </footer>
</main>

@if(!empty($transactionId))
<script src="https://cdn.paddle.com/paddle/v2/paddle.js"></script>
<script>
const paddleClientToken = @json(config('cashier.client_side_token'));
const isSandbox = @json((bool) config('cashier.sandbox'));
const transactionId = @json($transactionId);
const successUrl = @json(route('subscription.success'));
const errorBox = document.getElementById('checkout-error');
const openBtn = document.getElementById('open-checkout-btn');

function openPaddleTransaction() {
    errorBox.style.display = 'none';
    if (!window.Paddle || !paddleClientToken) {
        errorBox.textContent = 'Payment checkout script could not be initialized. Please check your configuration or contact support@numonix.app.';
        errorBox.style.display = 'block';
        return;
    }

    try {
        Paddle.Checkout.open({
            transactionId: transactionId,
            settings: {
                displayMode: 'overlay',
                theme: 'light',
                locale: 'en',
                successUrl: successUrl
            }
        });
    } catch (e) {
        errorBox.textContent = e && e.message ? e.message : 'Unable to launch Paddle checkout right now.';
        errorBox.style.display = 'block';
    }
}

if (window.Paddle && paddleClientToken) {
    if (isSandbox) {
        Paddle.Environment.set('sandbox');
    }
    Paddle.Initialize({
        token: paddleClientToken,
        eventCallback: function (event) {
            if (event && event.name === 'checkout.completed') {
                window.location.href = successUrl;
            }
        }
    });
    window.addEventListener('DOMContentLoaded', () => {
        openPaddleTransaction();
    });
}

if (openBtn) {
    openBtn.addEventListener('click', openPaddleTransaction);
}
</script>
@endif
</body>
</html>
