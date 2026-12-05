const assert = require('node:assert/strict')
const fs = require('node:fs/promises')
const { chromium } = require(process.env.AF_PLAYWRIGHT || 'playwright-core')
const base = process.env.AF_URL || 'http://127.0.0.1:3000'

async function main() {
  const browser = await chromium.launch({
    executablePath: process.env.AF_CHROMIUM || '/usr/bin/chromium',
    args: ['--disable-dev-shm-usage', '--no-sandbox'],
  })
  try {
    const page = await browser.newPage({ viewport: { width: 390, height: 844 } })
    const response = await page.goto(base + '/obszar-dzialania?q=lomza')
    assert.match(response.headers()['x-robots-tag'], /noindex/)
    assert.equal(await page.locator('.area-list a').count(), 1)
    assert.equal(await page.locator('.area-list a').innerText(), 'Łomża')
    assert.equal(await page.locator('.area-map-point').count(), 1)
    const form = page.locator('.area-quote-form')
    await form.getByRole('button').click()
    await page.waitForURL(/wycena\?typ=pomiar&miasto=lomza/)
    assert.equal(await page.locator('#quote-locality').inputValue(), 'Łomża')
    await page.goto(base + '/wycena?typ=pomiar&miasto=zambrow')
    assert.equal(await page.locator('#quote-locality').inputValue(), '')
    assert.equal((await page.goto(base + '/miejscowosci/zambrow')).status(), 404)
    assert.equal((await page.goto(base + '/miejscowosci/lomza')).status(), 200)
    assert.match(await page.locator('main h1').innerText(), /Łomży/)
    await page.goto(base + '/realizacje')
    const links = await page.locator('.project-grid a[href^="/realizacje/"]').evaluateAll((anchors) => anchors.map((a) => a.getAttribute('href')))
    const descriptions = new Set()
    for (const project of links) {
      assert.equal((await page.goto(base + project)).status(), 200)
      descriptions.add(await page.locator('meta[name=description]').getAttribute('content'))
      assert.equal(await page.locator('main a[href^="/miejscowosci/"]').count(), 0)
      assert.ok(await page.locator('main a[href^="/wycena?realizacja="]').count())
    }
    assert.ok(links.length >= 18)
    assert.equal(descriptions.size, links.length)
    if (process.env.AF_ADMIN_JSON) {
      const login = JSON.parse(await fs.readFile(process.env.AF_ADMIN_JSON, 'utf8'))
      await page.goto(base + '/administracja')
      await page.locator('input[name=email]').fill(login.email)
      await page.locator('input[name=password]').fill(login.password)
      await page.getByRole('button', { name: 'Zaloguj' }).click()
      await page.goto(base + '/administracja?modul=seo-centrum&sekcja=miejscowosci')
      await page.locator('#miejscowosci').waitFor()
      assert.equal(await page.locator('#miejscowosci tbody tr').count(), 28)
      await page.getByRole('link', { name: 'Zambrów', exact: true }).click()
      assert.equal(await page.locator('select[name=status]').inputValue(), 'draft')
      await page.locator('select[name=status]').selectOption('published')
      await page.getByRole('button', { name: 'Zapisz miejscowość' }).click()
      assert.match(await page.getByRole('alert').innerText(), /Publikacja wymaga zgody/)
      assert.equal((await page.goto(base + '/miejscowosci/zambrow')).status(), 404)
    }
    console.log('OK — wyszukiwarka Łomży, wybór miejscowości w wycenie, szkice, opisy realizacji i zatwierdzenie')
  } finally {
    await browser.close()
  }
}
main().catch((error) => { console.error(error); process.exitCode = 1 })
