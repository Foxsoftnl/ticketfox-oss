<?php

use App\Support\PersonNumber;
use Illuminate\Database\Migrations\Migration;

/** Personen zonder nummer (bv. aangemaakt buiten de kaart om) alsnog nummeren als automatische nummering aan staat. */
return new class extends Migration
{
    public function up(): void
    {
        PersonNumber::backfill();
    }

    public function down(): void {}
};
