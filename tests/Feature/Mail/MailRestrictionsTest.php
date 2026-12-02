<?php

namespace Tests\Feature\Mail;

use App\Listeners\ApplyMailRestrictions;
use App\Models\Setting;
use App\Support\SettingsSchema;
use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Email;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class MailRestrictionsTest extends TestCase
{
    use InteractsWithTenant;

    private function restrict(array $values): void
    {
        Setting::put('mail.settings', array_merge(SettingsSchema::values('e-mail'), $values));
    }

    private function send(Email $mail): bool
    {
        return app(ApplyMailRestrictions::class)->handle(new MessageSending($mail));
    }

    private function mail(): Email
    {
        return (new Email)->from('noreply@ticketfox.cloud')->subject('Test')->text('x')
            ->to('klant@extern.nl', 'collega@foxsoft.nl')->cc('cc@extern.nl', 'cc@foxsoft.nl')->bcc('bcc@extern.nl');
    }

    public function test_only_allowed_domains_also_filters_cc_and_bcc()
    {
        $this->restrict(['allowed' => 'domains', 'domains' => 'foxsoft.nl', 'redirect_to' => '']);
        $mail = $this->mail();
        $this->assertTrue($this->send($mail));
        $this->assertSame(['collega@foxsoft.nl'], array_map(fn ($a) => $a->getAddress(), $mail->getTo()));
        $this->assertSame(['cc@foxsoft.nl'], array_map(fn ($a) => $a->getAddress(), $mail->getCc()));
        $this->assertSame([], $mail->getBcc(), 'BCC naar een extern domein gaat niet mee');
    }

    public function test_external_cc_alone_is_redirected_or_blocked()
    {
        // Aan is toegestaan, maar CC niet: met omleidadres → alles naar het omleidadres
        $this->restrict(['allowed' => 'domains', 'domains' => 'foxsoft.nl', 'redirect_to' => 'test@foxsoft.nl']);
        $mail = (new Email)->from('noreply@ticketfox.cloud')->subject('T')->text('x')->to('collega@foxsoft.nl')->cc('klant@extern.nl');
        $this->assertTrue($this->send($mail));
        $this->assertSame(['test@foxsoft.nl'], array_map(fn ($a) => $a->getAddress(), $mail->getTo()));
        $this->assertSame([], $mail->getCc());

        // Niemand en geen omleidadres: niet versturen
        $this->restrict(['allowed' => 'none', 'redirect_to' => '']);
        $this->assertFalse($this->send($this->mail()));
    }

    public function test_test_mail_reports_blocked_and_redirected_honestly()
    {
        $this->actingAs($this->fullRightsUser());
        $this->restrict(['allowed' => 'none', 'redirect_to' => '']);
        $this->postJson('/instellingen/e-mail/testmail', ['to' => 'klant@extern.nl'])->assertStatus(422)->assertJsonPath('ok', false);

        $this->restrict(['allowed' => 'none', 'redirect_to' => 'test@foxsoft.nl']);
        $this->postJson('/instellingen/e-mail/testmail', ['to' => 'klant@extern.nl'])->assertOk()
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'omgeleid naar test@foxsoft.nl'));
    }
}
