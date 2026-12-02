<?php

namespace App\Support;

use App\Models\AssetType;

/**
 * Catalogus van rechten (rechtenmatrix): module → onderdeel → toegestane acties.
 * Een recht wordt opgeslagen als "onderdeel" => ["read","write",…].
 */
class Permissions
{
    /** Engelse brontekst; vertaald via actions(). */
    public const ACTIONS = [
        'read' => 'Read',
        'write' => 'Write',
        'create' => 'Create',
        'archive' => 'Archive',
        'delete' => 'Delete',
    ];

    /** @return array<string, string> actie => vertaald label */
    public static function actions(): array
    {
        return array_map(fn (string $label) => __($label), self::ACTIONS);
    }

    /** @return array<string, array{label: string, items: array<string, array{label: string, actions: list<string>}>}> */
    public static function catalog(): array
    {
        $crud = ['read', 'write', 'create', 'archive', 'delete'];

        return [
            'tickets' => ['label' => __('Ticket management'), 'items' => [
                'tickets.first_line' => ['label' => __('First-line tickets'), 'actions' => $crud],
                'tickets.second_line' => ['label' => __('Second-line tickets'), 'actions' => $crud],
                'tickets.escalate' => ['label' => __('Escalate / de-escalate tickets'), 'actions' => ['write']],
                'tickets.close' => ['label' => __('Closing tickets'), 'actions' => ['write']],
                'tickets.mail' => ['label' => __('Send email from a ticket'), 'actions' => ['write']],
                'tickets.solutions' => ['label' => __('Standard solutions'), 'actions' => $crud],
                'tickets.settings' => ['label' => __('Ticket management settings'), 'actions' => ['read', 'write']],
            ]],
            'problems' => ['label' => __('Problem management'), 'items' => [
                'problems.problems' => ['label' => __('Problems (problem operator)'), 'actions' => $crud],
                'problems.settings' => ['label' => __('Problem management settings'), 'actions' => ['read', 'write']],
            ]],
            'changes' => ['label' => __('Change management'), 'items' => [
                'changes.changes' => ['label' => __('Changes (change operator)'), 'actions' => $crud],
                'changes.activities' => ['label' => __('Change activities'), 'actions' => ['read', 'write', 'create', 'delete']],
                'changes.coordinator' => ['label' => __('Change coordinator (approve/reject phases, even when not assigned)'), 'actions' => ['write']],
                'changes.settings' => ['label' => __('Change templates and change management settings'), 'actions' => $crud],
            ]],
            'tasks' => ['label' => __('Tasks'), 'items' => [
                'tasks.tasks' => ['label' => __('Tasks (operational activities)'), 'actions' => $crud],
                'tasks.series' => ['label' => __('Task series (recurring tasks)'), 'actions' => $crud],
                'tasks.settings' => ['label' => __('Task settings'), 'actions' => ['read', 'write']],
            ]],
            'assets' => ['label' => __('Asset management'), 'items' => [
                'assets.assets' => ['label' => __('Assets'), 'actions' => $crud],
                'assets.settings' => ['label' => __('Template designer and asset management settings'), 'actions' => ['read', 'write']],
                ...self::assetTypeItems($crud),
            ]],
            'knowledge' => ['label' => __('Knowledge base (module)'), 'items' => [
                'knowledge.items' => ['label' => __('Knowledge articles'), 'actions' => $crud],
                'knowledge.settings' => ['label' => __('Folders and knowledge base settings'), 'actions' => ['read', 'write']],
            ]],
            'planning' => ['label' => __('Planner'), 'items' => [
                'planning.board' => ['label' => __('View planner / schedule'), 'actions' => ['read', 'write']],
                'planning.roster' => ['label' => __('Rosters (daily schedule of operators)'), 'actions' => ['read', 'write']],
                'planning.appointments' => ['label' => __('Appointments'), 'actions' => ['read', 'write', 'create', 'delete']],
                'planning.settings' => ['label' => __('Roles, day schedules and planner settings'), 'actions' => $crud],
            ]],
            'contracts' => ['label' => __('Contract management'), 'items' => [
                'contracts.contracts' => ['label' => __('Contracts'), 'actions' => $crud],
                'contracts.agreements' => ['label' => __('Agreements (draft, send, register on paper)'), 'actions' => $crud],
                'contracts.settings' => ['label' => __('Contract management settings (including templates and rules for agreements)'), 'actions' => ['read', 'write']],
            ]],
            'reports' => ['label' => __('Reports'), 'items' => [
                'reports.reports' => ['label' => __('Reports (view; create = save own reports; write = manage shared reports)'), 'actions' => ['read', 'create', 'write', 'delete']],
            ]],
            'relations' => ['label' => __('Relations'), 'items' => [
                'relations.organisations' => ['label' => __('Organisations'), 'actions' => $crud],
                'relations.locations' => ['label' => __('Sites'), 'actions' => $crud],
                'relations.persons' => ['label' => __('Persons'), 'actions' => $crud],
                'relations.suppliers' => ['label' => __('Suppliers'), 'actions' => $crud],
            ]],
            'admin' => ['label' => __('Administration'), 'items' => [
                'admin.operators' => ['label' => __('Operators'), 'actions' => $crud],
                'admin.operator_passwords' => ['label' => __('Set / reset operator passwords'), 'actions' => ['write']],
                'admin.operator_groups' => ['label' => __('Operator groups'), 'actions' => $crud],
                'admin.permission_groups' => ['label' => __('Permission groups'), 'actions' => $crud],
                'admin.settings' => ['label' => __('General settings (general, country and language, lookup lists, default views, task notifications, service windows)'), 'actions' => ['read', 'write']],
                'admin.branding' => ['label' => __('Branding (look & feel, logo and login screen photos)'), 'actions' => ['read', 'write']],
                'admin.login' => ['label' => __('Login and security (login settings, password policy, SSO)'), 'actions' => ['read', 'write']],
                'admin.mail' => ['label' => __('Email settings (outgoing mail, sender, allowed domains)'), 'actions' => ['read', 'write']],
                'admin.modules' => ['label' => __('Features on/off'), 'actions' => ['read', 'write']],
                'admin.privacy' => ['label' => __('Privacy and data (responsible data use, data storage dashboard)'), 'actions' => ['read', 'write']],
                'admin.transfer' => ['label' => __('Export / import configuration'), 'actions' => ['read', 'write']],
                'admin.environment_export' => ['label' => __('Export environment (all data, to move to another server)'), 'actions' => ['read', 'write']],
                'admin.mobile' => ['label' => __('Mobile app (TicketFox Mobile settings)'), 'actions' => ['read', 'write']],
                'admin.persons' => ['label' => __('Person settings (persons, requester block)'), 'actions' => ['read', 'write']],
                'admin.actions' => ['label' => __('Automations (email actions and triggers)'), 'actions' => $crud],
                'admin.audit' => ['label' => __('View audit log (all actions by everyone)'), 'actions' => ['read']],
                'admin.mail_import' => ['label' => __('Mail import (mailboxes that create tickets)'), 'actions' => $crud],
                'admin.mail_spam' => ['label' => __('Mail import: spam prevention'), 'actions' => ['read', 'write']],
                'portal.services' => ['label' => __('Self-service portal: services and forms'), 'actions' => $crud],
                'portal.settings' => ['label' => __('Self-service portal: settings (general, search terms)'), 'actions' => ['read', 'write']],
                'portal.designer' => ['label' => __('Self-service portal: SSP designer'), 'actions' => $crud],
            ]],
        ];
    }

