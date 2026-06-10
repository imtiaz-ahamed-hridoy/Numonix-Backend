<?php return array (
  'Illuminate\\Foundation\\Support\\Providers\\EventServiceProvider' => 
  array (
    'App\\Events\\UserRegistered' => 
    array (
      0 => 'App\\Listeners\\SendEmailVerificationOtp@handle',
    ),
    'App\\Events\\EmailVerified' => 
    array (
      0 => 'App\\Listeners\\SendVerificationEmailCompleted@handle',
    ),
  ),
);