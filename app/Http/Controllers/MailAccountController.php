<?php

namespace App\Http\Controllers;

use App\Models\MailAccount;
use App\Models\MailAction;
use App\Services\MailImportService;
use App\Support\Locales;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/** Knoppen op de mailbox-kaart: verbinding testen, mappen ophalen en direct ophalen. */
class MailAccountController extends Controller
{
    public function test(Request $request, MailAccount $account, MailImportService $svc): RedirectResponse
    {
        abort_unless($request->user()->permits('admin.mail_import', 'read'), 403);
        $error = $svc->test($account);

        return back()->with('notice', $error
            ? ['title' => __('Connection failed'), 'message' => $error."\n\n".__('Check the server, the account and the password (or the connection with Microsoft 365) and try again.')]
            : ['title' => __('Connection successful'), 'message' => __('Signing in and opening the folder works.')]);
    }

    /** Mappen van de mailbox, om in TicketFox een map te kiezen (met de opgeslagen inloggegevens). */
    public function folders(Request $request, MailAccount $account, MailImportService $svc): JsonResponse
    {
        abort_unless($request->user()->permits('admin.mail_import', 'read'), 403);
        try {
            return response()->json(['folders' => $svc->folders($account)]);
        } catch (\Throwable $e) {
            return response()->json(['folders' => [], 'error' => $e->getMessage()], 422);
        }
    }

    public function fetch(Request $request, MailAccount $account, MailImportService $svc): RedirectResponse
    {
        abort_unless($request->user()->permits('admin.mail_import', 'write'), 403);
        $result = $svc->run($account);

        return back()->with('notice', $result['error']
            ? ['title' => __('Fetching failed'), 'message' => $result['error']."\n\n".__('Test the connection and check the log of this mailbox.')]
            : ['title' => __('Mail fetched'), 'message' => $result['processed'] ? __(':count email(s) processed. The log shows what happened to each email.', ['count' => $result['processed']]) : __('There was no new mail.')]);
    }

    /** Spampreventie: mailactie "Spampreventie → Afzender" aanmaken (of de gekoppelde openen) en koppelen aan de mailbox. */
    public function spamAction(Request $request, MailAccount $account): RedirectResponse
    {
        abort_unless($request->user()->permits('admin.mail_spam', 'write') && $request->user()->permits('admin.actions', 'write'), 403);
        $settings = $account->spamSettings();
        $action = $settings['notify_action_id'] ? MailAction::query()->whereNull('archived_at')->find($settings['notify_action_id']) : null;
        if (! $action) {
            // Standaardinhoud in de hoofdtaal van de organisatie (daarna gewoon gegevens die de organisatie zelf aanpast)
            $action = App::withLocale(Locales::default(), fn () => MailAction::create([
                'name' => __('Spam prevention → Sender'), 'lines' => [1, 2], 'active' => true, 'manual' => false, 'to' => '[Afzender]', 'cc' => '',
                'subject' => __('Your email was not delivered: :subject', ['subject' => '[Onderwerp_mail]']), 'format' => 'editor',
                'description' => __('Message to the sender when the spam prevention of a mailbox stops an email. Fields: :fields.', ['fields' => '[Reden], [Afzender], [Onderwerp_mail]']),
                'body' => '<p>'.__('Dear sender,').'</p><p>'.__('Your email with the subject ":subject" has been marked as unsafe by our system and has not been processed for security reasons.', ['subject' => '[Onderwerp_mail]']).'</p>'
                    .'<p>'.__('<strong>Reason:</strong> :reason.', ['reason' => '[Reden]']).'</p><p>'.__('Was this a mistake? Then send your message again without the content mentioned, or contact us by phone.').'</p><p>'.__('Kind regards,').'<br>[Omgeving]</p>',
            ]));
            $account->forceFill(['spam_rules' => array_replace($settings, ['notify_action_id' => $action->id])])->save();
        }
        session()->push('open_tabs', "/actiebeheer/acties/{$action->id}");

        return back()->with('success', __('The mail action ":name" has been linked to this mailbox.', ['name' => $action->name]));
    }
}
