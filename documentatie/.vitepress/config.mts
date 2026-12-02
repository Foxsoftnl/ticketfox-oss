import fs from 'node:fs'
import path from 'node:path'
import { defineConfig, type DefaultTheme } from 'vitepress'
const root = path.resolve(__dirname, '..')
const sections: { dir: string; en: string; nl: string; pages: string[] }[] = JSON.parse(
  fs.readFileSync(path.join(__dirname, 'sections.json'), 'utf8'),
)

// Titel van een pagina uit de frontmatter; `sidebar:` gaat voor als die er is.
function pageTitle(file: string): string | null {
  if (!fs.existsSync(file)) return null
  const fm = fs.readFileSync(file, 'utf8').match(/^---\n([\s\S]*?)\n---/)
  const get = (key: string) => {
    const m = fm?.[1].match(new RegExp(`^${key}:\\s*(.+)$`, 'm'))
    if (!m) return null
    const v = m[1].trim()
    return v.startsWith('"') ? JSON.parse(v) : v.replace(/^'|'$/g, '')
  }
  return get('sidebar') ?? get('title')
}

// Zijbalk per taal, opgebouwd uit sections.json. Een lange titel wordt ingekort tot het deel
// vóór de dubbele punt, behalve als dat binnen de sectie dubbel zou zijn.
function sidebar(lang: 'en' | 'nl'): DefaultTheme.SidebarItem[] {
  const prefix = lang === 'nl' ? '/nl' : ''
  return sections.map((s) => {
    const items = s.pages
      .map((p) => ({ p, title: pageTitle(path.join(root, prefix, s.dir, `${p}.md`)) }))
      .filter((x): x is { p: string; title: string } => x.title !== null)
    const short = items.map((x) => x.title.split(':')[0].trim())
    return {
      text: s[lang],
      collapsed: s.dir !== 'getting-started',
      items: items.map((x, i) => ({
        text: short.filter((t) => t === short[i]).length > 1 ? x.title : short[i],
        link: `${prefix}/${s.dir}/${x.p}`,
      })),
    }
  })
}

export default defineConfig({
  title: 'TicketFox',
  description: 'Documentation for TicketFox, service management for IT teams.',
  cleanUrls: true,
  lastUpdated: false,
  srcExclude: ['README.md'],
  head: [
    ['link', { rel: 'icon', type: 'image/svg+xml', href: '/favicon.svg' }],
    ['meta', { name: 'theme-color', content: '#0b1f2e' }],
  ],
  themeConfig: {
    logo: { light: '/logo-light.png', dark: '/logo-dark.png', alt: 'TicketFox' },
    siteTitle: false,
    search: {
      provider: 'local',
      options: {
        locales: {
          nl: {
            translations: {
              button: { buttonText: 'Zoeken', buttonAriaLabel: 'Zoeken' },
              modal: {
                displayDetails: 'Details tonen',
                resetButtonTitle: 'Zoekopdracht wissen',
                backButtonTitle: 'Sluiten',
                noResultsText: 'Geen resultaten voor',
                footer: { selectText: 'kiezen', navigateText: 'navigeren', closeText: 'sluiten' },
              },
            },
          },
        },
      },
    },
    socialLinks: [],
  },
  locales: {
    root: {
      label: 'English',
      lang: 'en-GB',
      themeConfig: {
        nav: [
          { text: 'Documentation', link: '/getting-started/navigating' },
          { text: 'Self-hosting', link: '/self-hosting/installation' },
          { text: 'ticketfox.cloud', link: 'https://ticketfox.cloud' },
        ],
        sidebar: sidebar('en'),
        outline: { level: [2, 3], label: 'On this page' },
        docFooter: { prev: 'Previous', next: 'Next' },
      },
    },
    nl: {
      label: 'Nederlands',
      lang: 'nl-NL',
      link: '/nl/',
      description: 'Documentatie van TicketFox, servicemanagement voor IT-teams.',
      themeConfig: {
        nav: [
          { text: 'Documentatie', link: '/nl/getting-started/navigating' },
          { text: 'Zelf hosten', link: '/nl/self-hosting/installation' },
          { text: 'ticketfox.cloud', link: 'https://ticketfox.cloud' },
        ],
        sidebar: sidebar('nl'),
        outline: { level: [2, 3], label: 'Op deze pagina' },
        docFooter: { prev: 'Vorige', next: 'Volgende' },
        darkModeSwitchLabel: 'Weergave',
        lightModeSwitchTitle: 'Lichte weergave',
        darkModeSwitchTitle: 'Donkere weergave',
        sidebarMenuLabel: 'Menu',
        returnToTopLabel: 'Naar boven',
        langMenuLabel: 'Taal',
        notFound: {
          title: 'Pagina niet gevonden',
          quote: 'Deze pagina bestaat niet (meer).',
          linkLabel: 'Naar de startpagina',
          linkText: 'Naar de startpagina',
        },
      },
    },
  },
})
