<?php

namespace App\Imports;

use RuntimeException;

/** Foutregel in een import: draait de savepoint van die regel terug en geeft de uitkomst mee. */
class RowFailed extends RuntimeException
{
    /** @param  array<string, mixed>  $result */
    public function __construct(public array $result)
    {
        parent::__construct((string) ($result['message'] ?? __('Error')));
    }
}
