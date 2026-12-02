<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\TenancyServiceProvider;
use Foxsoft\TicketFoxCloud\CloudServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    TenancyServiceProvider::class,
    // TicketFox Cloud (privé, map cloud/): alleen in de build van ticketfox.cloud aanwezig
    ...(class_exists(CloudServiceProvider::class) ? [CloudServiceProvider::class] : []),
];
