#!/usr/bin/env node
/**
 * Controleert de vertalingen.
 *
 *   node scripts/i18n-check.mjs            → ontbrekende vertalingen per taal (exitcode 1 als er iets ontbreekt)
 *   node scripts/i18n-check.mjs --unused   → ook vertalingen die nergens meer gebruikt worden
 *   node scripts/i18n-check.mjs --dutch    → lijst van vermoedelijk nog niet vertaalde Nederlandse tekst in de code
 *
 * Brontekst = Engels in de code: t('Save'), tc('One ticket|:count tickets', n), __('Save'), trans_choice(…).
 * Vertalingen staan in lang/<taal>.json.
 */
import { execFileSync } from 'node:child_process';
import { existsSync, readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';

const root = new URL('..', import.meta.url).pathname;
const args = new Set(process.argv.slice(2));

const files = execFileSync('git', ['ls-files', '--cached', '--others', '--exclude-standard', 'resources/js', 'resources/views', 'app', 'routes', 'cloud'], { cwd: root, encoding: 'utf8' })
    .split('\n')
    .filter((f) => /\.(tsx?|php)$/.test(f) && !f.endsWith('data/changelog.ts') && existsSync(join(root, f)));

// Eerste argument van t( / tc( / __( / trans_choice( / @lang( als letterlijke string
const call = /(?<![\w$.])(?:t|tc|__|trans_choice|@lang)\(\s*(['"`])((?:\\.|(?!\1)[^\\])*?)\1\s*[,)]/g;

/**
 * Letterlijke string zoals de taal hem leest. PHP met dubbele aanhalingstekens kent ook \n, \t, \" en \$ (bv.
 * ActionService::failureHelp); PHP met enkele alleen \' en \\. JS/TS: \', \", \` en \\ (plus \n en \t).
 */
function unescape(text, quote, php) {
    if (php && quote === "'") return text.replace(/\\(['\\])/g, '$1');
    const map = { n: '\n', t: '\t', r: '\r' };
    const escapes = php ? /\\([nrt"\\$])/g : /\\([nrt'"`\\])/g;
    return text.replace(escapes, (_, c) => map[c] ?? c);
}

const used = new Map(); // key → eerste vindplaats
for (const file of files) {
    let src;
    try {
        src = readFileSync(join(root, file), 'utf8');
    } catch {
        continue;
    }
    for (const m of src.matchAll(call)) {
        if (m[1] === '`' && m[2].includes('${')) continue;
        const key = unescape(m[2], m[1], file.endsWith('.php'));
        if (!used.has(key)) {
            const line = src.slice(0, m.index).split('\n').length;
            used.set(key, `${file}:${line}`);
        }
    }
}

const langs = readdirSync(join(root, 'lang')).filter((f) => f.endsWith('.json') && f !== 'en.json');
const partDirs = existsSync(join(root, 'lang/parts')) ? readdirSync(join(root, 'lang/parts')).map((d) => join(root, 'lang/parts', d)) : [];
let missingTotal = 0;
for (const lang of langs) {
    const messages = JSON.parse(readFileSync(join(root, 'lang', lang), 'utf8'));
    for (const dir of partDirs) {
        if (existsSync(join(dir, lang))) Object.assign(messages, JSON.parse(readFileSync(join(dir, lang), 'utf8')));
    }
    const missing = [...used.keys()].filter((k) => !(k in messages));
    missingTotal += missing.length;
    console.log(`${lang}: ${used.size} teksten in gebruik, ${missing.length} zonder vertaling`);
    for (const k of missing.slice(0, 200)) console.log(`  - ${JSON.stringify(k)}  (${used.get(k)})`);
    if (missing.length > 200) console.log(`  … en nog ${missing.length - 200}`);
    if (args.has('--unused')) {
        const unused = Object.keys(messages).filter((k) => !used.has(k));
        console.log(`  ${unused.length} vertalingen niet (meer) in gebruik in eigen code (kan ook Laravel zelf zijn)`);
    }
}

if (args.has('--dutch')) {
    // Grove heuristiek: tekst tussen JSX-tags of in string-literals met typisch Nederlandse woorden
    const dutch = /\b(de|het|een|niet|geen|je|jouw|voor|naar|met|wordt|worden|kan|alle|nieuwe?|opslaan|annuleren|verwijderen|toevoegen|bewerken|sluiten|zoeken|melding(en)?|behandelaars?|wijziging(en)?|instellingen|gekopieerd|ingelogd)\b/i;
    let n = 0;
    for (const file of files.filter((f) => f.startsWith('resources/js'))) {
        const lines = readFileSync(join(root, file), 'utf8').split('\n');
        lines.forEach((text, i) => {
            const code = text.replace(/\/\/.*$/, '').replace(/\{\/\*.*?\*\/\}/g, '');
            if (/^\s*(\*|\/\*)/.test(code)) return;
            const literals = [...code.matchAll(/'([^']{3,})'|"([^"]{3,})"|>([^<>{}]*[a-z][^<>{}]*)</g)].map((m) => m[1] ?? m[2] ?? m[3]);
            if (literals.some((l) => !/^[/`]/.test(l) && !l.includes('${') && dutch.test(l) && !/(?<![\w$.])(t|tc)\(\s*$/.test(code.split(l)[0]))) {
                n++;
                if (n <= 300) console.log(`${file}:${i + 1}: ${text.trim().slice(0, 140)}`);
            }
        });
    }
    console.log(`${n} regels met vermoedelijk onvertaalde Nederlandse tekst`);
}

process.exit(missingTotal > 0 ? 1 : 0);
