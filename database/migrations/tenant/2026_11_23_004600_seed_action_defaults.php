<?php

use App\Actions\Tenants\SeedActionDefaults;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(SeedActionDefaults::class)();
    }

    public function down(): void {}
};
