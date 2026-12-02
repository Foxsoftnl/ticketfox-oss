<?php

namespace App\Support;

use App\Http\Controllers\PortalController;
use App\Models\Setting;
use App\Services\Auth\SsoService;
use Illuminate\Support\Facades\Storage;

/** Wat het inlogscherm toont: eigen logo en foto (Huisstijl → Inlogscherm), welkomsttekst en de inlogmogelijkheden. */
class LoginBranding
{
    public const FILES = ['logo' => 'branding.login_logo', 'foto' => 'branding.login_photo',
        // Apart voor het inlogscherm van de selfserviceportal (anders die van de behandelaars)
        'portaal-logo' => 'branding.portal_logo', 'portaal-foto' => 'branding.portal_photo',
        // Variant voor de donkere modus (bv. logo met witte tekst); leeg = het gewone logo
        'logo-donker' => 'branding.login_logo_dark', 'portaal-logo-donker' => 'branding.portal_logo_dark',
        'foto-donker' => 'branding.login_photo_dark', 'portaal-foto-donker' => 'branding.portal_photo_dark'];

    public static function url(string $kind): ?string
    {
        $path = Setting::get(self::FILES[$kind]);
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return "/huisstijl/{$kind}?v=".substr(md5($path), 0, 8);
    }

    public static function shared(): array
    {
        $sso = app(SsoService::class);
        $portal = PortalController::settings();

        return [
            'name' => CompanyName::get(),
            'welcome' => (string) Setting::get('branding.login_welcome', ''),
            'logo_url' => self::url('logo'),
            'photo_url' => self::url('foto') ?? '/images/login-default.svg',
            'portal_logo_url' => self::url('portaal-logo'),
            'logo_dark_url' => self::url('logo-donker'),
            'portal_logo_dark_url' => self::url('portaal-logo-donker'),
            'photo_dark_url' => self::url('foto-donker'),
            'portal_photo_dark_url' => self::url('portaal-foto-donker'),
            'portal_photo_url' => self::url('portaal-foto'),
            // Link + omschrijving op het inlogscherm, link naar het privacybeleid en tekst boven de SSO-knop
            'link' => ['url' => (string) Setting::get('branding.login_link_url', ''), 'text' => (string) Setting::get('branding.login_link_text', '')],
            'privacy_url' => (string) Setting::get('branding.privacy_url', ''),
            'sso_text' => (string) Setting::get('branding.sso_text', ''),
            'portal' => (bool) ($portal['enabled'] ?? false),
            'portal_login' => $portal['login_methods'] ?? 'both',
            'sso' => ['label' => $sso->label(), 'behandelaar' => $sso->mode('behandelaar'), 'portaal' => $sso->mode('portaal'),
                'break_glass' => (bool) ($sso->settings()['sso_break_glass'] ?? true)],
        ];
    }
}
