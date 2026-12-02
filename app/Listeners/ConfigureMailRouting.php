<?php

namespace App\Listeners;

use App\Support\MailRouting;

/** Bij starten/beëindigen van een omgeving: juiste mailserver kiezen (zie MailRouting). */
class ConfigureMailRouting
{
    public function handle(): void
    {
        MailRouting::apply();
    }
}
