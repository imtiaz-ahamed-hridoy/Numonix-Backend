<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="color-scheme" content="light dark" />
    <meta name="supported-color-schemes" content="light dark" />
    <style>
        * { box-sizing: border-box; }
        body, html {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f4f6f9;
            color: #122f51;
            line-height: 1.65;
            -webkit-text-size-adjust: 100%;
        }
        .wrapper {
            width: 100%;
            padding: 36px 16px;
            background-color: #f4f6f9;
        }
        .content {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border: 1px solid #d9e1ea;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(18, 47, 81, 0.06);
        }
        .brand-header {
            background-color: #ffffff;
            border-bottom: 1px solid #d9e1ea;
            text-align: center;
            padding: 24px 32px 20px;
        }
        .brand-header img {
            display: block;
            margin: 0 auto;
            width: 200px;
            max-width: 72%;
            height: auto;
            border: 0;
        }
        .logo-dark {
            display: none !important;
            mso-hide: all;
        }
        .body-wrap {
            padding: 32px 36px 26px;
        }
        p {
            margin: 0 0 16px;
            font-size: 15px;
            color: #24364d;
        }
        ul {
            padding-left: 20px;
            margin: 0 0 18px;
        }
        ul li {
            font-size: 15px;
            color: #24364d;
            margin-bottom: 7px;
        }
        strong {
            color: #122f51;
        }
        a {
            color: #0c4175;
            text-decoration: underline;
        }
        .cta-wrap {
            margin: 22px 0;
            text-align: left;
        }
        .button {
            display: inline-block;
            background-color: #0c4175;
            color: #ffffff !important;
            text-decoration: none !important;
            padding: 13px 24px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 15px;
            line-height: 1.3;
        }
        .button-secondary {
            display: inline-block;
            background-color: #eef4fa;
            color: #0c4175 !important;
            border: 1px solid #bfd1e5;
            text-decoration: none !important;
            padding: 11px 22px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            line-height: 1.3;
        }
        .code-block {
            font-size: 34px;
            font-weight: 700;
            letter-spacing: 8px;
            color: #0c4175;
            text-align: center;
            margin: 24px 0;
            padding: 16px;
            background-color: #f0f5fa;
            border: 1px solid #d9e1ea;
            border-radius: 8px;
        }
        .divider {
            border: none;
            border-top: 1px solid #e2e8f0;
            margin: 22px 0;
        }
        .signoff {
            margin-top: 24px;
        }
        .footer {
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            padding: 20px 32px;
            color: #526174;
            font-size: 12px;
            line-height: 1.65;
        }
        .footer p {
            margin: 0 0 8px;
            font-size: 12px;
            color: #526174;
        }
        .footer p:last-child {
            margin-bottom: 0;
        }
        .footer a {
            color: #0c4175;
            text-decoration: underline;
        }
        @media (prefers-color-scheme: dark) {
            body, html, .wrapper { background-color: #0b1320 !important; color: #e2e8f0 !important; }
            .content { background-color: #122033 !important; border-color: #243854 !important; }
            .brand-header { background-color: #0f1b2d !important; border-bottom-color: #243854 !important; }
            .logo-light { display: none !important; }
            .logo-dark { display: block !important; max-height: none !important; }
            p, ul li { color: #dce5f0 !important; }
            strong { color: #ffffff !important; }
            a { color: #7cc0ff !important; }
            .code-block { background-color: #192b44 !important; border-color: #2c4566 !important; color: #93c5fd !important; }
            .button { background-color: #1d5fa3 !important; color: #ffffff !important; }
            .button-secondary { background-color: #192b44 !important; border-color: #324f75 !important; color: #93c5fd !important; }
            .divider { border-top-color: #243854 !important; }
            .footer { background-color: #0f1b2d !important; border-top-color: #243854 !important; color: #94a3b8 !important; }
            .footer p { color: #94a3b8 !important; }
            .footer a { color: #7cc0ff !important; }
        }
        [data-ogsc] .logo-light { display: none !important; }
        [data-ogsc] .logo-dark { display: block !important; }
        [data-ogsc] .brand-header { background-color: #0f1b2d !important; }
        @media only screen and (max-width: 620px) {
            .wrapper { padding: 20px 10px !important; }
            .body-wrap { padding: 24px 20px 20px !important; }
            .brand-header { padding: 20px 20px 16px !important; }
            .footer { padding: 16px 20px !important; }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="content">
            <div class="brand-header">
                <img src="{{ asset('images/email/numonix-logo-light.png') }}" alt="NumoniX" width="200" class="logo-light" />
                <img src="{{ asset('images/email/numonix-logo-dark.png') }}" alt="NumoniX" width="200" class="logo-dark" />
            </div>

            <div class="body-wrap">
                @yield('content')
            </div>

            <div class="footer">
                <p>For any enquiries, please contact <a href="mailto:support@numonix.app">support@numonix.app</a>.</p>
                <p>NumoniX is a product of Novavec Ltd, registered in England and Wales, company number 17131092.<br>Registered office: c/o JP Accountancy &amp; Taxation Solutions Ltd, Phoenix Business Centre, Rosslyn Crescent, Harrow, HA1 2SP, United Kingdom.</p>
                <p>&copy; {{ date('Y') }} Novavec Ltd. All rights reserved.</p>
            </div>
        </div>
    </div>
</body>
</html>
