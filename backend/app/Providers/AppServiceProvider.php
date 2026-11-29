<?php

namespace App\Providers;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Mail::extend('brevo', function () {
            $dsn = new Dsn('brevo+api', 'default', config('services.brevo.key'));

            return (new BrevoTransportFactory)->create($dsn);
        });
    }
}
