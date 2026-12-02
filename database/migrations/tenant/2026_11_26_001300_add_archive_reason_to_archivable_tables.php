<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reden voor archiveren: bij elke archiveerbare kaart een verwijzing naar de opzoeklijst
 * "Reden voor archiveren" (lookup_values, list = archive_reasons).
 */
return new class extends Migration
{
    public const TABLES = [
        'action_events', 'appointments', 'assets', 'asset_types', 'categories', 'changes', 'change_templates', 'day_schedules',
        'knowledge_folders', 'knowledge_items', 'locations', 'lookup_values', 'mail_accounts', 'mail_actions', 'operator_groups',
        'organisations', 'permission_groups', 'persons', 'person_groups', 'planning_roles', 'portal_services', 'portal_tiles',
        'problems', 'rooms', 'standard_solutions', 'suppliers', 'supplier_contacts', 'tickets', 'users',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'archive_reason_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->foreignId('archive_reason_id')->nullable()->after('archived_at')->constrained('lookup_values')->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasColumn($table, 'archive_reason_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropConstrainedForeignId('archive_reason_id'));
            }
        }
    }
};
