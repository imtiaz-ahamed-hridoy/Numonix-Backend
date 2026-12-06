<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to NumoniX</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 32px auto; background: #ffffff; padding: 32px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.08); }
        .footer { margin-top: 32px; padding-top: 20px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #94a3b8; line-height: 1.7; }
        p { font-size: 15px; color: #334155; line-height: 1.6; margin: 0 0 14px; }
    </style>
</head>
<body>
<div class="container">
    <p>Hello {{ explode(' ', trim($user->name ?? 'there'))[0] }},</p>
    <p>Your email address is verified and your account is ready. You can start exploring Functional Numeric Harmony straight away with your free Foundation access.</p>
    <p>When you're ready to go further, you can upgrade your membership at any time.</p>
    <p>Thank you for joining us.</p>
    <p>NumoniX<br><em>Harmony in Motion</em></p>
    <div class="footer">
        <p>NumoniX is a product of Novavec Ltd, registered in England and Wales, company number 17131092.<br>
        Registered office: c/o JP Accountancy &amp; Taxation Solutions Ltd, Phoenix Business Centre,
        Rosslyn Crescent, Harrow, HA1 2SP, United Kingdom.<br>
        &copy; 2026 Novavec Ltd. All rights reserved.</p>
    </div>
</div>
</body>
</html>
