@extends('emails.layouts.master')

@section('content')
    <p>Hello {{ explode(' ', trim($user->name ?? 'there'))[0] }},</p>

    <p>Welcome to NumoniX. Your email address has been verified and your account is now ready.</p>

    <p>You can continue exploring Functional Numeric Harmony through our free Foundation content, including lessons, quizzes and more, at your own pace.</p>

    <p>When you're ready to deepen your understanding and explore more of what NumoniX has to offer, you can upgrade your membership at any time.</p>

    <p>Thank you for being part of NumoniX.</p>

    <p class="signoff"><strong>NumoniX</strong><br><em>Harmony in Motion</em></p>
@endsection
