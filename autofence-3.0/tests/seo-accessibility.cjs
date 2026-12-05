const assert = require('node:assert/strict')
const { chromium } = require(process.env.AF_PLAYWRIGHT || 'playwright-core')
const base = process.env.AF_URL || 'http://127.0.0.1:3000'

async function main() {
  const browser = await chromium.launch({
    executablePath: process.env.AF_CHROMIUM || '/usr/bin/chromium',
    args: ['--disable-dev-shm-usage', '--no-sandbox', '--disable-webgl'],
  })
  try {
    const context = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true })
    const page = await context.newPage()
    await page.goto(base + '/')
    await page.keyboard.press('Tab')
    assert.equal(await page.evaluate(() => document.activeElement.getAttribute('href')), '#tresc')
    await page.getByRole('button', { name: 'Tylko niezbędne' }).click()
    await page.locator('.mobile-toggle').focus()
    await page.keyboard.press('Enter')
    assert.equal(await page.locator('.mobile-toggle').getAttribute('aria-expanded'), 'true')
    await page.keyboard.press('Escape')
    await page.locator('footer').getByRole('button', { name: 'Ustawienia plików cookie' }).click()
    await page.getByRole('dialog', { name: 'Ustawienia plików cookie' }).waitFor()
    await page.keyboard.press('Escape')
    assert.equal(await page.getByRole('dialog', { name: 'Ustawienia plików cookie' }).count(), 0)
    for (const route of ['/','/uslugi','/ogrodzenia-grzebieniowe','/obszar-dzialania','/miejscowosci/lomza','/cennik-ogrodzen',
      '/katalog','/konfigurator/panelowe','/planer-ogrodzenia','/realizacje','/wycena?typ=pomiar','/wycena?typ=contact']) {
      assert.equal((await page.goto(base + route)).status(), 200)
      assert.equal(await page.locator('main').count(), 1)
      assert.equal(await page.locator('main h1').count(), 1)
      const metrics = await page.evaluate(() => ({
        width: document.documentElement.scrollWidth,
        viewport: window.innerWidth,
        unnamed: [...document.querySelectorAll('main input:not([type=hidden]), main select, main textarea')]
          .filter((element) => element.offsetHeight && !element.labels?.length && !element.hasAttribute('aria-label') && !element.hasAttribute('aria-labelledby'))
          .map((element) => element.id || element.name),
      }))
      assert.ok(metrics.width <= metrics.viewport, route + ' introduces horizontal page scroll: ' + JSON.stringify(metrics))
      assert.deepEqual(metrics.unnamed, [], route)
    }
    console.log('OK — obsługa klawiaturą, wymagane etykiety, nagłówki, okno zgód i responsywność 12 widoków')
  } finally {
    await browser.close()
  }
}
main().catch((error) => { console.error(error); process.exitCode = 1 })
