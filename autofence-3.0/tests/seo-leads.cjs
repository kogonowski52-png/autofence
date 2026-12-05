const assert = require('node:assert/strict')
const fs = require('node:fs/promises')
const { chromium } = require(process.env.AF_PLAYWRIGHT || 'playwright-core')
const base = process.env.AF_URL || 'http://127.0.0.1:3003'
const analytics = base + '/administracja?modul=seo-centrum&sekcja=analityka'

async function waitForCalls(page, expected) {
  await page.waitForFunction((wanted) => {
    const rows = window.dataLayer || []
    return rows.some((row) => row[0] === 'event' && row[1] === wanted)
  }, expected)
}

async function main() {
  assert.ok(base.startsWith('http://127.0.0.1:') && process.env.AF_ADMIN_JSON, 'Use an isolated non-demo quote fixture')
  const browser = await chromium.launch({
    executablePath: process.env.AF_CHROMIUM || '/usr/bin/chromium',
    args: ['--disable-dev-shm-usage', '--no-sandbox'],
  })
  try {
    const context = await browser.newContext()
    const external = []
    await context.route('**/*', async (route) => {
      if (route.request().url().startsWith(base + '/')) return route.continue()
      external.push(route.request().url())
      await route.fulfill({ contentType: 'text/javascript', body: '/* analytics transport fixture */' })
    })
    const admin = await context.newPage()
    const login = JSON.parse(await fs.readFile(process.env.AF_ADMIN_JSON, 'utf8'))
    await admin.goto(analytics)
    await admin.locator('input[name=email]').fill(login.email)
    await admin.locator('input[name=password]').fill(login.password)
    await admin.getByRole('button', { name: 'Zaloguj' }).click()
    await admin.goto(analytics)
    await admin.locator('input[name=ga4]').fill('G-QASEO1008')
    await admin.locator('input[name=ads]').fill('AW-12345678901')
    await admin.locator('input[name=label]').fill('QA_ONLY_1008')
    await admin.getByRole('button', { name: 'Zapisz konfigurację Google' }).click()
    await admin.getByRole('status').filter({ hasText: 'Zapisano zmiany' }).waitFor()

    const page = await context.newPage()
    const source = 'qa_fixture_' + Date.now()
    await page.goto(base + '/ogrodzenia-panelowe?utm_source=' + source + '&utm_medium=cpc&utm_campaign=qa-only')
    assert.equal(external.length, 0)
    await page.getByRole('button', { name: 'Tylko niezbędne' }).click()
    assert.equal(external.length, 0)
    assert.equal(await page.evaluate(() => sessionStorage.getItem('autofence-entry-v1')), null)
    await page.locator('footer').getByRole('button', { name: 'Ustawienia plików cookie' }).click()
    await page.getByRole('checkbox', { name: 'Statystyka i źródła odwiedzin' }).check()
    await page.getByRole('button', { name: 'Zapisz wybór' }).click()
    await waitForCalls(page, 'page_view')
    await page.waitForFunction(() => !!document.querySelector('script[src*="googletagmanager.com"]'))
    assert.match(external[0], /googletagmanager\.com\/gtag\/js\?id=G-QASEO1008/)
    let events = await page.evaluate(() => JSON.stringify(window.dataLayer))
    assert.doesNotMatch(events, /utm_source|qa-only|AW-12345678901/)

    await page.locator('footer').getByRole('button', { name: 'Ustawienia plików cookie' }).click()
    await page.getByRole('checkbox', { name: 'Pomiar skuteczności reklam' }).check()
    await page.getByRole('button', { name: 'Zapisz wybór' }).click()
    await page.goto(base + '/wycena?typ=pomiar&miasto=lomza&usluga=ogrodzenia-panelowe')
    assert.equal(await page.locator('#quote-locality').inputValue(), 'Łomża')
    assert.ok(await page.locator('[name=af_attribution]').inputValue().then((json) => JSON.parse(json).utm_source === source))
    assert.equal(await page.locator('#quote-phone').getAttribute('required'), null)
    const token = await page.locator('#quote-form [name=csrf]').inputValue()
    await page.waitForTimeout(2100)
    const rejected = await page.request.post(base + '/wycena', {
      form: { csrf: token, lead_kind: 'pomiar', quote_source: 'measurement', full_name: 'Test Pomiaru',
        locality: 'Łomża', project_type: 'dom', email: 'niepoprawny', message: 'Test błędnego formularza', privacy: '1' },
      maxRedirects: 0,
    })
    assert.equal(rejected.status(), 422)
    assert.doesNotMatch(await rejected.text(), /data-confirmed-conversion|\"conversion\":\"[0-9a-f]{32}\"/)
    await page.locator('#quote-full_name').fill('Test Konwersji')
    await page.locator('#quote-email').fill('seo-conversion@example.test')
    await page.locator('#quote-message').fill('Zgłoszenie testowe do testu prywatności i zapisu w CRM.')
    await page.locator('#lead-length').fill('22')
    await page.locator('input[name=privacy]').check()
    await page.getByRole('button', { name: 'Wyślij zapytanie' }).click()
    await page.waitForURL(/wycena\?wyslano=1/)
    await page.getByRole('heading', { name: 'Zapytanie zostało zapisane' }).waitFor()
    const reference = await page.locator('.confirmation strong').innerText()
    await waitForCalls(page, 'generate_lead')
    await waitForCalls(page, 'conversion')
    events = await page.evaluate(() => JSON.stringify(window.dataLayer))
    assert.equal((events.match(/"1":"generate_lead"/g) || []).length, 1)
    assert.equal((events.match(/"1":"conversion"/g) || []).length, 1)
    assert.doesNotMatch(events, /Test Konwersji|example\.test|Zgłoszenie testowe|utm_source/)
    assert.ok(!events.includes(reference))
    const duplicate = await page.request.post(base + '/wycena', {
      form: { csrf: token, full_name: 'Test Konwersji', email: 'seo-conversion@example.test',
        locality: 'Łomża', project_type: 'dom', message: 'Ponowienie testowe tego samego formularza', privacy: '1' },
      maxRedirects: 0,
    })
    assert.equal(duplicate.status(), 403)
    await page.reload()
    assert.equal(await page.locator('.confirmation').count(), 0)
    assert.equal(await page.evaluate(() => window.dataLayer?.length || 0), 0)

    await admin.goto(analytics)
    assert.ok(await admin.getByRole('row').filter({ hasText: source }).count())
    await admin.goto(base + '/administracja?modul=zapytania&q=' + reference)
    const inquiryLink = admin.getByRole('link', { name: reference, exact: true })
    await inquiryLink.click()
    assert.match(await admin.locator('main').innerText(), /Zamówienie pomiaru/)
    assert.match(await admin.locator('main').innerText(), /\/ogrodzenia-panelowe/)
    assert.ok((await admin.locator('main').innerText()).includes(source))

    await page.goto(base + '/planer-ogrodzenia?projekt=missing')
    assert.equal(await page.locator('#af-analytics').count(), 0)
    await page.goto(base + '/wycena?typ=contact')
    assert.equal(await page.locator('#quote-locality').count(), 0)
    console.log('OK — zgody przed tagami, zapis pomiaru z UTM w CRM, odrzucony formularz, jedna konwersja i prywatne trasy')
  } finally {
    await browser.close()
  }
}
main().catch((error) => { console.error(error); process.exitCode = 1 })
