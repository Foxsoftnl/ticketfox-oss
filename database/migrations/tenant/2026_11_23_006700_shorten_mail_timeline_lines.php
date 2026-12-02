<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bestaande mailregels in de tijdlijn ("E-mail verstuurd aan x: onderwerp (Gebeurtenis: …)") omzetten naar de korte vorm
 * "'Gereedmelding → Aanmelder' verzonden naar aanmelder"; de mail zelf staat onder E-mailberichten.
 */
return new class extends Migration
{
    public function up(): void
    {
        $lines = DB::table('ticket_actions')->where('type', 'system')
            ->where(fn ($q) => $q->where('body', 'like', 'E-mail verstuurd aan %')
                ->orWhere('body', 'like', 'E-mail tegengehouden aan %')
                ->orWhere('body', 'like', 'E-mail niet verstuurd aan %'))
            ->get(['id', 'ticket_id', 'body', 'created_at']);

        foreach ($lines as $line) {
            // De bijbehorende mail: zelfde melding, (bijna) zelfde moment
            $mail = DB::table('ticket_emails')->where('ticket_id', $line->ticket_id)
                ->whereBetween('created_at', [date('Y-m-d H:i:s', strtotime($line->created_at) - 5), date('Y-m-d H:i:s', strtotime($line->created_at) + 5)])
                ->orderBy('id')->first(['to', 'subject', 'status', 'mail_action_id']);
            if (! $mail) {
                continue;
            }
            $action = $mail->mail_action_id ? DB::table('mail_actions')->where('id', $mail->mail_action_id)->value('name') : null;
            $ticket = DB::table('tickets')->where('id', $line->ticket_id)->first(['caller_id', 'caller_email']);
            $callerEmail = mb_strtolower((string) (($ticket?->caller_id ? DB::table('persons')->where('id', $ticket->caller_id)->value('email') : null) ?? $ticket?->caller_email));
            $to = $mail->to ?: 'onbekend';
            $who = $callerEmail !== '' && mb_strtolower($to) === $callerEmail ? 'aanmelder' : $to;
            $what = $action ? "'{$action}'" : "E-mail '".Str::limit((string) $mail->subject, 60)."'";
            $verb = match ($mail->status) {
                'sent' => 'verzonden naar', 'blocked' => 'tegengehouden voor', default => 'niet verzonden naar'
            };
            DB::table('ticket_actions')->where('id', $line->id)->update(['body' => "{$what} {$verb} {$who}"]);
        }
    }

    public function down(): void {}
};
