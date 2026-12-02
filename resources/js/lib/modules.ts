import { usePage } from '@inertiajs/react';

/** Instellingen → Functies: welke functies aan staan in deze omgeving (zie App\Support\Modules). */
export type ModuleKey =
    | 'changes'
    | 'problems'
    | 'knowledge'
    | 'assets'
    | 'contracts'
    | 'tasks'
    | 'mobile'
    | 'portal';
export type ModuleStates = Record<ModuleKey, boolean>;

const ALL_ON: ModuleStates = {
    changes: true,
    problems: true,
    knowledge: true,
    assets: true,
    contracts: true,
    tasks: true,
    mobile: true,
    portal: true,
};

export function useModules(): ModuleStates {
    const { props } = usePage<{ modules?: Partial<ModuleStates> }>();
    return { ...ALL_ON, ...(props.modules ?? {}) };
}

/** Functie waar een kaartadres bij hoort (voor recente kaarten, links, …), of null. */
export function moduleOfUrl(url: string): ModuleKey | null {
    const path = url.replace(/^https?:\/\/[^/]+/, '');
    if (
        /^\/(wijzigingen|activiteiten|wijzigingsagenda|wijzigingssjablonen)(\/|$|\?)/.test(
            path,
        )
    )
        return 'changes';
    if (/^\/problemen(\/|$|\?)/.test(path)) return 'problems';
    if (/^\/(kennis|nieuws)(\/|$|\?)/.test(path)) return 'knowledge';
    if (/^\/assets(\/|$|\?)/.test(path)) return 'assets';
    if (/^\/contracten(\/|$|\?)/.test(path)) return 'contracts';
    if (/^\/(taken|takenreeksen)(\/|$|\?)/.test(path)) return 'tasks';
    if (/^\/(portaaldiensten|portaaldesigner)(\/|$|\?)/.test(path))
        return 'portal';
    // Instellingenpagina's van een functie
    if (/^\/instellingen\/wijzigingen-/.test(path)) return 'changes';
    if (/^\/instellingen\/kennis-/.test(path)) return 'knowledge';
    if (/^\/instellingen\/assets-/.test(path)) return 'assets';
    if (/^\/instellingen\/(taken-|opzoeklijst-task-)/.test(path))
        return 'tasks';
    if (/^\/instellingen\/(selfserviceportal|portaal-)/.test(path))
        return 'portal';
    return null;
}
