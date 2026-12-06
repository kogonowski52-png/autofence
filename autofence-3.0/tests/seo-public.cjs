const assert = require('node:assert/strict')
const { chromium } = require(process.env.AF_PLAYWRIGHT || 'playwright-core')
const base = process.env.AF_URL || 'http://127.0.0.1:3000'

async function main() {
  const browser = await chromium.launch({
    executablePath: process.env.AF_CHROMIUM || '/usr/bin/chromium',
    args: ['--disable-dev-shm-usage', '--no-sandbox', '--disable-webgl'],
  })
  try {
    const context = await browser.newContext({ javaScriptEnabled: false, viewport: { width: 390, height: 844 } })
    const page = await context.newPage()
    const baseResponse = await page.goto(base + '/')
    assert.match(baseResponse.headers()['x-robots-tag'], /noindex/)
    assert.equal(await page.locator('h1').count(), 1)
    assert.match(await page.locator('h1').innerText(), /Łomży/)
    for (const path of ['/uslugi', '/cennik-ogrodzen', '/konfigurator', '/planer-ogrodzenia']) {
      assert.ok(await page.locator('a[href="' + path + '"]').count(), path)
    }
    await page.goto(base + '/uslugi')
    const services = await page.locator('main h2 a').evaluateAll((anchors) => anchors.map((a) => a.getAttribute('href')))
    assert.equal(new Set(services).size, services.length, 'Duplicate service URLs')
    for (const slug of ['/monitoring', '/wideodomofony', '/szlabany', '/ogrodzenia-panelowe-2d',
      '/ogrodzenia-panelowe-3d', '/automatyka-bramowa-came', '/joniec-horizon']) {
      assert.ok(services.includes(slug), slug)
    }
    for (const service of services) {
      assert.equal((await page.goto(base + service)).status(), 200)
      assert.equal(await page.locator('main h1').count(), 1)
      assert.ok(await page.locator('main a[href^="/wycena?typ=inwestycja"]').count())
      assert.ok(await page.locator('main .offer-picture img').evaluate((img) => img.complete && img.naturalWidth > 0) || await page.locator('main .offer-picture img').getAttribute('loading') === 'lazy')
      const json = JSON.parse(await page.locator('[type="application/ld+json"]').textContent())
      const faq = json['@graph'].find((type) => type['@type'] === 'FAQPage')
      assert.equal(faq.mainEntity.length, await page.locator('main .offer-faq details').count())
      assert.equal(json['@graph'].find((type) => type['@type'] === 'Service').provider['@id'], 'https://autofence.pl/#firma')
    }
    for (const slug of ['panelowe', 'palisadowe', 'grzebieniowe', 'joniec', 'bramy']) {
      const path = '/konfigurator/' + slug
      assert.equal((await page.goto(base + path)).status(), 200)
      assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'), 'https://autofence.pl' + path)
      assert.ok(await page.locator('main .config-guide p').first().textContent())
      assert.ok(await page.locator('#fence-preview svg').count())
    }
    await page.goto(base + '/cennik-ogrodzen')
    assert.equal(await page.locator('main table tbody tr').count(), 13)
    assert.equal(await page.locator('main article').count(), 3)
    const interactive = await browser.newPage()
    const errors = []
    interactive.on('pageerror', (error) => errors.push(error.message))
    await interactive.goto(base + '/konfigurator/joniec')
    await interactive.locator('#show-3d').click()
    await interactive.locator('#studio-status').waitFor({ state: 'visible' })
    assert.match(await interactive.locator('#studio-status').textContent(), /WebGL/)
    assert.ok(await interactive.locator('#fence-preview svg').count())
    assert.deepEqual(errors, [])
    console.log('OK — ' + services.length + ' stron usług, 5 konfiguratorów, cennik i widok 2D bez WebGL')
  } finally {
    await browser.close()
  }
}
main().catch((error) => { console.error(error); process.exitCode = 1 })
