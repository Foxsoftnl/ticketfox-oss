<?php

namespace App\Support;

/** Bestandenmap van een omgeving. Niet storage_path(): binnen een actieve omgeving wijst die al naar díe omgeving. */
class TenantFiles
{
    public static function path(string $tenantId): string
    {
        return base_path('storage/'.config('tenancy.filesystem.suffix_base', 'tenant').$tenantId);
    }
}
