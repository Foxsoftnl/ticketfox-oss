<?php

namespace Tests\Unit;

use App\Services\ActionService;
use PHPUnit\Framework\TestCase;

class MailDarkModeTest extends TestCase
{
    public function test_mail_gets_dark_mode_styles_and_dark_logo_without_changing_light_version()
    {
        $html = '<!doctype html><html><head><meta name="color-scheme" content="light"><style>p { color: #374151; }</style></head><body bgcolor="#f4f4f5">'
            .'<table bgcolor="#ffffff" style="background:#ffffff;border:1px solid #e5e7eb;"><tr><td><p>Hoi</p>'
            .'<a href="https://x" style="color: #ffffff; background:#f26514">Knop</a></td></tr></table>'
            .'<img src="https://servicedesk.example.com/images/mail/ticketfox.png" width="124" style="display:inline-block;"></body></html>';
        $out = ActionService::finalize($html);

        $this->assertStringContainsString('<meta name="color-scheme" content="light dark">', $out);
        $this->assertStringNotContainsString('content="light">', $out);
        $this->assertStringContainsString('@media (prefers-color-scheme: dark)', $out);
        $this->assertStringContainsString('[data-ogsb] [bgcolor="#ffffff"]', $out);
        $this->assertStringContainsString('class="tf-logo-light"', $out);
        // Donker logo is in de lichte weergave verborgen (display:none als laatste)
        $this->assertMatchesRegularExpression('#class="tf-logo-dark" src="[^"]*ticketfox-dark\.png"[^>]*display:none;max-height:0#', $out);
    }

    public function test_colors_survive_clients_that_invert_on_their_own()
    {
        // Outlook voor Mac/iOS negeert onze donkere stijl: knopkleur als achtergrondafbeelding, lichte randen half-doorzichtig
        $html = '<!doctype html><html><head></head><body>'
            .'<table style="background:#ffffff;border:1px solid #e5e7eb;"><tr><td style="background:#f9fafb;border-top:1px solid #eeeeee;">x</td></tr></table>'
            .'<a href="https://x" style="color:#ffffff;background:#f26514;">Knop</a><td bgcolor="#d32f2f" style="background:#d32f2f;">!</td></body></html>';
        $out = ActionService::finalize($html);

        $this->assertStringContainsString('background:#f26514;background-image:linear-gradient(#f26514,#f26514)', $out);
        $this->assertStringContainsString('background-image:linear-gradient(#d32f2f,#d32f2f)', $out);
        // Lichte achtergronden niet (die maakt onze donkere stijl of het mailprogramma donker)
        $this->assertStringNotContainsString('linear-gradient(#ffffff', $out);
        $this->assertStringNotContainsString('linear-gradient(#f9fafb', $out);
        $this->assertStringContainsString('border:1px solid rgba(17,24,39,0.12)', $out);
        $this->assertStringContainsString('border-top:1px solid rgba(17,24,39,0.12)', $out);
    }

    public function test_greeting_without_name_is_tidy()
    {
        $out = ActionService::finalize('<!doctype html><html><head></head><body><h2>Beste ,</h2><p>Hallo  ,</p></body></html>');
        $this->assertStringContainsString('<h2>Beste,</h2>', $out);
        $this->assertStringContainsString('<p>Hallo,</p>', $out);
    }
}
