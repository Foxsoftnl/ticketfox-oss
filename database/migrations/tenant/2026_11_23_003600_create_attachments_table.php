<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Bijlagen (documenten en URL-koppelingen) bij meldingen, en later bij andere kaarten. */
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable');
            $table->foreignId('ticket_action_id')->nullable()->constrained()->nullOnDelete(); // geplaatst via een actie
            $table->string('name');
            $table->string('path')->nullable();          // null = URL-koppeling
            $table->string('url', 2000)->nullable();
            $table->string('mime', 150)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->text('description')->nullable();
            $table->boolean('visible_to_caller')->default(true);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
