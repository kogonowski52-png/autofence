const assert = require('node:assert/strict')
const fs = require('node:fs/promises')
const { chromium } = require(process.env.AF_PLAYWRIGHT || 'playwright-core')
const base = process.env.AF_URL || 'http://127.0.0.1:3003'
const url = (tab, extra = '') => base + '/administracja?modul=seo-centrum&sekcja=' + tab + extra

async function main() {
  assert.ok(process.env.AF_ADMIN_JSON, 'Use the isolated SEO browser fixture')
  const browser = await chromium.launch({
    executablePath: process.env.AF_CHROMIUM || '/usr/bin/chromium',
    args: ['--disable-dev-shm-usage', '--no-sandbox'],
  })
  try {
    const page = await browser.newPage()
    const errors = []
    page.on('pageerror', (error) => errors.push(error.message))
    const login = JSON.parse(await fs.readFile(process.env.AF_ADMIN_JSON, 'utf8'))
    await page.goto(url('strony'))
    assert.equal(await page.locator('[data-seo-editor]').count(), 0)
    await page.locator('input[name=email]').fill(login.email)
    await page.locator('input[name=password]').fill(login.password)
    await page.getByRole('button', { name: 'Zaloguj' }).click()
    const route = '/fundamenty-pod-ogrodzenia'
    await page.goto(url('strony', '&adres=' + encodeURIComponent(route)))
    const editor = page.locator('[data-seo-editor]')
    await editor.locator('[name=title]').fill('Korekta tytułu SEO w teście')
    await editor.locator('[name=heading]').fill('Nagłówek edytowany w panelu')
    await editor.locator('[name=description]').fill('Opis zweryfikowany automatycznym testem zapisu i przywracania.')
    await editor.locator('[name=body]').fill('Treść wysłana przez edytor. Weryfikacja wyświetlenia po zapisie.')
    await editor.locator('[name=related]').fill('/montaz-ogrodzen')
    await editor.locator('[name=related_label]').fill('Sprawdź zakres pomiaru')
    assert.match(await editor.locator('[data-preview-title]').innerText(), /Korekta tytułu SEO/)
    await editor.getByRole('button', { name: 'Zapisz treść i metadane' }).click()
    await page.getByRole('status').filter({ hasText: 'Zapisano zmiany' }).waitFor()
    await page.goto(base + route)
    assert.equal(await page.locator('main h1').innerText(), 'Nagłówek edytowany w panelu')
    assert.match(await page.title(), /Korekta tytułu SEO/)
    assert.equal(await page.getByRole('link', { name: 'Sprawdź zakres pomiaru' }).count(), 1)
    await page.goto(url('strony', '&adres=' + encodeURIComponent(route)))
    await editor.locator('[name=canonical]').fill('/montaz-ogrodzen')
    await editor.getByRole('button', { name: 'Zapisz treść i metadane' }).click()
    await page.getByRole('status').filter({ hasText: 'Zapisano zmiany' }).waitFor()
    await page.goto(base + route)
    assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'), 'https://autofence.pl/montaz-ogrodzen')
    await page.goto(url('strony', '&adres=' + encodeURIComponent(route)))
    await page.getByRole('row').filter({ hasText: 'Ustawienia strony' }).last().getByRole('button', { name: 'Przywróć wersję' }).click()
    await page.getByRole('status').filter({ hasText: 'Zapisano zmiany' }).waitFor()
    await page.goto(base + route)
    assert.doesNotMatch(await page.title(), /Korekta tytułu SEO/)
    assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'), 'https://autofence.pl' + route)
    await page.goto(url('przekierowania'))
    await page.locator('input[name=source]').fill('/dawna-usluga-testowa')
    await page.locator('select[name=target]').selectOption('/uslugi')
    await page.getByRole('button', { name: 'Zapisz przekierowanie 301' }).click()
    await page.getByRole('status').filter({ hasText: 'Zapisano zmiany' }).waitFor()
    const redirect = await page.request.get(base + '/dawna-usluga-testowa', { maxRedirects: 0 })
    assert.equal(redirect.status(), 301)
    assert.equal(redirect.headers().location, '/uslugi')
    await page.getByRole('row').filter({ hasText: '/dawna-usluga-testowa' }).getByRole('button', { name: 'Usuń regułę' }).click()
    assert.equal((await page.request.get(base + '/dawna-usluga-testowa?email=qa@example.test')).status(), 404)
    await page.goto(url('audyt'))
    assert.ok(await page.getByRole('cell', { name: '/dawna-usluga-testowa', exact: true }).count() ||
      await page.getByRole('rowheader', { name: '/dawna-usluga-testowa', exact: true }).count())
    assert.doesNotMatch(await page.locator('main').innerText(), /qa@example\.test/)
    await page.goto(url('search-console'))
    await page.locator('input[name=search_csv]').setInputFiles({
      name: 'search-console-fixture.csv',
      mimeType: 'text/csv',
      buffer: Buffer.from('Zapytania;Kliknięcia;Wyświetlenia;CTR;Pozycja\nZapytanie testowe;2;10;20%;8,5\n'),
    })
    await page.getByRole('button', { name: 'Importuj CSV' }).click()
    await page.getByRole('status').filter({ hasText: 'Zapisano zmiany' }).waitFor()
    assert.match(await page.getByRole('row').filter({ hasText: 'Zapytanie testowe' }).innerText(), /20%/)
    assert.deepEqual(errors, [])
    console.log('OK — panel, podgląd, zapis i historia treści, canonical, 301, 404 i import Search Console')
  } finally {
    await browser.close()
  }
}
main().catch((error) => { console.error(error); process.exitCode = 1 })
