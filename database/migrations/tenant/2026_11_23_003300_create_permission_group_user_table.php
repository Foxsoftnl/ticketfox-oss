<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Rechtengroepen rechtstreeks aan een behandelaar koppelen (naast via behandelaarsgroepen). */
    public function up(): void
    {
        Schema::create('permission_group_user', function (Blueprint $table) {
            $table->foreignId('permission_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_group_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_group_user');
    }
};
