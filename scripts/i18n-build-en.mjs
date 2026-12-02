#!/usr/bin/env node
/**
 * Bouwt lang/en.json: Engelse sleutels met een verduidelijking tussen haakjes ("New (create)") die alleen bestaan om
 * botsende vertalingen uit elkaar te houden, tonen in het Engels zonder dat achtervoegsel ("New").
 * Herkenning: de sleutel eindigt op "(...)" en de Nederlandse vertaling heeft géén haakjes aan het eind.
 * Handmatige uitzonderingen/aanvullingen: lang/en.overrides.json (wint altijd).
 */
import { existsSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const root = new URL('..', import.meta.url).pathname;
const files = [join(root, 'lang/nl.json')];
if (existsSync(join(root, 'lang/parts'))) {
    for (const d of readdirSync(join(root, 'lang/parts'))) {
        const f = join(root, 'lang/parts', d, 'nl.json');
        if (existsSync(f)) files.push(f);
    }
}
const nl = Object.assign({}, ...files.map((f) => JSON.parse(readFileSync(f, 'utf8'))));
const out = {};
for (const [key, value] of Object.entries(nl)) {
    if (key.includes('|')) continue; // meervoud: laat staan
    const m = key.match(/^(.*\S)\s+\(([^()]+)\)$/);
    if (!m) continue;
    if (/\)\s*$/.test(value)) continue; // Nederlands heeft ook haakjes → echte tekst
    out[key] = m[1];
}
const overridesFile = join(root, 'lang/en.overrides.json');
if (existsSync(overridesFile)) Object.assign(out, JSON.parse(readFileSync(overridesFile, 'utf8')));
const sorted = Object.fromEntries(Object.entries(out).sort(([a], [b]) => a.localeCompare(b)));
writeFileSync(join(root, 'lang/en.json'), JSON.stringify(sorted, null, 4) + '\n');
console.log(`lang/en.json: ${Object.keys(sorted).length} sleutels`);
