@component('mail::message')
# Hello {{ explode(' ', trim($user->name ?? 'there'))[0] }},

Your requested data export is attached to this email as a JSON file.

Please keep this file safe &mdash; it contains your personal data from NumoniX.

NumoniX<br>
*Harmony in Motion*

---
<small>NumoniX is a product of Novavec Ltd, registered in England and Wales, company number 17131092.
Registered office: c/o JP Accountancy &amp; Taxation Solutions Ltd, Phoenix Business Centre, Rosslyn Crescent, Harrow, HA1 2SP, United Kingdom.
&copy; {{ date('Y') }} Novavec Ltd. All rights reserved.</small>
@endcomponent