    /** Catalogus zonder uitgeschakelde functies (voor de rechtenmatrix in rechtengroepen/behandelaars). */
    public static function visibleCatalog(): array
    {
        $catalog = self::catalog();
        foreach (Modules::disabled() as $module) {
            unset($catalog[$module]);
        }

        return $catalog;
    }

    /**
     * Per middelsoort (sjabloon) een eigen recht, bovenop "Middelen" (dat voor alle soorten geldt).
     * Bv. telefoniebeheerders: Middelen = lezen, Middelsoort Mobiele telefoon = lezen/schrijven/aanmaken.
     *
     * @param  list<string>  $crud
     * @return array<string, array{label: string, actions: list<string>}>
     */
    protected static function assetTypeItems(array $crud): array
    {
        if (! function_exists('tenant') || ! tenant()) {
            return [];
        }
        try {
            return AssetType::query()->whereNull('archived_at')->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($t) => ['assets.type.'.$t->id => ['label' => __('Asset type: :name', ['name' => $t->name]), 'actions' => $crud]])->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<string, list<string>> onderdeel => toegestane acties */
    public static function items(): array
    {
        $out = [];
        foreach (self::catalog() as $module) {
            foreach ($module['items'] as $key => $item) {
                $out[$key] = $item['actions'];
            }
        }

        return $out;
    }

    /** @return array<string, list<string>> */
    public static function sanitize(array $permissions): array
    {
        $items = self::items();
        $clean = [];
        foreach ($permissions as $item => $actions) {
            if (! isset($items[$item]) || ! is_array($actions)) {
                continue;
            }
            $valid = array_values(array_intersect($items[$item], $actions));
            if ($valid) {
                $clean[$item] = $valid;
            }
        }
        ksort($clean);

        return $clean;
    }

    /** @return array<string, list<string>> alle rechten */
    public static function all(): array
    {
        return self::items();
    }
}
