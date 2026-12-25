<?php

namespace Tests\Feature\Utilities;

use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\User;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class SendTestEmailTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    #[Test]
    public function it_sends_the_test_email_as_plain_text()
    {
        config(['mail.default' => 'array']);

        $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->post(cp_route('utilities.email'), ['email' => 'test@example.com'])
            ->assertSessionHas('success');

        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();

        $this->assertSame('This is a test email.', trim($message->getTextBody()));
        $this->assertNull($message->getHtmlBody());
    }
}
