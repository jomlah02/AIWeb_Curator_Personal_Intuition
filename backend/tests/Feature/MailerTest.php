<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoApiTransport;
use Tests\TestCase;

class MailerTest extends TestCase
{
    public function test_mailer_brevo_memakai_api_bukan_smtp(): void
    {
        config(['services.brevo.key' => 'kunci-contoh']);

        $transport = Mail::mailer('brevo')->getSymfonyTransport();

        $this->assertInstanceOf(BrevoApiTransport::class, $transport);
    }
}
