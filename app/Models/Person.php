<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Support\Names;
use App\Support\PersonNumber;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * Persoon (aanmelder): medewerker, klant of contactpersoon.
 */
/** Ook de gebruiker van de selfserviceportal (guard "portal", inloggen met een link per e-mail). */
class Person extends Model implements AuthenticatableContract
{
    use Archivable, Authenticatable;

    /** Portaalwachtwoord (optioneel; anders inloggen met een eenmalige link of SSO) */
    public function getAuthPassword(): string
    {
        return (string) $this->ssp_password;
    }

    public function getAuthPasswordName(): string
    {
        return 'ssp_password';
    }

    protected $table = 'persons';

    protected $guarded = ['id', 'archived_at', 'ssp_password', 'ssp_password_set_at'];

    protected $hidden = ['remember_token', 'ssp_password'];

    protected $casts = [
        'ssp_access' => 'boolean',
        'ssp_last_login_at' => 'datetime',
        'ssp_password_set_at' => 'datetime',
        'ssp_password_must_change' => 'boolean',
        'is_requester' => 'boolean',
        'is_manager' => 'boolean',
        'birth_date' => 'date',
        'employment_start' => 'date',
        'employment_end' => 'date',
        'hours_per_week' => 'decimal:2',
    ];

    public const TYPES = [
        'employee' => 'Employee',
        'customer' => 'Customer',
        'contact' => 'Contact person',
    ];

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    protected static function booted(): void
    {
        // Naam van de gekoppelde behandelaar volgt de persoon
        static::saving(function (Person $person) {
            $person->number = $person->number !== null ? trim($person->number) : null;
        });

        // Automatische nummering aan: elke nieuwe persoon krijgt een nummer, ook bij import of aanmaken buiten de kaart om
        static::creating(function (Person $person) {
            if (blank($person->number) && PersonNumber::enabled()) {
                $person->number = PersonNumber::next();
            }
        });

        static::saved(function (Person $person) {
            if ($person->wasChanged(['first_name', 'name_prefix', 'last_name']) && $person->operator) {
                $person->operator->forceFill([
                    'name' => Names::format($person->first_name, $person->name_prefix, $person->last_name),
                ])->save();
            }
            // Inloggen als behandelaar gaat met de gegevens van de persoonskaart: e-mailadres van het account volgt de persoon
            $email = Str::lower(trim((string) $person->email));
            if ($person->wasChanged('email') && $email !== '' && ($op = $person->operator) && $op->email !== $email
                && ! User::query()->where('email', $email)->whereKeyNot($op->id)->exists()) {
                $op->forceFill(['email' => $email])->save();
            }
        });
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function operator(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function personGroups(): BelongsToMany
    {
        return $this->belongsToMany(PersonGroup::class);
    }

    /** Ids van de (niet-gearchiveerde) persoonsgroepen van deze persoon, één keer per verzoek opgehaald. */
    public function personGroupIds(): array
    {
        return $this->personGroupIdsCache ??= $this->personGroups()->whereNull('person_groups.archived_at')->pluck('person_groups.id')->map(fn ($id) => (int) $id)->all();
    }

    protected ?array $personGroupIdsCache = null;

    /** "Jansen, Eva" (achternaam eerst). */
    /** Attentie (algemene opzoeklijst), bv. VIP. */
    public function attention(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'attention_id');
    }

    public function getDisplayNameAttribute(): string
    {
        return Names::format($this->first_name, $this->name_prefix, $this->last_name);
    }
}
