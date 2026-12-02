<?php

namespace App\Actions\Tenants;

use App\Models\ChangeTemplate;
use App\Support\Locales;

/**
 * Standaard wijzigingssjabloon: eerst testen in acceptatie, daarna pas naar productie. Activiteiten na elkaar
 * (de volgende kan pas als de vorige klaar is), met akkoord op de aanvraag en op de acceptatietest.
 * Teksten in de gekozen taal (standaard de hoofdtaal).
 */
class SeedChangeTemplates
{
    public function __invoke(?string $locale = null): void
    {
        $locale ??= Locales::default();
        $t = fn (string $text) => __($text, [], $locale);
        $name = $t('Extended change: acceptance → production');
        // Ook de oorspronkelijke Nederlandse naam: zo komt er in een omgeving nooit een tweede bij
        if (ChangeTemplate::query()->whereIn('name', array_unique(['Uitgebreide wijziging: acceptatie → productie', $name]))->exists()) {
            return;
        }
        $a = fn (string $subject, string $phase, string $description, string $kind = 'normal', bool $after = true, int $offset = 0, int $days = 1) => [
            'subject' => $t($subject), 'kind' => $kind, 'phase' => $phase, 'operator_group_id' => null, 'offset_days' => $offset, 'duration_days' => $days,
            'after_previous' => $after, 'description' => $t($description),
        ];
        ChangeTemplate::create([
            'name' => $name, 'kind' => 'extended', 'evaluation' => true, 'acceptance' => true,
            'description' => $t('First install and test on the acceptance environment; only implement in production once the test has been approved.'),
            'activities' => [
                $a('Change request approval', 'request', 'Assess whether the change may go ahead (impact, risk, planning).', 'authorization', false),
                $a('Install on acceptance', 'acceptance', 'Carry out the change on the acceptance environment.', 'normal', false, 1),
                $a('Test in acceptance', 'acceptance', 'Carry out the test plan; record the result on the Test and acceptance tab.', 'normal', true, 2, 2),
                $a('Acceptance test approval', 'acc_eval', 'Requester or key user confirms that the test was successful (possibly via the self-service portal).', 'authorization', true, 4),
                $a('Implement in production', 'progress', 'Carry out the change in production according to the runbook; fallback scenario ready.', 'normal', true, 5),
                $a('Check in production', 'progress', 'Aftercare: is everything working, no tickets? Then evaluate.', 'normal', true, 6),
            ],
        ]);
    }
}
