<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransportFactory;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Event;
use Laravel\Paddle\Events\WebhookReceived;
use App\Listeners\PaddleWebhookListener;
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Repository bindings are now centralized in RepositoryServiceProvider
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        Event::listen(WebhookReceived::class, PaddleWebhookListener::class);

        // Fix SSL certificate mismatch on shared hosting SMTP servers
        // The mail host certificate CN may not match the hostname (common on cPanel shared hosting)
        Mail::extend('smtp', function (array $config) {
            $scheme = $config['scheme'] ?? null;

            if (! $scheme) {
                $scheme = ($config['port'] == 465) ? 'smtps' : 'smtp';
            }

            $factory = new EsmtpTransportFactory;
            $transport = $factory->create(new Dsn(
                $scheme,
                $config['host'],
                $config['username'] ?? null,
                $config['password'] ?? null,
                $config['port'] ?? null,
                $config
            ));

            $stream = $transport->getStream();
            if ($stream instanceof SocketStream) {
                $stream->setStreamOptions([
                    'ssl' => [
                        'allow_self_signed' => true,
                        'verify_peer'       => false,
                        'verify_peer_name'  => false,
                    ],
                ]);
            }

            return $transport;
        });
    }
}
