import { Fragment } from 'react';
import type { ReactNode } from 'react';

/**
 * Vertaalde zin met React-elementen (vet, link, code) op de plek van :naam.
 * Eerst vertalen, dan invullen: tn(vertaalde zin met :button, { button: <b>…</b> }).
 * Zo blijft de hele zin één vertaling en kan de woordvolgorde per taal verschillen.
 */
export function tn(text: string, nodes: Record<string, ReactNode>): ReactNode {
    const names = Object.keys(nodes).sort((a, b) => b.length - a.length);
    if (!names.length) return text;
    const re = new RegExp(`:(${names.join('|')})`, 'g');
    const out: ReactNode[] = [];
    let last = 0;
    let m: RegExpExecArray | null;
    while ((m = re.exec(text))) {
        out.push(text.slice(last, m.index));
        out.push(<Fragment key={m.index}>{nodes[m[1]]}</Fragment>);
        last = m.index + m[0].length;
    }
    out.push(text.slice(last));
    return <>{out}</>;
}
