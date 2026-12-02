<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Support\Html;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Persoonlijke voorkeuren van de ingelogde operator.
 */
class PreferencesController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rail' => ['sometimes', 'array', 'max:20'],
            'rail.*' => ['string', 'distinct', Rule::in(User::railItems())],
            'rail_expanded' => ['sometimes', 'boolean'],
            // Systeemregels in tijdlijnen (verzonden mails, statuswijzigingen, originele e-mail) tonen of verbergen
            'system_actions' => ['sometimes', 'boolean'],
            'compact' => ['sometimes', 'boolean'],
            // Boomweergave op de assetkaart: lijst, organogram, universum of impact
            'asset_view' => ['sometimes', Rule::in(['lijst', 'organogram', 'universum', 'impact'])],
            // Standaardteksten (stempelknop in de editor): 9 persoonlijke teksten
            'standard_texts' => ['sometimes', 'array', 'max:9'],
            'standard_texts.*' => ['nullable', 'string', 'max:20000'],
            'shortcuts' => ['sometimes', 'array', 'max:20'],
            'shortcuts.*.title' => ['required', 'string', 'max:40'],
            // Alleen http(s) of interne paden — geen javascript:-URL's
            'shortcuts.*.url' => ['required', 'string', 'max:500', 'regex:/^(https?:\/\/|\/(?!\/))/i'],
            'shortcuts.*.internal' => ['boolean'],
            // Kolommen per overzicht: volgorde, zichtbaarheid en breedte
            'view' => ['sometimes', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/'],
            'columns' => ['sometimes', 'nullable', 'array', 'max:40'],
            'columns.*.key' => ['required', 'string', 'max:40'],
            'columns.*.visible' => ['boolean'],
            'columns.*.width' => ['nullable', 'integer', 'between:40,800'],
            'preview' => ['sometimes', 'nullable', 'array', 'max:10'],
            'preview.*' => ['string', 'max:40'],
            'scope' => ['sometimes', 'in:personal,default'],
            // Startpagina: twee kolommen met widgets
            'dashboard' => ['sometimes', 'nullable', 'array'],
            'dashboard.columns' => ['required_with:dashboard', 'array', 'size:2'],
            'dashboard.columns.*' => ['array', 'max:15'],
            'dashboard.columns.*.*.id' => ['required', 'string', 'max:40'],
            'dashboard.columns.*.*.type' => ['required', Rule::in(['groups', 'tasks', 'tiles', 'news', 'major', 'changes', 'problems', 'links', 'web', 'item'])],
            'dashboard.columns.*.*.collapsed' => ['boolean'],
            'dashboard.columns.*.*.title' => ['nullable', 'string', 'max:60'],
            'dashboard.columns.*.*.config' => ['nullable', 'array'],
            'dashboard.columns.*.*.config.url' => ['nullable', 'string', 'max:500', 'regex:/^https:\/\//i'],
            'dashboard.columns.*.*.config.height' => ['nullable', 'integer', 'between:100,1200'],
            'dashboard.columns.*.*.config.item_id' => ['nullable', 'integer'],
            'dashboard.columns.*.*.config.item_label' => ['nullable', 'string', 'max:200'],
            'dashboard.columns.*.*.config.tiles' => ['nullable', 'array'],
            'dashboard.columns.*.*.config.tiles.*' => ['string', 'max:40'],
            'dashboard.columns.*.*.config.groups' => ['nullable', 'array'],
            'dashboard.columns.*.*.config.groups.*' => ['integer'],
            'dashboard.columns.*.*.config.links' => ['nullable', 'array', 'max:20'],
            'dashboard.columns.*.*.config.links.*.title' => ['required', 'string', 'max:60'],
            'dashboard.columns.*.*.config.links.*.url' => ['required', 'string', 'max:500', 'regex:/^(https?:\/\/|\/(?!\/))/i'],
        ]);

        $user = $request->user();
        if (array_key_exists('columns', $data) || array_key_exists('preview', $data)) {
            $view = $data['view'] ?? abort(422);

            // Standaardinstellingen voor iedereen (alleen applicatiebeheer/instellingen-recht)
            if (($data['scope'] ?? 'personal') === 'default') {
                abort_unless($user->permits('admin.settings', 'write'), 403);
                if (array_key_exists('columns', $data)) {
                    Setting::put('view_defaults.'.$view, $data['columns']);
                }
                if (array_key_exists('preview', $data)) {
                    Setting::put('preview_defaults.'.$view, $data['preview']);
                }

                return back();
            }

            $prefs = $user->preferences ?? [];
            foreach (['columns', 'preview'] as $k) {
                if (! array_key_exists($k, $data)) {
                    continue;
                }
                if ($data[$k] === null) {
                    unset($prefs[$k][$view]);
                } else {
                    $prefs[$k][$view] = $data[$k];
                }
            }
            $user->preferences = $prefs;
            $user->save();

            return back();
        }
        if (array_key_exists('standard_texts', $data)) {
            $data['standard_texts'] = array_map(fn ($h) => Html::isEmpty($h) ? '' : Html::clean($h), array_pad(array_values($data['standard_texts']), 9, ''));
        }
        $prefs = array_merge($user->preferences ?? [], $data);
        if (array_key_exists('dashboard', $data) && $data['dashboard'] === null) {
            unset($prefs['dashboard']); // terug naar standaard
        }
        $user->preferences = $prefs;
        $user->save();

        return back();
    }

    /**
     * Open tabbladen bewaren op de server, zodat je op een ander apparaat verder gaat waar je was.
     */
    public function workspace(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tabs' => ['present', 'array', 'max:40'],
            'tabs.*.key' => ['required', 'string', 'max:200', 'regex:/^\/(?!\/)/'],
            'tabs.*.url' => ['required', 'string', 'max:500', 'regex:/^\/(?!\/)/'],
            'tabs.*.title' => ['required', 'string', 'max:150'],
            'tabs.*.subtitle' => ['nullable', 'string', 'max:150'],
            'tabs.*.icon' => ['required', 'string', 'max:40'],
            'active' => ['nullable', 'string', 'max:200'],
        ]);

        $user = $request->user();
        $prefs = $user->preferences ?? [];
        $prefs['workspace'] = ['tabs' => $data['tabs'], 'active' => $data['active'] ?? null, 'saved_at' => now()->toIso8601String()];
        $user->preferences = $prefs;
        $user->save();

        return response()->json(['ok' => true]);
    }

    /**
     * Weergave opslaan: een inrichting (kolommen + voorbeeld) met een naam, te kiezen bij elk overzicht van dezelfde
     * soort (bv. per behandelaarsgroep). Gedeeld met iedereen, dus alleen met het recht om standaardinstellingen te wijzigen.
     */
    public function storeViewTemplate(Request $request): RedirectResponse
    {
        abort_unless($request->user()->permits('admin.settings', 'write'), 403);
        $data = $request->validate([
            'resource' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9-]+$/'],
            'name' => ['required', 'string', 'max:60'],
            'columns' => ['required', 'array', 'min:1', 'max:40'],
            'columns.*.key' => ['required', 'string', 'max:40'],
            'columns.*.visible' => ['boolean'],
            'columns.*.width' => ['nullable', 'integer', 'between:40,800'],
            'preview' => ['nullable', 'array', 'max:10'],
            'preview.*' => ['string', 'max:40'],
        ], ['name.required' => __('Give the view a name.')]);
        $key = 'view_templates.'.$data['resource'];
        $list = array_values((array) Setting::get($key, []));
        $name = trim($data['name']);
        // Zelfde naam: bijwerken
        $i = collect($list)->search(fn ($t) => mb_strtolower($t['name'] ?? '') === mb_strtolower($name));
        $row = ['id' => $i !== false ? $list[$i]['id'] : (string) str()->uuid(), 'name' => $name, 'columns' => $data['columns'], 'preview' => $data['preview'] ?? []];
        if ($i !== false) {
            $list[$i] = $row;
        } else {
            $list[] = $row;
        }
        Setting::put($key, array_values(collect($list)->sortBy(fn ($t) => mb_strtolower($t['name']))->all()));

        return back();
    }

    public function destroyViewTemplate(Request $request): RedirectResponse
    {
        abort_unless($request->user()->permits('admin.settings', 'write'), 403);
        $data = $request->validate(['resource' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9-]+$/'], 'id' => ['required', 'string', 'max:40']]);
        $key = 'view_templates.'.$data['resource'];
        Setting::put($key, array_values(array_filter((array) Setting::get($key, []), fn ($t) => ($t['id'] ?? null) !== $data['id'])));

        return back();
    }
}
