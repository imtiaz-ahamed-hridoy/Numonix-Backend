<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>NumoniX | Private Staging Checkout</title>
    <style>
        :root{--navy:#122f51;--blue:#0c4175;--muted:#526174;--line:#d9e1ea;--paper:#f6f8fb}
        *{box-sizing:border-box}
        body{margin:0;background:var(--paper);color:var(--navy);font:16px/1.6 system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
        header{background:#fff;text-align:center;padding:24px 20px;border-bottom:1px solid var(--line)}
        header img{display:block;width:210px;max-width:76%;height:auto;margin:0 auto 12px}
        .env-pill{display:inline-block;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700;background:#fff3e4;color:#6b4316;border:1px solid #e3bf8c}
        main{max-width:960px;padding:32px 20px 56px;margin:auto}
        h1{font-family:Georgia,serif;font-weight:600;font-size:28px;margin:0 0 8px}
        .sub{color:var(--muted);margin:0 0 28px}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:20px}
        .plan{background:#fff;border:1px solid var(--line);border-radius:16px;padding:26px;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 4px 18px #122f5108}
        .plan.featured{border-color:var(--blue);box-shadow:0 8px 24px #0c417514}
        .plan h2{font-family:Georgia,serif;font-size:22px;margin:0 0 6px}
        .price{font-size:30px;font-weight:800;color:var(--blue);margin:8px 0 14px}
        .price span{font-size:14px;font-weight:500;color:var(--muted)}
        ul{padding-left:18px;color:var(--muted);font-size:14px;margin:0 0 22px}
        li{margin-bottom:6px}
        button{width:100%;padding:13px 18px;border:0;border-radius:9px;background:var(--blue);color:#fff;font:inherit;font-weight:700;cursor:pointer}
        button:hover{background:#082f59}
        button:disabled{opacity:.6;cursor:not-allowed}
        .notice{margin-top:20px;padding:12px 16px;border-radius:10px;background:#edf4fb;border:1px solid #bfd1e5;font-size:13px;color:var(--navy)}
        .error{margin-top:16px;padding:12px 16px;border-radius:10px;background:#fff3e4;border:1px solid #e3bf8c;font-size:14px;color:#6b4316;display:none}
    </style>
</head>
<body>
<header>
    <img src="{{ asset('images/email/numonix-logo-light.png') }}" alt="NumoniX &mdash; Harmony in Motion">
    <div class="env-pill">Private Staging Checkout &mdash; {{ config('cashier.sandbox') ? 'Paddle Sandbox' : 'Paddle Live' }}</div>
</header>

<main>
    <h1>Private NumoniX Membership Checkout</h1>
    <p class="sub">Signed in as <strong>{{ $user->name }}</strong> ({{ $user->email }}) &middot; Current tier: <strong>{{ $user->getTierDisplayName() }}</strong></p>

    <div class="grid">
        <div class="plan">
            <div>
                <h2>Tier 1 Membership</h2>
                <div class="price">&pound;34 <span>/ month</span></div>
                <ul>
                    <li>All Tier 1 lessons &amp; Core Theory</li>
                    <li>Guided Functional Ear Training</li>
                    <li>Progress tracking</li>
                </ul>
            </div>
            <button type="button" data-checkout-tier="tier_2" data-price-id="{{ config('cashier.tier_2_price_id') }}">
                Subscribe Tier 1 (&pound;34/mo)
            </button>
        </div>

        <div class="plan featured">
            <div>
                <h2>Tier 2 Membership</h2>
                <div class="price">&pound;49 <span>/ month</span></div>
                <ul>
                    <li>Full access to all premium lessons &amp; Core Theory</li>
                    <li>Full Functional Ear Training</li>
                    <li>Harmonic Builder, Case Studies &amp; Advanced Insights</li>
                </ul>
            </div>
            <button type="button" data-checkout-tier="tier_3" data-price-id="{{ config('cashier.tier_3_price_id') }}">
                Subscribe Tier 2 (&pound;49/mo)
            </button>
        </div>

        <div class="plan">
            <div>
                <h2>Tier 2 (Founder Rate)</h2>
                <div class="price">&pound;25 <span>/ month</span></div>
                <ul>
                    <li>Full Tier 2 access at protected Founder rate</li>
                    <li>Uninterrupted subscription required to retain rate</li>
                    <li>Eligible for invited Founders only</li>
                </ul>
            </div>
            @if($canTestFounderRate)
                <button type="button" data-checkout-tier="founder" data-price-id="{{ config('cashier.founder_price_id') }}">
                    Subscribe Founder (&pound;25/mo)
                </button>
            @else
                <button type="button" disabled>
                    Founder Invite / Active Window Required
                </button>
            @endif
        </div>
    </div>

    <div id="staging-error" class="error" role="alert"></div>

    <div class="notice">
        <strong>Private Pre-Launch Page:</strong> Requires authenticated access; public routes remain closed before launch.
    </div>
</main>

<script src="https://cdn.paddle.com/paddle/v2/paddle.js"></script>
<script>
const paddleClientToken = @json(config('cashier.client_side_token'));
const isSandbox = @json((bool) config('cashier.sandbox'));
const customerEmail = @json($user->email);
const userId = @json($user->id);
const successUrl = @json(route('subscription.success'));
const errorBox = document.getElementById('staging-error');

if (window.Paddle && paddleClientToken) {
    if (isSandbox) {
        Paddle.Environment.set('sandbox');
    }
    Paddle.Initialize({ token: paddleClientToken });
}

document.querySelectorAll('[data-price-id]').forEach(btn => {
    btn.addEventListener('click', () => {
        errorBox.style.display = 'none';
        const priceId = btn.dataset.priceId;
        const tier = btn.dataset.checkoutTier;

        if (!window.Paddle || !paddleClientToken || !priceId) {
            errorBox.textContent = 'Paddle client-side token or Price ID is not configured in environment.';
            errorBox.style.display = 'block';
            return;
        }

        Paddle.Checkout.open({
            items: [{ priceId: priceId, quantity: 1 }],
            customer: { email: customerEmail },
            customData: {
                user_id: userId,
                is_founder_offer: tier === 'founder'
            },
            settings: {
                displayMode: 'overlay',
                theme: 'light',
                successUrl: successUrl
            }
        });
    });
});
</script>
</body>
</html>
