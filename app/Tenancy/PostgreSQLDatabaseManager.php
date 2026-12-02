<?php

namespace App\Tenancy;

use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\TenantDatabaseManagers\PostgreSQLDatabaseManager as BaseManager;

/**
 * Verwijdert tenant-databases ook als er nog verbindingen open staan (PostgreSQL 13+).
 */
class PostgreSQLDatabaseManager extends BaseManager
{
    public function deleteDatabase(TenantWithDatabase $tenant): bool
    {
        return $this->database()->statement(
            'DROP DATABASE IF EXISTS "'.$tenant->database()->getName().'" WITH (FORCE)'
        );
    }
}
