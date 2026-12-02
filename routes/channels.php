<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Broadcast;

/*
| Kanalen voor live updates. Wordt geladen binnen de tenant-routes (routes/tenant.php), dus tenant() is bekend.
| tf.{tenant}: één kanaal per omgeving; alleen ingelogde behandelaars van díe omgeving mogen meeluisteren.
*/

Broadcast::channel('tf.{tenant}', fn ($user, string $tenant) => tenant('id') === $tenant && (bool) $user->can_login);

// Wie heeft deze kaart open (presence: "… heeft deze kaart open staan"): één kanaal per kaart
// Instellingen → Algemeen → Gelijktijdig bewerken uit: niemand doet mee
Broadcast::channel('tf.{tenant}.kaart.{kind}.{id}', fn ($user, string $tenant) => tenant('id') === $tenant && (bool) $user->can_login
    && (bool) ((Setting::get('general', []) ?? [])['concurrent_warning'] ?? true)
    ? ['id' => $user->id, 'name' => $user->name]
    : false);

Broadcast::channel('App.Models.User.{id}', fn ($user, $id) => (string) $user->id === (string) $id);
