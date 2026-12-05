const { chromium } = require(process.env.AF_PLAYWRIGHT || 'playwright-core')
const fs = require('node:fs/promises')

const origin = process.env.AF_URL || 'http://127.0.0.1:3000'
const paths = (process.env.AF_PERFORMANCE_PATHS || '/,/konfigurator,/planer-ogrodzenia,/katalog').split(',')
const repeat = Number(process.env.AF_PERFORMANCE_RUNS || 3)
const network = { latency: 70, downloadThroughput: 200000, uploadThroughput: 93750 }

function median(numbers) {
  const values = numbers.filter(Number.isFinite).sort((a, b) => a - b)
  return values.length ? values[Math.floor(values.length / 2)] : null
}

async function measure(browser, path) {
  const context = await browser.newContext({
    viewport: { width: 390, height: 844 },
    deviceScaleFactor: 2,
    isMobile: true,
    hasTouch: true,
    reducedMotion: 'reduce',
  })
  try {
    const page = await context.newPage()
    const cdp = await context.newCDPSession(page)
    await cdp.send('Network.enable')
    await cdp.send('Network.setCacheDisabled', { cacheDisabled: true })
    await cdp.send('Network.emulateNetworkConditions', { offline: false, ...network })
    await cdp.send('Emulation.setCPUThrottlingRate', { rate: 4 })
    await page.addInitScript(() => {
      const result = window.afPerformance = { lcpMs: null, cls: 0, interactionMs: null }
      let first = -10000
      let last = -10000
      let cluster = 0
      new PerformanceObserver((list) => {
        for (const entry of list.getEntries()) result.lcpMs = entry.startTime
      }).observe({ type: 'largest-contentful-paint', buffered: true })
      new PerformanceObserver((list) => {
        for (const entry of list.getEntries()) {
          if (entry.hadRecentInput) continue
          if (entry.startTime - last > 1000 || entry.startTime - first > 5000) {
            first = entry.startTime
            cluster = 0
          }
          cluster += entry.value
          last = entry.startTime
          result.cls = Math.max(result.cls, cluster)
        }
      }).observe({ type: 'layout-shift', buffered: true })
      new PerformanceObserver((list) => {
        for (const entry of list.getEntries()) {
          if (entry.interactionId || entry.entryType === 'first-input') {
            result.interactionMs = Math.max(result.interactionMs || 0, entry.duration)
          }
        }
      }).observe({ type: 'event', buffered: true, durationThreshold: 16 })
      new PerformanceObserver((list) => {
        for (const entry of list.getEntries()) {
          result.interactionMs = Math.max(result.interactionMs || 0, entry.duration)
        }
      }).observe({ type: 'first-input', buffered: true })
    })
    const response = await page.goto(origin + path, { waitUntil: 'load', timeout: 45000 })
    await page.waitForTimeout(500)
    await page.locator('.mobile-toggle').tap()
    await page.waitForTimeout(300)
    const result = await page.evaluate(() => {
      const resources = performance.getEntriesByType('resource')
      const navigation = performance.getEntriesByType('navigation')[0]
      return {
        ...window.afPerformance,
        resources: resources.length,
        transferBytes: navigation.transferSize + resources.reduce((sum, resource) => sum + resource.transferSize, 0),
        ttfbMs: navigation.responseStart,
      }
    })
    return { status: response.status(), ...result }
  } finally {
    await context.close()
  }
}

async function main() {
  const browser = await chromium.launch({
    executablePath: process.env.AF_CHROMIUM || '/usr/bin/chromium',
    args: ['--disable-dev-shm-usage', '--no-sandbox'],
  })
  const results = {}
  try {
    for (const path of paths) {
      const runs = []
      for (let run = 0; run < repeat; run++) runs.push(await measure(browser, path))
      const columns = ['lcpMs', 'cls', 'interactionMs', 'resources', 'transferBytes', 'ttfbMs']
      results[path] = { runs, median: Object.fromEntries(columns.map((key) => [key, median(runs.map((run) => run[key]))])) }
    }
    const report = JSON.stringify({ browser: browser.version(), origin, mobile: '390×844, DPR 2, CPU 4×', network, repeat, results }, null, 2) + '\n'
    if (process.env.AF_PERFORMANCE_REPORT) await fs.writeFile(process.env.AF_PERFORMANCE_REPORT, report)
    process.stdout.write(report)
  } finally {
    await browser.close()
  }
}
main().catch((error) => { process.stderr.write(error.stack + '\n'); process.exitCode = 1 })
