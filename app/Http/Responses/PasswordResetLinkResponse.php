<?php

namespace App\Http\Responses;

use App\Support\SettingsSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

/**
 * "Wachtwoord vergeten": met "Bestaan van gebruikersgegevens verbergen" (Instellingen → Inloginstellingen) krijgt
 * iedereen dezelfde melding, of het adres nu bekend is of niet. Zo kun je niet uitproberen welke accounts bestaan.
 */
class PasswordResetLinkResponse implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    /** Engelse brontekst; vertaald bij het tonen. */
    public const NEUTRAL = 'If we know this address, you will receive an email within a few minutes with a link to choose a new password.';

    public function __construct(protected string $status = '', protected bool $failed = false) {}

    public function toResponse($request): RedirectResponse|JsonResponse
    {
        $hide = (bool) (SettingsSchema::values('inloggen')['hide_user_existence'] ?? true);
        if ($this->failed && ! $hide) {
            throw ValidationException::withMessages(['email' => [trans($this->status)]]);
        }
        $message = $hide ? __(self::NEUTRAL) : trans($this->status);

        return $request->wantsJson() ? new JsonResponse(['message' => $message], 200) : back()->with('status', $message);
    }
}
