<?php

namespace App\Http\Middleware;

use App\Models\Asset;
use App\Models\Ticket;
use App\Models\User;
use App\Resources\Registry;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gelijktijdig wijzigen: elke kaart krijgt bij openen een revisie (_rev). Wie opslaat met een verouderde revisie
 * (iemand anders heeft tussendoor opgeslagen) krijgt een conflict in plaats van ongemerkt te overschrijven, ook als
 * het alleen een nieuwe actie is: eerst verversen, dan opnieuw.
 * Met de header X-TF-Force kies je bewust voor overschrijven.
 */
class DetectEditConflict
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $name = $route?->getName();
        $model = match (true) {
            in_array($name, ['tickets.show', 'tickets.update'], true) => $this->find(Ticket::class, $route->parameter('ticket')),
            in_array($name, ['assets.show', 'assets.update'], true) => $this->find(Asset::class, $route->parameter('asset')),
            in_array($name, ['resources.show', 'resources.update'], true) => ($r = Registry::all()[$route->parameter('resource')] ?? null)
                ? $this->find($r::model(), $route->parameter('id')) : null,
            default => null,
        };

        if ($model && $model->usesTimestamps() && $model->updated_at) {
            $rev = $model->updated_at->getTimestamp();
            if ($request->isMethod('GET')) {
                Inertia::share('_rev', $rev);
            } elseif (($sent = $request->header('X-TF-Rev')) && ! $request->header('X-TF-Force') && (int) $sent !== $rev) {
                $by = $model->getAttribute('updated_by') ? User::find($model->getAttribute('updated_by'))?->name : null;
                throw ValidationException::withMessages([
                    '_conflict' => $by
                        ? __('This card was changed by :name at :time in the meantime.', ['name' => $by, 'time' => $model->updated_at->format('H:i')])
                        : __('This card was changed by someone else at :time in the meantime.', ['time' => $model->updated_at->format('H:i')]),
                ]);
            }
        }

        return $next($request);
    }

    private function find(string $class, mixed $param): ?Model
    {
        return $param instanceof Model ? $param : ($param ? $class::find($param) : null);
    }
}
