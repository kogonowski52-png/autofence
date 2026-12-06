const assert = require('node:assert/strict')
const fs = require('node:fs/promises')
const path = require('node:path')
const { chromium } = require(process.env.AF_PLAYWRIGHT || 'playwright-core')
const base = process.env.AF_URL || 'http://127.0.0.1:3000'
const out = process.env.AF_SCREENSHOTS || '/tmp/autofence-1008-screenshots'

const desktop = [
  ['01-strona-glowna','/'],
  ['02-uslugi','/uslugi'],
  ['03-panelowe','/ogrodzenia-panelowe'],
  ['04-palisadowe','/ogrodzenia-palisadowe'],
  ['05-grzebieniowe','/ogrodzenia-grzebieniowe'],
  ['06-joniec','/ogrodzenia-joniec'],
  ['07-brama-przesuwna','/bramy-przesuwne'],
  ['08-automatyka','/automatyka-bramowa'],
  ['09-obszar-dzialania','/obszar-dzialania'],
  ['10-lomza','/miejscowosci/lomza'],
  ['11-cennik','/cennik-ogrodzen'],
  ['12-katalog','/katalog'],
  ['13-karta-produktu','/katalog/grzebieniowe/grzebien-premium'],
  ['14-konfigurator','/konfigurator/grzebieniowe'],
  ['15-planer','/planer-ogrodzenia'],
  ['16-galeria','/realizacje'],
  ['17-realizacja','/realizacje/brama-z-przeciwwaga'],
  ['18-formularz-kontaktowy','/kontakt'],
  ['19-zamowienie-pomiaru','/wycena?typ=pomiar&miasto=lomza'],
  ['20-generalny-wykonawca','/wycena?typ=wykonawca'],
  ['31-monitoring','/monitoring'],
  ['32-wideodomofony','/wideodomofony-vidos'],
  ['33-szlabany','/szlabany'],
  ['34-joniec-horizon','/joniec-horizon'],
  ['35-usluga-lokalna','/miejscowosci/zambrow/ogrodzenia-panelowe'],
  ['36-centrum-wiedzy','/poradniki'],
  ['37-kalkulatory','/kalkulatory'],
]
const mobile = [
  ['21-telefon-strona-glowna','/'],
  ['22-telefon-planer','/planer-ogrodzenia'],
  ['23-telefon-katalog','/katalog'],
  ['24-telefon-formularz','/wycena?typ=firma'],
]
const admin = [
  ['25-centrum-seo','pulpit'],
  ['26-edytor-tresci','strony&adres=%2Fogrodzenia-panelowe'],
  ['27-miejscowosci','miejscowosci'],
  ['28-mapy-kanoniczne','mapy'],
  ['29-zrodla-i-analityka','analityka'],
  ['38-cms-poradnikow','redakcja'],
  ['39-audyt-jakosci','jakosc'],
  ['40-search-console','search-console'],
]
const adminModules = [
  ['41-pulpit','dashboard'],
  ['42-produkty','produkty'],
  ['43-kategorie','kategorie'],
  ['44-producenci','producenci'],
  ['45-media','galerie'],
  ['46-crm','lejek'],
  ['47-magazyn','magazyn'],
  ['48-finanse','finanse'],
]

async function settle(page) {
  await page.evaluate(async () => {
    await document.fonts.ready
    const images = [...document.querySelectorAll('img[src]')].filter((img) => {
      const area = img.getBoundingClientRect()
      return area.height && area.top < innerHeight + 20
    })
    for (const img of images) img.loading = 'eager'
    await Promise.race([
      Promise.all(images.map((img) => img.decode().catch(() => {}))),
      new Promise((resolve) => setTimeout(resolve, 2200)),
    ])
    document.activeElement?.blur()
  })
}

async function capture(page, file) {
  await settle(page)
  const destination = path.join(out, file + '.jpg')
  await page.screenshot({path: destination, type: 'jpeg', quality: 87, scale: 'css', animations: 'disabled'})
  assert.ok((await fs.stat(destination)).size > 16000, destination)
}

async function main() {
  await fs.mkdir(out, { recursive: true })
  const browser = await chromium.launch({
    executablePath: process.env.AF_CHROMIUM || '/usr/bin/chromium',
    args: ['--disable-dev-shm-usage', '--no-sandbox'],
  })
  const index = ['# Zrzuty Build 1010', '', 'Zrzuty wykonano w Chromium na testowej instancji AutoFence. Katalog i panel pokazują dane demonstracyjne.', '', '| Plik | Widok |', '| --- | --- |']
  try {
    for (const [cases, options] of [[desktop, { viewport: { width: 1440, height: 1080 } }],
      [mobile, { viewport: { width: 390, height: 844 }, isMobile: true, deviceScaleFactor: 1, hasTouch: true }]]) {
      const context = await browser.newContext({ ...options, reducedMotion: 'reduce' })
      await context.addInitScript(() => localStorage.setItem('autofence-consent-v1', JSON.stringify({
        analytics: false, marketing: false, at: Date.now(),
      })))
      const page = await context.newPage()
      for (const [file, route] of cases) {
        const response = await page.goto(base + route, { waitUntil: 'load' })
        assert.equal(response.status(), 200, route)
        if (route.startsWith('/planer-ogrodzenia')) await page.waitForFunction(() => /kosztorys|Ceny demonstracyjne/i.test(document.getElementById('planner-status')?.textContent || ''))
        await capture(page, file)
        index.push('| ' + file + '.jpg | ' + route + ' |')
      }
      if (cases === desktop && process.env.AF_ADMIN_JSON) {
        const login = JSON.parse(await fs.readFile(process.env.AF_ADMIN_JSON, 'utf8'))
        await page.goto(base + '/administracja')
        await page.getByLabel('E-mail', { exact: true }).fill(login.email)
        await page.getByLabel('Hasło', { exact: true }).fill(login.password)
        await page.getByRole('button', { name: 'Zaloguj', exact: true }).click()
        await page.locator('.af-nav').waitFor()
        for (const [file, tab] of admin) {
          const route = '/administracja?modul=seo-centrum&sekcja=' + tab
          assert.equal((await page.goto(base + route)).status(), 200, route)
          await page.getByRole('heading', { name: 'Centrum SEO', exact: true }).waitFor()
          await capture(page, file)
          index.push('| ' + file + '.jpg | ' + route + ' |')
        }
        for (const [file, module] of adminModules) {
          const route = '/administracja?modul=' + module
          assert.equal((await page.goto(base + route)).status(), 200, route)
          await page.locator('.af-nav').waitFor()
          await capture(page, file)
          index.push('| ' + file + '.jpg | ' + route + ' |')
        }
      }
      await context.close()
    }
    const consent = await browser.newPage({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true })
    await consent.goto(base + '/')
    await consent.locator('[data-consent-bar] [data-cookie-settings]').click()
    await consent.getByRole('dialog', { name: 'Ustawienia plików cookie' }).waitFor()
    await capture(consent, '30-ustawienia-zgod')
    index.push('| 30-ustawienia-zgod.jpg | Panel zgód na stronie głównej |')
    assert.ok(index.length - 6 >= 30)
    await fs.writeFile(path.join(out, 'Zrzuty.md'), index.join('\n') + '\n')
    console.log('Zapisano ' + (index.length - 6) + ' zrzutów')
  } finally {
    await browser.close()
  }
}
main().catch((error) => { console.error(error); process.exitCode = 1 })
