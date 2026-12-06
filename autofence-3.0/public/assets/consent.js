(() => {
    const configBlock = document.getElementById('af-analytics')
    const bar = document.querySelector('[data-consent-bar]')
    const dialog = document.getElementById('cookie-settings')
    if (!configBlock || !bar || !dialog) return

    const config = JSON.parse(configBlock.textContent)
    const form = dialog.querySelector('[data-cookie-form]')
    const key = 'autofence-consent-v1'
    const attributionKey = 'autofence-entry-v1'
    const consentLifetime = 180 * 86400000
    const empty = { analytics: false, marketing: false }
    let choice = null
    let loaded = false
    let pageSent = false
    const receiptEvents = new Set()

    function read(storage, name) {
        try { return JSON.parse(storage.getItem(name)) } catch { return null }
    }

    function write(storage, name, value) {
        try { storage.setItem(name, JSON.stringify(value)); return true } catch { return false }
    }

    function remove(storage, name) {
        try { storage.removeItem(name) } catch { /* browser storage may be unavailable */ }
    }

    const saved = read(localStorage, key)
    if (saved && Date.now() >= saved.at && Date.now() - saved.at < consentLifetime) {
        choice = { analytics: saved.analytics === true, marketing: saved.marketing === true }
    }
    const cleanPath = /^\/(?:[a-z0-9][a-z0-9._-]*(?:\/[a-z0-9][a-z0-9._-]*)*)?$/
    const protectedPath = /^\/(?:administracja|api|media|instalator|klient|oferta|reset-hasla|wycena|koszyk-wyceny|porownywarka|prywatnosc)(?:\/|$)/
    const trackable = config.scope === 'public' && cleanPath.test(config.path) && !protectedPath.test(config.path)
    const locationValue = config.origin + (trackable || config.path === '/kontakt' ? config.path : '/wycena')
    const parameters = { page_location: locationValue, page_referrer: '' }

    function attribution() {
        const input = document.querySelector('input[name=af_attribution]')
        for (const path of ['/wycena','/kontakt']) {
            const cookie = 'AFMeasure=' + (choice?.analytics ? '1' : '') + '; Path=' + path + '; SameSite=Lax; Max-Age=' + (choice?.analytics ? consentLifetime / 1000 : 0)
            document.cookie = cookie + (location.protocol === 'https:' ? '; Secure' : '')
        }
        if (!choice?.analytics) {
            remove(sessionStorage, attributionKey)
            if (input) input.value = ''
            return
        }
        let entry = read(sessionStorage, attributionKey)
        if (!entry && trackable) {
            const query = new URLSearchParams(location.search)
            entry = { entry: config.path }
            for (const field of ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'utm_id']) {
                const value = query.get(field)
                if (value && /^[a-z0-9][a-z0-9._-]{0,89}$/i.test(value)) entry[field] = value
            }
            write(sessionStorage, attributionKey, entry)
        }
        if (input && entry) input.value = JSON.stringify(entry)
    }

    function gtag() { window.dataLayer.push(arguments) }

    const tags = config.tags || {}
    const anyTags = tags.ga4 || tags.ads || tags.gtm
    if (anyTags) {
        window.dataLayer = window.dataLayer || []
        window.gtag = gtag
        gtag('consent', 'default', {
            analytics_storage: 'denied', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied',
        })
        gtag('set', 'ads_data_redaction', true)
        gtag('set', 'url_passthrough', false)
        gtag('set', parameters)
    }

    function canUseContainer() {
        return tags.gtm && choice?.analytics && choice?.marketing
    }

    function tagEvent(name, eventParameters = {}) {
        if (canUseContainer()) {
            window.dataLayer.push({ event: name, ...parameters, ...eventParameters })
        } else if (choice?.analytics && tags.ga4 && loaded) {
            gtag('event', name, { send_to: tags.ga4, ...parameters, ...eventParameters })
        }
    }

    function conversion() {
        if (!/^[0-9a-f]{32}$/.test(config.conversion || '') || !loaded) return
        const sendOnce = (destination, send) => {
            const sessionKey = 'af-receipt-' + destination + '-' + config.conversion
            if (receiptEvents.has(destination) || read(sessionStorage, sessionKey)) return
            receiptEvents.add(destination)
            write(sessionStorage, sessionKey, true)
            send()
        }
        if (config.measurement) sendOnce('measurement', () => tagEvent('request_measurement'))
        if (canUseContainer()) {
            sendOnce('gtm', () => tagEvent('generate_lead', { transaction_id: config.conversion }))
        } else {
            if (choice?.analytics && tags.ga4) sendOnce('ga4', () => tagEvent('generate_lead'))
            if (choice?.marketing && tags.ads && tags.label) {
                sendOnce('ads', () => gtag('event', 'conversion', {
                    send_to: tags.ads + '/' + tags.label, transaction_id: config.conversion, ...parameters,
                }))
            }
        }
    }

    function enableTags() {
        if (!anyTags) return
        const settings = choice || empty
        gtag('consent', 'update', {
            analytics_storage: settings.analytics ? 'granted' : 'denied',
            ad_storage: settings.marketing ? 'granted' : 'denied',
            ad_user_data: settings.marketing ? 'granted' : 'denied',
            ad_personalization: 'denied',
        })
        const directId = settings.analytics && tags.ga4 ? tags.ga4 : (settings.marketing ? tags.ads : '')
        if (!loaded && (canUseContainer() || directId)) {
            loaded = true
            const script = document.createElement('script')
            script.async = true
            if (canUseContainer()) {
                window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' })
                script.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(tags.gtm)
            } else {
                gtag('js', new Date())
                script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(directId)
            }
            document.head.append(script)
        }
        if (loaded && !tags.gtm) {
            if (settings.analytics && tags.ga4) gtag('config', tags.ga4, {
                ...parameters, send_page_view: false, allow_google_signals: false, allow_ad_personalization_signals: false,
            })
            if (settings.marketing && tags.ads) gtag('config', tags.ads, {
                ...parameters, send_page_view: false, allow_ad_personalization_signals: false,
            })
        }
        if (trackable && !pageSent && loaded && (canUseContainer() || (settings.analytics && tags.ga4))) {
            pageSent = true
            tagEvent('page_view')
            if (/^[A-Za-z0-9-]{1,65}$/.test(config.product || '')) tagEvent('view_item', { items: [{ item_id: config.product }] })
        }
        conversion()
    }

    function apply(next) {
        const previous = choice || empty
        choice = next
        const stored = write(localStorage, key, { ...choice, at: Date.now() })
        bar.hidden = true
        attribution()
        enableTags()
        if (loaded && stored && (previous.analytics && !choice.analytics || previous.marketing && !choice.marketing)) location.reload()
    }

    bar.hidden = choice !== null
    attribution()
    enableTags()

    document.querySelectorAll('[data-cookie-settings]').forEach((button) => {
        button.addEventListener('click', () => {
            form.elements.analytics.checked = !!choice?.analytics
            form.elements.marketing.checked = !!choice?.marketing
            dialog.showModal()
        })
    })
    document.querySelectorAll('[data-cookie-choice]').forEach((button) => {
        button.addEventListener('click', () => {
            const all = button.dataset.cookieChoice === 'all'
            apply({ analytics: all, marketing: all })
        })
    })
    dialog.querySelector('[data-cookie-close]').addEventListener('click', () => dialog.close())
    form.addEventListener('submit', (event) => {
        event.preventDefault()
        dialog.close()
        apply({ analytics: form.elements.analytics.checked, marketing: form.elements.marketing.checked })
    })
    document.querySelector('#quote-form')?.addEventListener('submit', attribution)
    if (!trackable) return

    function start(selector, eventName) {
        const tool = document.querySelector(selector)
        if (!tool) return
        let started = false
        const sendStart = () => {
            if (started || !loaded || !choice?.analytics) return
            started = true
            tagEvent(eventName)
        }
        tool.addEventListener('pointerdown', sendStart)
        tool.addEventListener('keydown', sendStart)
    }
    start('#fence-configurator', 'configurator_start')
    start('#property-planner', 'planner_start')

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]')
        const href = link?.getAttribute('href') || ''
        if (event.target.closest('[data-contact-widget]')) tagEvent('click_contact_widget')
        if (href.startsWith('tel:')) tagEvent('click_phone')
        if (href.startsWith('mailto:')) tagEvent('click_email')
        if (/^\/(?:wycena|kontakt)(?:[?#]|$)/.test(href)) tagEvent('click_contact')
        if (document.body.classList.contains('page-article') && link?.closest('.article-content') &&
            /^\/[a-z0-9-]+$/.test(href) && link.dataset.guideService !== undefined) tagEvent('guide_to_service')
        if (event.target.closest('#configuration-transfer, #planner-transfer')) tagEvent('configuration_complete')
    })
    document.addEventListener('af-cart-added', () => tagEvent('add_to_quote_cart'))
    document.addEventListener('af-pdf-download', () => tagEvent('download_pdf'))
})()
