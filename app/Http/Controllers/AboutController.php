<?php

namespace App\Http\Controllers;

use App\Contracts\Licensing;
use App\Models\User;
use App\Support\SystemInfo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Help → Over TicketFox: licentie, versie en technische gegevens. */
class AboutController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $tenant = tenant()->fresh() ?? tenant();

        return Inertia::render('over', [
            'tenant' => ['name' => $tenant->name, 'code' => $tenant->id, 'url' => $tenant->url()],
            'license' => ($license = app(Licensing::class)->info($tenant)) ? $license + ['operators_in_use' => User::operatorsInUse()] : null,
            'version' => SystemInfo::version(),
            'server' => SystemInfo::server(),
            // Eigen installatie (geen licentie): ook de belasting van de server
            'resources' => $license ? [] : SystemInfo::resources(),
            'year' => now()->year,
        ]);
    }
}
