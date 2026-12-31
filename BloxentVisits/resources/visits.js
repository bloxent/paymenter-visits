/* Bloxent Visits by zrzur.com: counts pages without a cookie, asks before anything of others is loaded. */
(() => {
    if (window.bxVisits) return;
    const cookie = 'bxv_ok', doc = document, win = window;
    let is = null, path = null, opened = 0, seen = 0, since = 0, before = doc.referrer, first = true;
    const loaded = new Map();
    const read = () => { try { return JSON.parse(doc.getElementById('bxv-is').textContent); } catch { return null; } };
    const post = (url, body) => {
        const text = JSON.stringify(body);
        try { if (navigator.sendBeacon?.(url, new Blob([text], { type: 'text/plain' }))) return; } catch {}
        fetch(url, { method: 'POST', body: text, keepalive: true }).catch(() => {});
    };

    /* How long a page is really looked at: only while it can be seen. */
    const pause = () => { if (since) { seen += Date.now() - since; since = 0; } };
    const time = () => { pause(); if (path !== null && seen > 999) post('/bxv/hello', { p: path, s: Math.round(seen / 1000) }); };
    doc.addEventListener('visibilitychange', () => { if (doc.visibilityState === 'hidden') time(); else since = Date.now(); });
    win.addEventListener('pagehide', time);

    const count = () => {
        const [entry] = performance.getEntriesByType?.('navigation') ?? [];
        if (!is.count || navigator.webdriver || (first && entry?.responseStatus >= 400)) { path = null; return; }
        path = is.page;
        const says = { p: location.pathname, l: navigator.language, z: Intl.DateTimeFormat().resolvedOptions().timeZone };
        if (first) {
            const ask = new URLSearchParams(location.search), u = {};
            for (const key of ['source', 'medium', 'campaign']) if (ask.get('utm_' + key)) u[key] = ask.get('utm_' + key);
            if (!u.source && ask.get('ref')) u.source = ask.get('ref');
            for (const key of ['gclid', 'gbraid', 'wbraid', 'msclkid', 'ttclid']) if (ask.has(key)) u.click = key;
            Object.assign(says, { r: before, u });
        }
        post('/bxv/hello', says);
    };

    /* What somebody allowed. */
    const said = () => {
        const [, id, asked, groups] = doc.cookie.match(new RegExp('(?:^|; )' + cookie + '=([a-z0-9]{20})\\.([0-9a-f]{8})\\.([a-z-]*)')) ?? [];
        return id ? { id, asked, groups: groups.split('-').filter(Boolean) } : null;
    };
    const may = (group) => { const now = said(); return group === '' || (now !== null && now.asked === is.ask && now.groups.includes(group)); };
    const say = (groups) => {
        const old = said(), id = old?.id ?? [...crypto.getRandomValues(new Uint8Array(20))].map((n) => (n % 36).toString(36)).join('');
        doc.cookie = `${cookie}=${id}.${is.ask}.${groups.join('-')}; path=/; max-age=${(is.keep ?? 365) * 86400}; samesite=lax${location.protocol === 'https:' ? '; secure' : ''}`;
        post('/bxv/say', { id, groups });
        close();
        if (old?.groups.some((one) => !groups.includes(one))) {
            /* Taken back: what was loaded leaves with its cookies. */
            const names = doc.cookie.split('; ').map((one) => one.split('=')[0]).filter((one) => /^(_ga|_gid|_gat|_gcl|_pk_|_cl|_uet|_fbp|_fbc|_tt|__gads|__gpi|mtm_)/.test(one));
            const parts = location.hostname.split('.');
            for (const name of names) for (let i = -1; i < parts.length - 1; i++) doc.cookie = `${name}=; path=/; max-age=0${i < 0 ? '' : '; domain=.' + parts.slice(i).join('.')}`;
            location.reload();
            return;
        }
        tags();
        doc.dispatchEvent(new CustomEvent('bxv:said', { detail: groups }));
    };

    /* The question. */
    let box = null, focus = null;
    const close = () => { box?.remove(); box = null; focus?.focus?.(); focus = null; };
    const ask = (more) => {
        const from = doc.getElementById('bxv-ask');
        if (!from || !is.ask) return;
        close();
        focus = more ? doc.activeElement : null;
        box = from.content.firstElementChild.cloneNode(true);
        const now = said(), on = (group) => box.querySelector(`input[value="${group}"]`);
        now?.groups.forEach((group) => { if (on(group)) on(group).checked = true; });
        const open = () => { box.querySelector('[data-bxv-more]').hidden = false; box.querySelector('[data-bxv=choose]').hidden = true; box.querySelector('[data-bxv=save]').hidden = false; };
        box.addEventListener('click', (event) => {
            const what = event.target.closest('[data-bxv]')?.dataset.bxv;
            const all = [...box.querySelectorAll('input[value]')];
            if (what === 'all') say(all.map((one) => one.value));
            if (what === 'none') say([]);
            if (what === 'save') say(all.filter((one) => one.checked).map((one) => one.value));
            if (what === 'choose') { open(); all[0]?.focus(); }
        });
        box.addEventListener('keydown', (event) => { if (event.key === 'Escape' && now) close(); });
        if (more) open();
        doc.body.append(box);
        if (more) box.querySelector('input[value]')?.focus();
    };
    doc.addEventListener('click', (event) => { if (event.target.closest('[data-bxv-open]')) { event.preventDefault(); ask(true); } });

    /* Services of others. */
    const script = (src, more = {}) => { const one = doc.createElement('script'); one.async = true; one.src = src; for (const [key, to] of Object.entries(more)) key === 'onload' ? one.onload = to : one.setAttribute(key, to); doc.head.append(one); };
    const layer = () => win.dataLayer = win.dataLayer || [];
    const gtag = function () { layer().push(arguments); };
    const google = (id) => {
        if (!win.gtag) {
            win.gtag = gtag;
            const no = { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied' };
            gtag('consent', 'default', no);
            gtag('js', new Date());
        }
        rights();
        if (!google.on && !id.startsWith('GTM')) { google.on = true; script('https://www.googletagmanager.com/gtag/js?id=' + id); }
    };
    const rights = () => {
        if (!win.gtag) return;
        const free = (names) => is.tags.some((one) => names.includes(one.n) && one.g === ''), numbers = may('numbers') || free(['ga4', 'gtm']) ? 'granted' : 'denied', ads = may('ads') || free(['gads', 'adsense']) ? 'granted' : 'denied';
        gtag('consent', 'update', { ad_storage: ads, ad_user_data: ads, ad_personalization: ads, analytics_storage: numbers });
    };
    const lines = (one) => one.items.map((i) => ({ item_id: i.id, item_name: i.name, price: i.price, quantity: i.count }));
    const queue = (name, src, to = {}) => { win[name] = win[name] || function () { (win[name].q = win[name].q || []).push(arguments); }; script(src, to); };
    const shop = { product: 'view_item', cart: 'begin_checkout', order: 'purchase', joined: 'sign_up' };
    const goods = (one) => one.is === 'product' ? { currency: one.currency, value: one.price, items: [{ item_id: one.id, item_name: one.name, price: one.price, quantity: 1 }] } : one.is === 'order' ? { transaction_id: one.id, currency: one.currency, value: one.value, items: lines(one) } : {};
    const all = {
        ga4: { start: (d) => { google(d.id); gtag('config', d.id, { send_page_view: false }); }, page: (d) => gtag('event', 'page_view', { send_to: d.id, page_location: location.origin + is.page, page_title: doc.title }), tell: (d, one) => gtag('event', shop[one.is], { send_to: d.id, ...goods(one) }) },
        gads: { start: (d) => { google(d.id); gtag('config', d.id); }, tell: (d, one) => { if (one.is === 'order' && d.label) gtag('event', 'conversion', { send_to: d.id + '/' + d.label, value: one.value, currency: one.currency, transaction_id: one.id }); } },
        gtm: { start: (d) => { google(d.id); layer().push({ 'gtm.start': Date.now(), event: 'gtm.js' }); script('https://www.googletagmanager.com/gtm.js?id=' + d.id); }, page: () => layer().push({ event: 'bx_page', page: is.page }), tell: (d, one) => { layer().push({ ecommerce: null }); layer().push({ event: shop[one.is], ecommerce: goods(one) }); } },
        matomo: {
            start: (d, group) => { const q = win._paq = win._paq || [], at = d.url.replace(/\/+$/, ''); if (group === '') q.push(['disableCookies']); q.push(['setTrackerUrl', at + '/matomo.php'], ['setSiteId', d.site], ['enableLinkTracking']); script(at + '/matomo.js'); },
            page: () => win._paq.push(['setCustomUrl', location.origin + is.page], ['setDocumentTitle', doc.title], ['trackPageView']),
            tell: (d, one) => { if (one.is === 'order') { one.items.forEach((i) => win._paq.push(['addEcommerceItem', i.id, i.name, '', i.price, i.count])); win._paq.push(['trackEcommerceOrder', one.id, one.value]); } },
        },
        plausible: { start: (d) => queue('plausible', d.url, { 'data-domain': d.domain }), tell: (d, one) => { if (one.is === 'order') win.plausible('Purchase', { revenue: { amount: one.value, currency: one.currency } }); if (one.is === 'joined') win.plausible('Signup'); } },
        umami: { start: (d) => script(d.url, { 'data-website-id': d.id }), tell: (d, one) => { const go = (n = 0) => win.umami ? win.umami.track(shop[one.is], one.is === 'order' ? { revenue: one.value, currency: one.currency } : {}) : n < 20 && setTimeout(go, 500, n + 1); if (one.is === 'order' || one.is === 'joined') go(); } },
        clarity: { start: (d) => { queue('clarity', 'https://www.clarity.ms/tag/' + d.id); win.clarity('consent'); }, tell: (d, one) => win.clarity('event', shop[one.is]) },
        adsense: { start: (d) => script('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' + d.id, { crossorigin: 'anonymous' }) },
        bing: { start: (d) => { win.uetq = win.uetq || []; script('https://bat.bing.com/bat.js', { onload: () => { win.uetq = new win.UET({ ti: d.id, enableAutoSpaTracking: true, q: win.uetq }); win.uetq.push('pageLoad'); } }); }, tell: (d, one) => { if (one.is === 'order') win.uetq.push('event', 'purchase', { revenue_value: one.value, currency: one.currency }); } },
        pixel: {
            start: (d) => { if (!win.fbq) { const f = win.fbq = function () { f.callMethod ? f.callMethod.apply(f, arguments) : f.queue.push(arguments); }; win._fbq = f; f.push = f; f.loaded = true; f.version = '2.0'; f.queue = []; script('https://connect.facebook.net/en_US/fbevents.js'); } win.fbq('init', d.id); },
            page: () => win.fbq('track', 'PageView'),
            tell: (d, one) => { const name = { product: 'ViewContent', cart: 'InitiateCheckout', order: 'Purchase', joined: 'CompleteRegistration' }[one.is], to = { value: one.value ?? one.price, currency: one.currency, content_type: 'product', content_ids: one.is === 'product' ? [one.id] : one.items?.map((i) => i.id) }; win.fbq('track', name, one.currency ? to : {}, one.is === 'order' ? { eventID: 'order-' + one.id } : undefined); },
        },
        tiktok: {
            start: (d) => { const t = win.ttq = win.ttq || []; win.TiktokAnalyticsObject = 'ttq'; if (!t.load) { t._i = {}; t._t = {}; t._o = {}; for (const one of ['page', 'track', 'identify', 'enableCookie', 'disableCookie']) t[one] = (...of) => t.push([one, ...of]); t.load = true; const at = 'https://analytics.tiktok.com/i18n/pixel/events.js'; t._i[d.id] = []; t._i[d.id]._u = at; t._t[d.id] = Date.now(); t._o[d.id] = {}; script(at + '?sdkid=' + d.id + '&lib=ttq'); } },
            page: () => win.ttq.page(),
            tell: (d, one) => win.ttq.track({ product: 'ViewContent', cart: 'InitiateCheckout', order: 'Purchase', joined: 'CompleteRegistration' }[one.is], one.currency ? { value: one.value ?? one.price, currency: one.currency, contents: (one.items ?? [one]).map((i) => ({ content_id: i.id, content_name: i.name, content_type: 'product', price: i.price, quantity: i.count ?? 1 })) } : {}),
        },
        own: { start: (d) => doc.head.append(doc.createRange().createContextualFragment(d.code)) },
    };
    const each = (what, ...of) => loaded.forEach(([tag, kind]) => { try { kind[what]?.(tag.d, ...of); } catch (error) { console.warn('Visits:', tag.n, error); } });
    const events = () => {
        if (is.at) each('tell', is.at);
        if (is.news && loaded.size) {
            is.news = false;
            fetch('/bxv/news', { method: 'POST', headers: { 'X-CSRF-TOKEN': doc.querySelector('meta[name=csrf-token]')?.content ?? '', Accept: 'application/json' } }).then((r) => r.ok ? r.json() : []).then((many) => many.forEach((one) => each('tell', one))).catch(() => {});
        }
    };
    const tags = () => {
        if (is.hush) return;
        const old = loaded.size;
        is.tags.forEach((tag, i) => {
            const key = tag.n + tag.g + (tag.n === 'own' ? tag.d.code.length : i);
            if (loaded.has(key) || !may(tag.g)) return;
            loaded.set(key, [tag, all[tag.n]]);
            try { all[tag.n].start(tag.d, tag.g); all[tag.n].page?.(tag.d); } catch (error) { console.warn('Visits:', tag.n, error); }
        });
        rights();
        if (loaded.size > old) events();
    };

    /* A link to change one's mind, on every page. */
    const link = () => {
        const from = doc.getElementById('bxv-link'), to = doc.querySelector('footer');
        if (from && !doc.querySelector('[data-bxv-foot]')) (to ?? doc.body).append(from.content.cloneNode(true));
    };
    const open = () => {
        const now = read();
        if (!now || (is && location.href === opened)) return;
        if (is) { time(); }
        seen = 0; since = doc.visibilityState === 'hidden' ? 0 : Date.now(); opened = location.href;
        is = now;
        count();
        const old = loaded.size > 0;
        if (old && !is.hush) { each('page'); events(); }
        tags();
        link();
        if (is.ask && !is.hush && said()?.asked !== is.ask) { if (!box?.isConnected) ask(false); } else if (box && !box.isConnected) box = null;
        first = false;
    };
    win.bxVisits = { may: (group) => is !== null && may(group), ask: () => ask(true) };
    doc.addEventListener('livewire:navigated', open);
    doc.readyState === 'loading' ? doc.addEventListener('DOMContentLoaded', open) : open();
})();
