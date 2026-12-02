<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Nieuwsberichten zijn kennisitems die als nieuws getoond worden, eventueel binnen een periode. */
    public function up(): void
    {
        Schema::table('knowledge_items', function (Blueprint $table) {
            $table->boolean('is_news')->default(false)->index();
            $table->date('news_from')->nullable();
            $table->date('news_until')->nullable();
        });

        // Oude losse mededeling (alleen als die echt aangepast was) → nieuwsbericht
        $old = json_decode((string) DB::table('settings')->where('key', 'dashboard.news')->value('value'), true);
        if (is_array($old) && ! empty($old['updated_at']) && filled($old['title'] ?? null)) {
            $folder = DB::table('knowledge_folders')->orderBy('position')->value('id');
            DB::table('knowledge_items')->insert([
                'number' => 'KI '.str_pad((string) ((int) DB::table('knowledge_items')->count() + 1), 4, '0', STR_PAD_LEFT),
                'title' => $old['title'], 'folder_id' => $folder,
                'content' => '<p>'.nl2br(e((string) ($old['body'] ?? ''))).'</p>',
                'is_news' => true, 'status' => 'in_use', 'ssp' => 'hidden', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('settings')->where('key', 'dashboard.news')->delete();
    }

    public function down(): void
    {
        Schema::table('knowledge_items', function (Blueprint $table) {
            $table->dropColumn(['is_news', 'news_from', 'news_until']);
        });
    }
};
