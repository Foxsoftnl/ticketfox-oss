<?php

namespace App\Actions\Tenants;

use App\Models\ActionEvent;
use App\Models\MailAction;
use App\Support\Locales;
use Illuminate\Support\Facades\Schema;

/**
 * Standaard e-mailacties en gebeurtenissen. Gebeurtenissen staan standaard uit.
 * Teksten zijn Engelse brontekst in de gekozen taal (standaard de hoofdtaal); velden als [Meldingnummer] blijven gelijk.
 */
class SeedActionDefaults
{
    public function __invoke(?string $locale = null): void
    {
        if (MailAction::query()->exists()) {
            return;
        }
        $locale ??= Locales::default();
        $t = fn (string $text) => __($text, [], $locale);
        // Draait ook als oude migratie (vóór de kolommen van de koppeling bestonden): dan alleen koppelen
        $pivot = fn (array $extra) => Schema::hasColumn('action_event_mail_action', 'operator_mode') ? $extra : [];
        $box = fn (string $inner) => '<p><strong>'.$t('Ticket number: [Meldingnummer]').'</strong><br><strong>'.$t('Regarding: [Korte_omschrijving]').'</strong></p>'.$inner;
        $regards = '<p>'.$t('Kind regards,').'<br>[Omgeving]</p>';

        $confirm = MailAction::create([
            'name' => $t('Ticket confirmation → Requester'), 'to' => '[E-mail_aanmelder]',
            'subject' => $t('New ticket: [Meldingnummer] [Korte_omschrijving]'),
            'body' => '<h2>'.$t('Dear [Naam_aanmelder],').'</h2>'.$box('<p>'.$t('Thank you for your ticket. We have registered it and will get to work on it.').'</p><p><strong>'.$t('Your message:').'</strong></p>[Verzoek]').$regards,
        ]);
        $done = MailAction::create([
            'name' => $t('Resolution notice → Requester'), 'to' => '[E-mail_aanmelder]', 'manual' => true,
            'subject' => $t('Ticket resolved: [Meldingnummer] [Korte_omschrijving]'),
            'body' => '<h2>'.$t('Dear [Naam_aanmelder],').'</h2>'.$box('<p>'.$t('Your ticket has been resolved.').'</p>[Laatste_actie]<p>'.$t('Not solved after all? Then reply to this email within 14 days.').'</p>').$regards,
        ]);
        $assigned = MailAction::create([
            'name' => $t('Assigned to operator → Operator'), 'to' => '[E-mail_behandelaar]',
            'subject' => $t('Assigned to you: [Meldingnummer] [Korte_omschrijving]'),
            'body' => '<p>'.$t('Hello [Behandelaar],').'</p><p>'.$t('Ticket <strong>[Meldingnummer] [Korte_omschrijving]</strong> from [Naam_aanmelder] ([Organisatie_aanmelder]) has been assigned to you. Target date: [Streefdatum].').'</p><p><a href="[Link_melding]">'.$t('Open ticket').'</a></p>',
        ]);
        MailAction::create([
            'name' => $t('Mail → Requester'), 'to' => '[E-mail_aanmelder]', 'manual' => true,
            'subject' => $t('Your ticket [Meldingnummer]: [Korte_omschrijving]'),
            'body' => '<p>'.$t('Dear [Naam_aanmelder],').'</p><p></p><p>'.$t('Kind regards,').'<br>[Behandelaar]<br>[Omgeving]</p>',
        ]);

        MailAction::create(self::operatorTemplate($locale));

        ActionEvent::create(['name' => $t('Ticket registration'), 'trigger' => 'created', 'active' => false, 'conditions' => [['field' => 'completed', 'op' => 'is', 'value' => '0']]])
            ->actions()->attach($confirm, $pivot(['operator_mode' => 'ask', 'auto_mode' => 'send']));
        ActionEvent::create(['name' => $t('Ticket has been resolved'), 'trigger' => 'updated', 'active' => false, 'review' => true, 'conditions' => [['field' => 'completed', 'op' => 'changed_to', 'value' => '1']]])
            // Direct afgemeld (zonder eerst gereed): geen gereedmelding
            ->actions()->attach($done, $pivot(['operator_mode' => 'review', 'auto_mode' => 'send', 'match' => 'all', 'conditions' => json_encode([['field' => 'closed', 'op' => 'is', 'value' => '0']])]));
        ActionEvent::create(['name' => $t('Assigned to operator'), 'trigger' => 'updated', 'active' => false, 'conditions' => [['field' => 'operator', 'op' => 'changed'], ['field' => 'operator', 'op' => 'set']]])
            ->actions()->attach($assigned, $pivot($assigned->defaultLinkModes()));
    }

    /** Mail → Behandelaar: handmatig vanuit de puntjes naast Behandelaar, met de gegevens van de melding. */
    public static function operatorTemplate(?string $locale = null): array
    {
        $locale ??= Locales::default();
        $t = fn (string $text) => __($text, [], $locale);

        return [
            'name' => $t('Mail → Operator'), 'to' => '[E-mail_behandelaar]', 'manual' => true,
            'subject' => $t('Ticket [Meldingnummer]: [Korte_omschrijving]'),
            'body' => '<p>'.$t('Hello,').'</p><p></p>'
                .'<p><strong>[Meldingnummer] [Korte_omschrijving]</strong><br>'.$t('Requester: [Naam_aanmelder] ([Organisatie_aanmelder])').'<br>'
                .$t('Status: [Status] · Priority: [Prioriteit] · Target date: [Streefdatum]').'</p>'
                .'<p><a href="[Link_melding]">'.$t('Open ticket').'</a></p>',
        ];
    }
}
