import globeLand from './globe-land.js';

document.documentElement.classList.add('js');

// Versioned key prevents an old showcase cart from resurfacing after the
// network was switched to an empty, pre-launch catalog.
const CART_KEY = 'krai-network-cart-v2';
const FAVORITES_KEY = 'krai-network-favorites';
const COOKIE_CONSENT_KEY = 'krai-cookie-consent-v2';
const ANALYTICS_ID = document.body?.dataset.analyticsId || '';
let analyticsLoaded = false;
const THEME = ((document.body?.dataset?.page || '').startsWith('admin')
  ? { grid: '#e9f0f8', label: '#7182a3', barIdle: '#bcd6ff', tipBg: '#fff', blue: '#176df5', tipStroke: 'rgba(16,34,74,.28)' }
  : { grid: 'rgba(143,171,224,.14)', label: '#8ca0c4', barIdle: 'rgba(77,141,255,.32)', tipBg: '#16233d', blue: '#4d8dff', tipStroke: 'rgba(2,8,20,.55)' });
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
const uiText = (uk, en) => document.documentElement.lang === 'en' ? en : uk;

function showToast(message) {
    const toast = $('[data-toast]');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('is-visible');
    window.clearTimeout(showToast.timer);
    showToast.timer = window.setTimeout(() => toast.classList.remove('is-visible'), 3200);
}

function updateAnalyticsConsent(granted) {
    if (typeof window.gtag !== 'function') return;
    window.gtag('consent', 'update', {
        analytics_storage: granted ? 'granted' : 'denied',
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
    });
}

function loadAnalytics() {
    if (analyticsLoaded || !ANALYTICS_ID) return;
    analyticsLoaded = true;
    window.dataLayer = window.dataLayer || [];
    window.gtag = function gtag() { window.dataLayer.push(arguments); };
    window.gtag('consent', 'default', {
        analytics_storage: 'denied',
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
        wait_for_update: 500,
    });
    const script = document.createElement('script');
    script.async = true;
    script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(ANALYTICS_ID)}`;
    script.addEventListener('load', () => {
        window.gtag('js', new Date());
        updateAnalyticsConsent(true);
        window.gtag('config', ANALYTICS_ID, { send_page_view: true });
    });
    script.addEventListener('error', () => { analyticsLoaded = false; });
    document.head.appendChild(script);
}

function initCookieConsent() {
    const banner = $('[data-cookie-consent]');
    if (!banner) return;
    const readConsent = () => {
        try { return JSON.parse(window.localStorage.getItem(COOKIE_CONSENT_KEY) || 'null'); } catch { return null; }
    };
    const hide = () => {
        banner.hidden = true;
        banner.setAttribute('aria-hidden', 'true');
    };
    const save = (choice) => {
        try {
            window.localStorage.setItem(COOKIE_CONSENT_KEY, JSON.stringify({ version: 2, choice, savedAt: new Date().toISOString() }));
        } catch { /* The necessary site flow still works when storage is unavailable. */ }
        if (choice === 'all') loadAnalytics();
        else updateAnalyticsConsent(false);
        hide();
    };
    const show = () => {
        banner.hidden = false;
        banner.setAttribute('aria-hidden', 'false');
    };
    const consent = readConsent();
    if (consent?.choice === 'all') { hide(); loadAnalytics(); }
    else if (consent?.choice === 'necessary') { hide(); updateAnalyticsConsent(false); }
    else window.setTimeout(show, 1100);
    $('[data-cookie-accept]', banner)?.addEventListener('click', () => save('all'));
    $('[data-cookie-necessary]', banner)?.addEventListener('click', () => save('necessary'));
    $$('[data-cookie-settings]').forEach((button) => button.addEventListener('click', () => {
        try { window.localStorage.removeItem(COOKIE_CONSENT_KEY); } catch { /* no-op */ }
        show();
        banner.querySelector('[data-cookie-accept]')?.focus();
    }));
}

function initMenu() {
    const toggles = $$('[data-menu-toggle]');
    if (!toggles.length) return;
    const controllers = [];

    toggles.forEach((toggle) => {
        const menuId = toggle.getAttribute('aria-controls');
        const menu = menuId ? document.getElementById(menuId) : null;
        if (!menu || !menu.matches('[data-menu]')) return;
        const overlay = menu.classList.contains('menu-overlay');
        const initiallyHidden = menu.hidden;
        if (!menu.hasAttribute('tabindex')) menu.setAttribute('tabindex', '-1');
        let returnFocus = toggle;
        const isOpen = () => toggle.getAttribute('aria-expanded') === 'true';
        const focusables = () => $$('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])', menu)
            .filter((element) => !element.hidden && element.getAttribute('aria-hidden') !== 'true' && element.getClientRects().length > 0);
        const setLabel = (open) => {
            const label = toggle.querySelector('.menu-toggle__label');
            const text = open
                ? (document.documentElement.lang === 'en' ? 'Close' : 'Закрити')
                : (document.documentElement.lang === 'en' ? 'Menu' : 'Меню');
            if (label) label.textContent = text;
            toggle.setAttribute('aria-label', text);
        };
        const open = () => {
            menu.hidden = false;
            menu.setAttribute('aria-hidden', 'false');
            menu.classList.add('is-open');
            toggle.setAttribute('aria-expanded', 'true');
            returnFocus = toggle;
            setLabel(true);
            if (overlay) {
                document.documentElement.classList.add('is-menu-open');
                document.body.classList.add('is-menu-open');
            }
            requestAnimationFrame(() => (focusables()[0] || menu).focus({ preventScroll: true }));
        };
        const close = (restoreFocus = false) => {
            menu.classList.remove('is-open');
            menu.setAttribute('aria-hidden', 'true');
            toggle.setAttribute('aria-expanded', 'false');
            setLabel(false);
            if (initiallyHidden) menu.hidden = true;
            if (overlay) {
                document.documentElement.classList.remove('is-menu-open');
                document.body.classList.remove('is-menu-open');
            }
            if (restoreFocus) returnFocus.focus({ preventScroll: true });
        };

        toggle.setAttribute('aria-expanded', 'false');
        setLabel(false);
        const mobileMenuQuery = window.matchMedia('(max-width: 760px)');
        if (overlay || mobileMenuQuery.matches) menu.setAttribute('aria-hidden', 'true');
        if (!overlay) {
            const syncResponsiveMenu = () => {
                if (!isOpen()) menu.setAttribute('aria-hidden', String(mobileMenuQuery.matches));
            };
            mobileMenuQuery.addEventListener?.('change', syncResponsiveMenu);
        }
        toggle.addEventListener('click', () => { isOpen() ? close(true) : open(); });
        menu.addEventListener('click', (event) => {
            if (event.target === menu || event.target.closest('a[href]')) close(false);
        });
        controllers.push({ toggle, menu, overlay, isOpen, open, close, focusables });
    });

    document.addEventListener('click', (event) => {
        controllers.forEach((controller) => {
            if (controller.isOpen() && !controller.menu.contains(event.target) && !controller.toggle.contains(event.target)) controller.close(false);
        });
    });
    document.addEventListener('keydown', (event) => {
        const controller = controllers.find((item) => item.isOpen());
        if (!controller) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            controller.close(true);
            return;
        }
        if (event.key !== 'Tab') return;
        const items = controller.focusables();
        if (!items.length) {
            event.preventDefault();
            controller.menu.focus({ preventScroll: true });
            return;
        }
        const first = items[0];
        const last = items[items.length - 1];
        if (event.shiftKey && (document.activeElement === first || !controller.menu.contains(document.activeElement))) {
            event.preventDefault();
            last.focus({ preventScroll: true });
        } else if (!event.shiftKey && (document.activeElement === last || !controller.menu.contains(document.activeElement))) {
            event.preventDefault();
            first.focus({ preventScroll: true });
        }
    });
}

function initMotion() {
    const elements = $$('[data-reveal]');
    if (!elements.length) return;
    if (reducedMotion || !('IntersectionObserver' in window)) { elements.forEach((element) => element.classList.add('is-visible')); return; }
    const observer = new IntersectionObserver((entries, currentObserver) => {
        const visible = entries.filter((entry) => entry.isIntersecting).map((entry) => entry.target);
        if (!visible.length) return;
        visible.forEach((element) => element.classList.add('is-visible'));
          visible.forEach((element, index) => { element.style.transitionDelay = (index % 6) * 45 + 'ms'; });
        visible.forEach((element) => currentObserver.unobserve(element));
    }, { rootMargin: '0px 0px 320px', threshold: .08 });
    elements.forEach((element) => observer.observe(element));
}

function initCopy() {
    $$('[data-copy]').forEach((button) => button.addEventListener('click', async () => {
        const value = button.dataset.copy || '';
        try {
            await navigator.clipboard.writeText(value);
        } catch {
            const helper = document.createElement('textarea');
            helper.value = value;
            helper.style.position = 'fixed';
            helper.style.opacity = '0';
            document.body.appendChild(helper);
            helper.select();
            document.execCommand('copy');
            helper.remove();
        }
        showToast(button.dataset.copyLabel || 'Скопійовано');
    }));
}

function readFavorites() {
    try {
        const favorites = JSON.parse(localStorage.getItem(FAVORITES_KEY) || '[]');
        return Array.isArray(favorites) ? favorites.filter((value) => typeof value === 'string') : [];
    } catch { return []; }
}

function initFavorites() {
    const favorites = new Set(readFavorites());
    $$('[data-favorite]').forEach((button) => {
        const key = button.dataset.favoriteKey || button.closest('[data-server-card]')?.dataset.slug || button.closest('[data-product-card]')?.dataset.key || '';
        if (key && favorites.has(key)) button.classList.add('is-favorite');
        button.setAttribute('aria-pressed', String(button.classList.contains('is-favorite')));
        button.addEventListener('click', () => {
            if (!key) return;
            const active = !favorites.has(key);
            if (active) favorites.add(key); else favorites.delete(key);
            localStorage.setItem(FAVORITES_KEY, JSON.stringify([...favorites]));
            button.classList.toggle('is-favorite', active);
            button.setAttribute('aria-pressed', String(active));
            button.setAttribute('aria-label', active ? (button.dataset.favoriteLabelRemove || uiText('Видалити з улюблених', 'Remove from favorites')) : (button.dataset.favoriteLabelAdd || uiText('Додати до улюблених', 'Add to favorites')));
            showToast(active ? uiText('Додано до улюблених', 'Added to favorites') : uiText('Видалено з улюблених', 'Removed from favorites'));
        });
    });
}

function initServerFilters() {
    const list = $('[data-server-list]');
    if (!list) return;
    const cards = $$('[data-server-card]', list);
    let game = 'all';
    let search = '';
    const update = () => {
        const visible = cards.filter((card) => {
            const gameMatch = game === 'all' || card.dataset.game === game;
            const searchMatch = !search || (card.dataset.name || '').includes(search);
            card.hidden = !(gameMatch && searchMatch);
            return gameMatch && searchMatch;
        });
        const sort = $('[data-server-sort]')?.value;
        visible.sort((a, b) => sort === 'name' ? a.dataset.name.localeCompare(b.dataset.name) : sort === 'online' ? Number(b.querySelector('.server-online')?.textContent.replace(/\D/g, '') || 0) - Number(a.querySelector('.server-online')?.textContent.replace(/\D/g, '') || 0) : 0);
        visible.forEach((card) => list.appendChild(card));
        const count = $('[data-server-count]');
        if (count) {
            const label = visible.length === 1 ? count.dataset.countOne : count.dataset.countMany;
            count.textContent = `${visible.length} ${label || uiText('записів у конфігурації', 'entries in configuration')}`;
        }
        const empty = $('[data-server-empty]');
        if (empty) empty.hidden = visible.length > 0;
    };
    $$('[data-game-filter]').forEach((button) => button.addEventListener('click', () => {
        game = button.dataset.gameFilter;
        $$('[data-game-filter]').forEach((item) => item.classList.toggle('is-active', item === button));
        update();
    }));
    $('[data-server-search]')?.addEventListener('input', (event) => { search = event.target.value.trim().toLowerCase(); update(); });
    $('[data-server-sort]')?.addEventListener('change', update);
    update();
}

function normalizeCart(value) {
    if (!Array.isArray(value)) return [];
    return value.map((item) => ({
        key: typeof item?.key === 'string' ? item.key.slice(0, 80) : '',
        name: typeof item?.name === 'string' ? item.name.slice(0, 120) : 'Товар',
        price: Math.max(0, Number(item?.price) || 0),
        image: typeof item?.image === 'string' && /^assets\//.test(item.image) ? item.image : 'assets/img/krai/premium.png',
        quantity: Math.min(99, Math.max(1, Number(item?.quantity) || 1)),
    })).filter((item) => item.key);
}

function readCart() {
    try { return normalizeCart(JSON.parse(localStorage.getItem(CART_KEY) || '[]')); } catch { return []; }
}

function saveCart(cart) {
    localStorage.setItem(CART_KEY, JSON.stringify(normalizeCart(cart)));
    renderCart();
}

function cartTotal(cart) { return cart.reduce((sum, item) => sum + item.price * item.quantity, 0); }

function formatPrice(value) { return `₴${new Intl.NumberFormat('uk-UA').format(value)}`; }

function createCartRow(item) {
    const row = document.createElement('article');
    row.className = 'cart-item';
    row.dataset.cartItem = item.key;
    const image = document.createElement('img');
    image.src = '/' + item.image;
    image.width = 88;
    image.height = 78;
    image.alt = item.name;
    const details = document.createElement('span');
    const title = document.createElement('h3');
    title.textContent = item.name;
    const caption = document.createElement('p');
    caption.textContent = 'KRAI NETWORK store';
    const quantity = document.createElement('span');
    quantity.className = 'quantity';
    const minus = document.createElement('button');
    minus.type = 'button';
    minus.dataset.quantity = '-1';
    minus.setAttribute('aria-label', uiText('Зменшити кількість', 'Decrease quantity'));
    minus.textContent = '−';
    const count = document.createElement('strong');
    count.textContent = String(item.quantity);
    const plus = document.createElement('button');
    plus.type = 'button';
    plus.dataset.quantity = '1';
    plus.setAttribute('aria-label', uiText('Збільшити кількість', 'Increase quantity'));
    plus.textContent = '+';
    quantity.append(minus, count, plus);
    details.append(title, caption, quantity);
    const actions = document.createElement('span');
    const price = document.createElement('strong');
    price.className = 'cart-item-price';
    price.textContent = formatPrice(item.price * item.quantity);
    const remove = document.createElement('button');
    remove.className = 'remove-button';
    remove.type = 'button';
    remove.dataset.remove = '';
    remove.textContent = uiText('Видалити', 'Remove');
    actions.append(price, remove);
    row.append(image, details, actions);
    minus.addEventListener('click', () => changeQuantity(item.key, -1));
    plus.addEventListener('click', () => changeQuantity(item.key, 1));
    remove.addEventListener('click', () => removeFromCart(item.key));
    return row;
}

function renderCart() {
    const cart = readCart();
    const count = cart.reduce((sum, item) => sum + item.quantity, 0);
    $$('[data-cart-count]').forEach((element) => { element.textContent = String(count); });
    const total = cartTotal(cart);
    $$('[data-cart-total]').forEach((element) => { element.textContent = formatPrice(total); });
    $$('[data-cart-subtotal]').forEach((element) => { element.textContent = formatPrice(total); });
    $$('[data-cart-list]').forEach((list) => {
        const empty = $('[data-cart-empty]', list);
        if (empty) empty.hidden = cart.length > 0;
        $$('[data-cart-item]', list).forEach((item) => item.remove());
        cart.forEach((item) => list.appendChild(createCartRow(item)));
    });
    $$('[data-cart-checkout]').forEach((checkout) => {
        const disabled = !cart.length;
        checkout.classList.toggle('is-disabled', disabled);
        checkout.setAttribute('aria-disabled', String(disabled));
        if (checkout.tagName === 'BUTTON') checkout.disabled = disabled;
    });
    const emptyCheckout = $('[data-checkout-empty]');
    if (emptyCheckout) emptyCheckout.hidden = cart.length > 0;
    const checkoutPanel = $('[data-checkout-panel]');
    if (checkoutPanel) checkoutPanel.hidden = !cart.length;
    const payment = $('[data-pay-button]');
    if (payment) {
        payment.disabled = !cart.length;
        payment.setAttribute('aria-disabled', String(!cart.length));
    }
}

function addToCart(item) {
    const cart = readCart();
    const existing = cart.find((entry) => entry.key === item.key);
    if (existing) existing.quantity = Math.min(99, existing.quantity + 1);
    else cart.push({ ...item, quantity: 1 });
    saveCart(cart);
    showToast(item.name + uiText(' додано до кошика', ' added to cart'));
}

function changeQuantity(key, amount) {
    const cart = readCart();
    const item = cart.find((entry) => entry.key === key);
    if (!item) return;
    item.quantity += amount;
    if (item.quantity < 1) removeFromCart(key); else saveCart(cart);
}

function removeFromCart(key) {
    saveCart(readCart().filter((item) => item.key !== key));
    showToast(uiText('Товар видалено з кошика', 'Item removed from cart'));
}

function initStore() {
    $$('[data-add-cart]').forEach((button) => button.addEventListener('click', () => addToCart({ key: button.dataset.key, name: button.dataset.name, price: Number(button.dataset.price), image: button.dataset.image })));
    let game = 'all';
    let server = 'all';
    let category = 'all';
    let maxPrice = 5000;
    const update = () => {
        const cards = $$('[data-product-card]');
        const visible = cards.filter((card) => {
            const match = (game === 'all' || card.dataset.game === game) && (server === 'all' || card.dataset.server === server) && (category === 'all' || card.dataset.category === category) && Number(card.dataset.price || 0) <= maxPrice;
            card.hidden = !match;
            return match;
        });
        const count = $('[data-product-count]');
        if (count) count.textContent = `${visible.length} товарів`;
        const empty = $('[data-product-empty]');
        if (empty) empty.hidden = visible.length > 0;
    };
    $$('[data-store-game]').forEach((button) => button.addEventListener('click', () => {
        game = button.dataset.storeGame;
        $$('[data-store-game]').forEach((item) => item.classList.toggle('is-active', item === button));
        update();
    }));
    $$('[data-store-category]').forEach((button) => button.addEventListener('click', () => {
        category = button.dataset.storeCategory;
        $$('[data-store-category]').forEach((item) => { item.classList.toggle('is-active', item === button); item.setAttribute('aria-selected', String(item === button)); });
        update();
    }));
    $$('[data-store-server]').forEach((button) => button.addEventListener('click', () => {
        server = button.dataset.storeServer || 'all';
        $$('[data-store-server]').forEach((item) => item.classList.toggle('is-active', item === button));
        update();
    }));
    $('[data-price-filter]')?.addEventListener('input', (event) => {
        maxPrice = Number(event.target.value);
        const output = $('[data-price-value]');
        if (output) output.textContent = formatPrice(maxPrice);
        update();
    });
    update();
}

function initPayment() {
    $$('[data-payment]').forEach((button) => button.addEventListener('click', () => {
        $$('[data-payment]').forEach((item) => { item.classList.remove('is-active'); item.setAttribute('aria-checked', 'false'); });
        button.classList.add('is-active');
        button.setAttribute('aria-checked', 'true');
    }));
    const modal = $('[data-payment-modal]');
    const pay = $('[data-pay-button]');
    const closeButton = $('[data-close-modal]');
    let lastFocused = null;
    const open = () => {
        if (!readCart().length) { showToast(uiText('Спочатку додай товар у кошик.', 'Add an item to your cart first.')); return; }
        lastFocused = document.activeElement;
        if (!modal) return;
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        modal.classList.add('is-open');
        document.body.classList.add('is-modal-open');
        window.setTimeout(() => closeButton?.focus(), 40);
    };
    const closeModal = () => {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('is-modal-open');
        lastFocused?.focus();
    };
    const trapFocus = (event) => {
        if (!modal || modal.hidden || event.key !== 'Tab') return;
        const focusable = $$('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled])', modal).filter((element) => !element.hidden && element.offsetParent !== null);
        if (!focusable.length) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    };
    pay?.addEventListener('click', open);
    closeButton?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (event) => { if (event.target === modal) closeModal(); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && modal?.classList.contains('is-open')) closeModal(); trapFocus(event); });
}

function initCartGuard() {
    $$('[data-cart-checkout]').forEach((checkout) => checkout.addEventListener('click', (event) => {
        if (checkout.getAttribute('aria-disabled') === 'true') {
            event.preventDefault();
            showToast(uiText('Спочатку додай товар у кошик.', 'Add an item to your cart first.'));
        }
    }));
}

function initAccordions() {
    const openFromHash = () => {
        const hash = window.location.hash.slice(1);
        const target = hash ? document.getElementById(hash) : null;
        const section = target?.matches('[data-rule-section]') ? target : target?.closest('[data-rule-section]');
        if (section?.tagName === 'DETAILS') {
            section.open = true;
            $('[data-rule-category-toggle]', section)?.setAttribute('aria-expanded', 'true');
        }
        if (!target?.matches('[data-rule-item]')) return;
        target.classList.add('is-open');
        const trigger = $('[data-accordion]', target);
        trigger?.setAttribute('aria-expanded', 'true');
        target.scrollIntoView({ block: 'start' });
    };
    const categoryLinks = $$('[data-rule-category-link]');
    const setActiveCategory = (sectionId) => categoryLinks.forEach((link) => link.classList.toggle('is-active', link.dataset.ruleCategoryLink === sectionId));
    categoryLinks.forEach((link) => link.addEventListener('click', () => {
        const sectionId = link.dataset.ruleCategoryLink || '';
        setActiveCategory(sectionId);
        const section = $(`[data-rule-section="${CSS.escape(sectionId)}"]`);
        if (section?.tagName === 'DETAILS') {
            section.open = true;
            $('[data-rule-category-toggle]', section)?.setAttribute('aria-expanded', 'true');
        }
    }));
    $$('[data-rule-category-toggle]').forEach((toggle) => {
        const section = toggle.closest('[data-rule-section]');
        section?.addEventListener('toggle', () => toggle.setAttribute('aria-expanded', String(section.open)));
    });
    $$('[data-accordion]').forEach((trigger) => trigger.addEventListener('click', () => {
        const item = trigger.closest('.rule-item');
        const open = !item?.classList.contains('is-open');
        item?.classList.toggle('is-open', open);
        trigger.setAttribute('aria-expanded', String(open));
    }));
    openFromHash();
    window.addEventListener('hashchange', openFromHash);
    $('[data-rule-search]')?.addEventListener('input', (event) => {
        const query = event.target.value.trim().toLowerCase();
        const items = $$('[data-rule-item]');
        const visible = items.filter((item) => { const match = !query || (item.dataset.search || '').includes(query); item.hidden = !match; return match; });
        $$('[data-rule-section]').forEach((section) => {
            const sectionItems = $$('[data-rule-item]', section);
            const hasVisibleItems = sectionItems.some((item) => !item.hidden);
            section.hidden = Boolean(query) && sectionItems.length > 0 && !hasVisibleItems;
            if (query && hasVisibleItems && section.tagName === 'DETAILS') {
                section.open = true;
                $('[data-rule-category-toggle]', section)?.setAttribute('aria-expanded', 'true');
            }
        });
        const empty = $('[data-rules-empty]');
        if (empty) empty.hidden = visible.length > 0;
    });
}

function initNews() {
    $$('[data-news-filter]').forEach((button) => button.addEventListener('click', () => {
        const value = button.dataset.newsFilter;
        $$('[data-news-filter]').forEach((item) => { item.classList.toggle('is-active', item === button); item.setAttribute('aria-pressed', String(item === button)); });
        const cards = $$('[data-news-card]');
        const visible = cards.filter((card) => { const match = value === 'all' || card.dataset.category === value; card.hidden = !match; return match; });
        const empty = $('[data-news-empty]');
        if (empty) empty.hidden = visible.length > 0;
    }));
}

const chartStates = new WeakMap();

function chartValueText(value) {
    const language = document.documentElement.lang === 'en' ? 'en-US' : 'uk-UA';
    const number = new Intl.NumberFormat(language, { maximumFractionDigits: 0 }).format(Math.round(value));
    if (language === 'en-US') return `${number} ${Math.round(value) === 1 ? 'player' : 'players'}`;
    const rounded = Math.round(value);
    const word = rounded === 1 ? 'гравець' : rounded >= 2 && rounded <= 4 ? 'гравці' : 'гравців';
    return `${number} ${word}`;
}

function chartTooltipTitle(canvas) {
    return canvas.dataset.chart === 'bar' ? uiText('Пік онлайну', 'Daily peak') : uiText('Онлайн', 'Players online');
}

function chartLabels(canvas) {
    try {
        const labels = JSON.parse(canvas.dataset.labels || '[]');
        return Array.isArray(labels) ? labels : [];
    } catch {
        return [];
    }
}

function chartDateLabel(value, type, tooltip = false) {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';
    const language = document.documentElement.lang === 'en' ? 'en-US' : 'uk-UA';
    const options = tooltip
        ? { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit', hour12: false }
        : type === 'bar'
            ? { day: '2-digit', month: 'short' }
            : { hour: '2-digit', minute: '2-digit', hour12: false };
    return new Intl.DateTimeFormat(language, options).format(date).replace(/\.$/u, '');
}

function chartLabel(canvas, index, tooltip = false) {
    const label = chartDateLabel(chartLabels(canvas)[index], canvas.dataset.chart, tooltip);
    return label || `#${index + 1}`;
}

function updateChartTooltip(canvas) {
    const state = chartStates.get(canvas);
    const tooltip = canvas.__chartTooltip;
    if (!state || !tooltip || state.activeIndex === null || !state.tooltipVisible) {
        if (tooltip) tooltip.hidden = true;
        return;
    }
    const index = state.activeIndex;
    const value = state.values[index];
    const wrap = state.wrap;
    const canvasRect = canvas.getBoundingClientRect();
    const wrapRect = wrap.getBoundingClientRect();
    const pointX = canvasRect.left - wrapRect.left + state.pointX(index);
    const pointY = canvasRect.top - wrapRect.top + state.pointY(index);
    const label = chartLabel(canvas, index, true);
    tooltip.replaceChildren();
    const title = document.createElement('strong');
    title.textContent = chartTooltipTitle(canvas);
    const amount = document.createElement('b');
    amount.textContent = chartValueText(value);
    const point = document.createElement('span');
    point.textContent = label;
    tooltip.append(title, amount, point);
    tooltip.style.left = `${Math.max(54, Math.min(wrap.clientWidth - 54, pointX))}px`;
    tooltip.hidden = false;
    const placeBelow = pointY < tooltip.offsetHeight + 10;
    tooltip.classList.toggle('is-below', placeBelow);
    tooltip.style.top = `${placeBelow ? pointY + 12 : pointY - 8}px`;
    canvas.setAttribute('aria-label', `${chartTooltipTitle(canvas)}: ${chartValueText(value)}, ${label}`);
}

function drawChart(canvas) {
    const values = JSON.parse(canvas.dataset.values || '[]').map(Number).filter(Number.isFinite);
    if (!values.length) return;
    const labels = chartLabels(canvas);
    const rect = canvas.getBoundingClientRect();
    const width = Math.max(240, rect.width);
    const height = Math.max(120, rect.height || 148);
    const ratio = window.devicePixelRatio || 1;
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    ctx.clearRect(0, 0, width, height);
    const plotLeft = 29;
    const plotRight = width - 10;
    const plotTop = 12;
    const plotBottom = height - 30;
    const plotHeight = plotBottom - plotTop;
    const valueMax = Math.max(...values);
    const max = Math.max(1, Math.ceil(valueMax * 1.15));
    const min = 0;
    const x = (index) => plotLeft + (index / Math.max(1, values.length - 1)) * (plotRight - plotLeft);
    const y = (value) => plotBottom - ((value - min) / Math.max(1, max - min)) * plotHeight;
    const type = canvas.dataset.chart;
    const previous = chartStates.get(canvas) || {};
    const activeIndex = Number.isInteger(previous.activeIndex) ? Math.min(previous.activeIndex, values.length - 1) : null;
    const state = { ...previous, values, labels, width, height, type, activeIndex, wrap: canvas.parentElement, plotLeft, plotRight, plotTop, plotBottom, pointX: x, pointY: (index) => y(values[index]) };
    ctx.strokeStyle = THEME.grid;
    ctx.lineWidth = 1;
    [0, 0.5, 1].forEach((step) => { const lineY = plotBottom - plotHeight * step; ctx.beginPath(); ctx.moveTo(plotLeft, lineY); ctx.lineTo(plotRight, lineY); ctx.stroke(); });
    const axisLabels = [0, Math.round(max / 2), max];
    ctx.fillStyle = THEME.label;
    ctx.font = '9px Arial, sans-serif';
    ctx.textAlign = 'right';
    ctx.textBaseline = 'middle';
    axisLabels.forEach((axisValue, index) => { const lineY = plotBottom - plotHeight * (index / 2); ctx.fillText(String(axisValue), plotLeft - 7, lineY); });
    const labelIndexes = type === 'bar'
        ? values.map((_, index) => index)
        : [...new Set([0, Math.round((values.length - 1) * .25), Math.round((values.length - 1) * .5), Math.round((values.length - 1) * .75), values.length - 1])];
    ctx.textAlign = 'center';
    ctx.textBaseline = 'top';
    labelIndexes.forEach((index) => { ctx.fillText(chartLabel(canvas, index), x(index), plotBottom + 10); });
    if (type === 'bar') {
        const gap = Math.min(7, Math.max(4, (plotRight - plotLeft) / Math.max(1, values.length * 18)));
        const barWidth = Math.max(3, (plotRight - plotLeft - gap * (values.length - 1)) / values.length);
        const barMax = max;
        state.barWidth = barWidth;
        state.gap = gap;
        state.pointX = (index) => plotLeft + index * (barWidth + gap) + barWidth / 2;
        state.pointY = (index) => plotBottom - (values[index] / barMax) * plotHeight;
        values.forEach((value, index) => {
            const barHeight = Math.max(0, (value / barMax) * plotHeight);
            const barX = plotLeft + index * (barWidth + gap);
            const barY = plotBottom - barHeight;
            ctx.fillStyle = index === state.activeIndex || (state.activeIndex === null && index === values.length - 1) ? THEME.blue : THEME.barIdle;
            ctx.beginPath();
            ctx.roundRect(barX, barY, barWidth, barHeight, Math.min(5, barWidth / 2));
            ctx.fill();
            if (index === state.activeIndex) { ctx.strokeStyle = THEME.tipStroke; ctx.lineWidth = 1; ctx.stroke(); }
        });
        if (state.activeIndex !== null) {
            const pointX = state.pointX(state.activeIndex);
            const pointY = state.pointY(state.activeIndex);
            ctx.beginPath();
            ctx.arc(pointX, pointY, 4.5, 0, Math.PI * 2);
            ctx.fillStyle = THEME.tipBg;
            ctx.fill();
            ctx.strokeStyle = THEME.blue;
            ctx.lineWidth = 2.25;
            ctx.stroke();
        }
    } else {
        const linePath = () => { ctx.beginPath(); values.forEach((value, index) => index ? ctx.lineTo(x(index), y(value)) : ctx.moveTo(x(index), y(value))); };
        linePath();
        ctx.lineTo(x(values.length - 1), plotBottom);
        ctx.lineTo(x(0), plotBottom);
        ctx.closePath();
        ctx.fillStyle = 'rgba(23,109,245,.09)';
        ctx.fill();
        linePath();
        ctx.strokeStyle = THEME.blue;
        ctx.lineWidth = 2.25;
        ctx.lineJoin = 'round';
        ctx.lineCap = 'round';
        ctx.stroke();
        if (state.activeIndex !== null) {
            const pointX = x(state.activeIndex);
            const pointY = y(values[state.activeIndex]);
            ctx.beginPath();
            ctx.moveTo(pointX, plotTop);
            ctx.lineTo(pointX, plotBottom);
            ctx.strokeStyle = 'rgba(23,109,245,.22)';
            ctx.lineWidth = 1;
            ctx.stroke();
            ctx.beginPath();
            ctx.arc(pointX, pointY, 5, 0, Math.PI * 2);
            ctx.fillStyle = THEME.tipBg;
            ctx.fill();
            ctx.strokeStyle = THEME.blue;
            ctx.lineWidth = 2.5;
            ctx.stroke();
        }
    }
    chartStates.set(canvas, state);
    updateChartTooltip(canvas);
}

function chartIndexAt(canvas, clientX) {
    const state = chartStates.get(canvas);
    if (!state) return null;
    const rect = canvas.getBoundingClientRect();
    const localX = Math.max(state.plotLeft, Math.min(state.plotRight, clientX - rect.left));
    if (state.type === 'bar') return Math.max(0, Math.min(state.values.length - 1, Math.floor((localX - state.plotLeft) / (state.barWidth + state.gap))));
    return Math.max(0, Math.min(state.values.length - 1, Math.round(((localX - state.plotLeft) / Math.max(1, state.plotRight - state.plotLeft)) * Math.max(1, state.values.length - 1))));
}

function setChartActive(canvas, index, visible = true) {
    const state = chartStates.get(canvas);
    if (!state) return;
    state.activeIndex = index === null ? null : Math.max(0, Math.min(state.values.length - 1, index));
    state.tooltipVisible = visible;
    drawChart(canvas);
}

function initChartInteraction(canvas) {
    if (canvas.dataset.chartBound === 'true') return;
    const wrap = canvas.closest('.chart-wrap') || canvas.parentElement;
    if (!wrap) return;
    canvas.dataset.chartBound = 'true';
    canvas.tabIndex = 0;
    canvas.setAttribute('aria-keyshortcuts', 'ArrowLeft ArrowRight Home End Escape');
    wrap.classList.add('has-chart-interaction');
    const tooltip = document.createElement('div');
    tooltip.className = 'chart-tooltip';
    tooltip.setAttribute('role', 'status');
    tooltip.hidden = true;
    wrap.append(tooltip);
    canvas.__chartTooltip = tooltip;
    canvas.addEventListener('pointermove', (event) => setChartActive(canvas, chartIndexAt(canvas, event.clientX), true));
    canvas.addEventListener('pointerdown', (event) => setChartActive(canvas, chartIndexAt(canvas, event.clientX), true));
    canvas.addEventListener('pointerleave', () => setChartActive(canvas, null, false));
    canvas.addEventListener('blur', () => setChartActive(canvas, null, false));
    canvas.addEventListener('focus', () => {
        const state = chartStates.get(canvas);
        setChartActive(canvas, state ? state.values.length - 1 : 0, true);
    });
    canvas.addEventListener('keydown', (event) => {
        const state = chartStates.get(canvas);
        if (!state) return;
        if (event.key === 'Escape') { event.preventDefault(); setChartActive(canvas, null, false); return; }
        if (event.key === 'Home' || event.key === 'End' || event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            const current = state.activeIndex ?? (state.values.length - 1);
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? state.values.length - 1 : current + (event.key === 'ArrowLeft' ? -1 : 1);
            setChartActive(canvas, next, true);
        }
    });
}

function initCharts() {
    const canvases = $$('canvas[data-chart]');
    const draw = () => canvases.forEach(drawChart);
    canvases.forEach(initChartInteraction);
    draw();
    let timer;
    window.addEventListener('resize', () => { window.clearTimeout(timer); timer = window.setTimeout(draw, 120); }, { passive: true });
}

function monitoringCategoryData(root) {
    try {
        const value = JSON.parse(root.dataset.monitoringCategories || '{}');
        return value && typeof value === 'object' ? value : {};
    } catch {
        return {};
    }
}

function monitoringNumber(value) {
    if (value === null || value === undefined || value === '') return '—';
    return new Intl.NumberFormat(document.documentElement.lang === 'en' ? 'en-US' : 'uk-UA').format(Number(value));
}

function monitoringTrend(value) {
    if (value === null || value === undefined || value === '') return null;
    const text = String(value).trim();
    const number = Number.parseFloat(text.replace('%', ''));
    if (!Number.isFinite(number)) return null;
    return { text, arrow: number > 0 ? '↑' : number < 0 ? '↓' : '→', className: number > 0 ? 'trend-up' : number < 0 ? 'trend-down' : 'trend-flat' };
}

function monitoringStatusLabel(status) {
    const labels = document.documentElement.lang === 'en'
        ? { online: 'Online', warning: 'Warning', offline: 'Offline', maintenance: 'Maintenance', pending: 'Waiting for data', beta: 'Closed beta', stale: 'Data outdated' }
        : { online: 'Онлайн', warning: 'Попередження', offline: 'Офлайн', maintenance: 'Технічні роботи', pending: 'Очікує дані', beta: 'ЗБТ', stale: 'Дані застаріли' };
    return labels[status] || labels.pending;
}

function monitoringSummary(root, category) {
    const data = monitoringCategoryData(root);
    return data[category] && typeof data[category] === 'object' ? data[category] : { source: 'unavailable', configured_count: 0, server_count: 0, counts: {}, online_history: [], daily_peak: [], trend_history: [] };
}

function monitoringApplyFilters(root) {
    const category = root.dataset.monitoringActiveCategory || 'ours';
    const search = ($('[data-monitoring-search]', root)?.value || '').trim().toLowerCase();
    const game = $('[data-monitoring-game]', root)?.value || 'all';
    const status = $('[data-monitoring-status]', root)?.value || 'all';
    const rows = $$('[data-monitoring-row]', root);
    const visible = rows.filter((row) => {
        const match = row.dataset.category === category
            && (!search || `${row.dataset.name || ''} ${row.textContent || ''}`.toLowerCase().includes(search))
            && (game === 'all' || row.dataset.game === game)
            && (status === 'all' || row.dataset.status === status);
        row.hidden = !match;
        return match;
    });
    const empty = $('[data-monitoring-empty]', root);
    if (empty) {
        empty.hidden = visible.length > 0;
        const categoryHasRows = rows.some((row) => row.dataset.category === category);
        const title = $('[data-monitoring-empty-title]', empty);
        const text = $('[data-monitoring-empty-text]', empty);
        if (title) title.textContent = categoryHasRows ? uiText('Нічого не знайдено', 'Nothing found') : uiText('У цьому розділі поки немає серверів', 'No servers in this category yet');
        if (text) text.textContent = categoryHasRows ? uiText('Зміни пошук або фільтри, щоб побачити інші напрями.', 'Change the search or filters to see other directions.') : uiText('Коли з’являться підтверджені напрями, ми покажемо їх тут.', 'Confirmed directions will appear here when available.');
    }
}

function monitoringUpdateDonut(root, summary) {
    const counts = summary.counts || {};
    const total = Math.max(0, Number(summary.configured_count) || 0);
    const keys = ['online', 'warning', 'offline', 'maintenance', 'beta', 'pending', 'stale'];
    const values = Object.fromEntries(keys.map((key) => [key, Math.max(0, Number(counts[key]) || 0)]));
    values.unknown = Math.max(0, total - Object.values(values).reduce((sum, value) => sum + value, 0));
    const totalLabel = $('[data-monitoring-composition-total]', root);
    if (totalLabel) totalLabel.textContent = `${total} ${total === 1 ? uiText('сервер', 'server') : uiText('серверів', 'servers')}`;
    $$('[data-monitoring-total]', root).forEach((element) => { element.textContent = String(total); });
    Object.entries(values).forEach(([key, value]) => {
        const count = $(`[data-monitoring-count="${key}"]`, root);
        if (count) count.textContent = String(value);
        const bar = $(`[data-monitoring-bar="${key}"]`, root);
        if (bar) bar.style.width = `${total ? Math.round((value / total) * 100) : 0}%`;
        const row = $(`[data-monitoring-composition-row="${key}"]`, root);
        if (row) row.hidden = value === 0;
    });
    const empty = $('[data-monitoring-composition-empty]', root);
    if (empty) empty.hidden = total > 0;
}

function monitoringDateTime(value) {
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '—';
    const language = document.documentElement.lang === 'en' ? 'en-US' : 'uk-UA';
    return new Intl.DateTimeFormat(language, { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false }).format(date);
}

function monitoringUpdateCharts(root, summary) {
    const chartValues = { line: summary.online_history, bar: summary.daily_peak, trend: summary.trend_history };
    const chartLabelsByType = { line: summary.online_history_times, bar: summary.daily_peak_times, trend: summary.trend_history_times };
    let chartCount = 0;
    $$('canvas[data-chart]', root).forEach((canvas) => {
        const values = Array.isArray(chartValues[canvas.dataset.chart]) ? chartValues[canvas.dataset.chart].filter((value) => Number.isFinite(Number(value))) : [];
        const labels = Array.isArray(chartLabelsByType[canvas.dataset.chart]) ? chartLabelsByType[canvas.dataset.chart].slice(0, values.length) : [];
        canvas.dataset.values = JSON.stringify(values);
        canvas.dataset.labels = JSON.stringify(labels);
        canvas.hidden = values.length === 0;
        const card = canvas.closest('[data-monitoring-history-chart]');
        if (card) card.hidden = values.length === 0;
        if (values.length) chartCount += 1;
        const empty = canvas.closest('.chart-wrap')?.querySelector('[data-chart-empty]');
        if (empty) empty.hidden = values.length > 0;
        const max = values.length ? Math.max(...values.map((value) => Number(value))) : null;
        const maxElement = canvas.closest('.chart-card')?.querySelector('[data-monitoring-chart-max]');
        if (maxElement) maxElement.textContent = `${uiText('Макс.', 'Max.')} ${max === null ? '—' : monitoringNumber(max)}`;
        if (values.length) drawChart(canvas);
        else if (canvas.__chartTooltip) canvas.__chartTooltip.hidden = true;
    });
    const historyEmpty = $('[data-monitoring-history-empty]', root);
    if (historyEmpty) historyEmpty.hidden = chartCount > 0;
}

function monitoringUpdateRows(root, servers) {
    if (!Array.isArray(servers)) return;
    servers.forEach((server) => {
        const row = $$('[data-monitoring-row]', root).find((candidate) => candidate.dataset.slug === String(server.slug || ''));
        if (!row) return;
        const status = String(server.status || 'pending');
        const category = ['ours', 'franchise', 'friends', 'advertising'].includes(server.category) ? server.category : 'ours';
        row.dataset.status = status;
        row.dataset.category = category;
        row.dataset.game = String(server.game || '').toLowerCase();
        row.classList.toggle('is-live', status === 'online');
        const statusField = $('[data-monitoring-field="status"]', row);
        if (statusField) {
            statusField.className = `status-pill status-${status}`;
            statusField.replaceChildren();
            statusField.append(document.createTextNode(monitoringStatusLabel(status)));
        }
        const online = server.online !== null && server.online !== '' && Number.isFinite(Number(server.online)) ? Number(server.online) : null;
        const maximum = server.max !== null && server.max !== '' && Number.isFinite(Number(server.max)) ? Number(server.max) : null;
        const players = $('[data-monitoring-field="players"]', row);
        if (players) players.textContent = online !== null && maximum !== null ? `${online} / ${maximum}` : '—';
        const progress = $('[data-monitoring-field="progress"]', row);
        if (progress) progress.style.width = `${Number.isFinite(Number(server.percent)) ? Number(server.percent) : 0}%`;
        const progressTrack = progress?.parentElement;
        if (progressTrack) progressTrack.hidden = online === null || maximum === null;
        const version = $('[data-monitoring-field="version"]', row);
        if (version) version.textContent = server.version || '—';
        const uptime = $('[data-monitoring-field="uptime"]', row);
        if (uptime) uptime.textContent = server.uptime || '—';
        const ping = $('[data-monitoring-field="ping"]', row);
        if (ping) ping.textContent = server.ping !== null && server.ping !== '' && Number.isFinite(Number(server.ping)) ? `${server.ping}${uiText(' мс', ' ms')}` : '—';
        const restart = $('[data-monitoring-field="restart"]', row);
        if (restart) restart.textContent = server.last_restart || '—';
    });
}

function monitoringApplyCategory(root, category) {
    const allowed = ['ours', 'franchise', 'friends', 'advertising'];
    const active = allowed.includes(category) ? category : 'ours';
    root.dataset.monitoringActiveCategory = active;
    $$('[data-monitoring-category]', root).forEach((button) => {
        const selected = button.dataset.monitoringCategory === active;
        button.classList.toggle('is-active', selected);
        button.setAttribute('aria-selected', String(selected));
        button.tabIndex = selected ? 0 : -1;
    });
    const rowsPanel = $('[data-monitoring-rows]', root);
    if (rowsPanel) rowsPanel.setAttribute('aria-labelledby', `monitoring-tab-${active}`);
    const summary = monitoringSummary(root, active);
    const sourceLive = summary.source === 'live';
    const metricSummary = $('[data-monitoring-kpis]', root);
    if (metricSummary) metricSummary.hidden = !sourceLive;
    const counts = summary.counts || {};
    const serverCount = Number(summary.server_count) || 0;
    const configuredCount = Number(summary.configured_count) || 0;
    const operationalCount = Number(counts.online) || 0;
    const status = !sourceLive ? uiText('Очікує дані', 'Waiting for data') : (serverCount > 0 && operationalCount === serverCount ? uiText('Усі сервери працюють', 'All servers are online') : uiText('Перевір стан серверів', 'Check server status'));
    const statValues = {
        status,
        servers: String(configuredCount),
        players: sourceLive ? monitoringNumber(summary.total_online) : '—',
        uptime: sourceLive && summary.uptime ? summary.uptime : '—',
        ping: sourceLive && summary.ping ? summary.ping : '—',
    };
    Object.entries(statValues).forEach(([key, value]) => { const element = $(`[data-monitoring-stat="${key}"]`, root); if (element) element.textContent = value; });
    const detail = $('[data-monitoring-stat-detail="players"]', root);
    const trend = sourceLive ? monitoringTrend(summary.trend) : null;
    if (detail) {
        detail.className = `kpi-trend ${trend ? trend.className : 'is-empty'}`;
        const arrow = $('[data-monitoring-trend-arrow]', detail);
        const value = $('[data-monitoring-trend-value]', detail);
        const label = $('[data-monitoring-trend-label]', detail);
        if (arrow) { arrow.textContent = trend?.arrow || ''; arrow.hidden = !trend; }
        if (value) { value.textContent = trend?.text || '—'; value.hidden = !trend; }
        if (label) label.textContent = trend ? uiText('порівняно з вчора', 'vs yesterday') : uiText('Історія накопичується', 'History is accumulating');
    }
    const caption = $('[data-monitoring-caption]', root);
    const activeButton = $(`[data-monitoring-category="${active}"]`, root);
    if (caption) caption.textContent = activeButton?.dataset.monitoringCategoryDescription || uiText('Актуальна доступність обраного напряму', 'Current availability of the selected direction');
    const categoryLabels = document.documentElement.lang === 'en' ? { ours: 'Our servers', franchise: 'Franchise', friends: 'Our friends', advertising: 'Advertising' } : { ours: 'Наші сервери', franchise: 'Франшиза', friends: 'Наші друзі', advertising: 'Реклама' };
    const groupLabel = $('[data-monitoring-group-label]', root);
    if (groupLabel) groupLabel.textContent = categoryLabels[active] || categoryLabels.ours;
    const groupCount = $('[data-monitoring-group-count]', root);
    if (groupCount) groupCount.textContent = String(configuredCount);
    const donutLabel = $('[data-monitoring-donut-label]', root);
    if (donutLabel) donutLabel.textContent = configuredCount === 1 ? uiText('сервер', 'server') : uiText('серверів', 'servers');
    const refresh = $('[data-monitoring-refresh]', root);
    if (refresh) {
        refresh.classList.toggle('is-live', sourceLive);
        refresh.textContent = sourceLive ? uiText('Live-дані доступні', 'Live data available') : uiText('Live-дані недоступні', 'Live data unavailable');
    }
    const availability = $('[data-monitoring-availability]', root);
    if (availability) availability.classList.toggle('is-live', sourceLive);
    const availabilityTitle = $('[data-monitoring-availability-title]', root);
    if (availabilityTitle) availabilityTitle.textContent = sourceLive ? uiText('Live-моніторинг підключено', 'Live monitoring connected') : uiText('Live-дані недоступні', 'Live data is unavailable');
    const availabilityText = $('[data-monitoring-availability-text]', root);
    if (availabilityText) availabilityText.textContent = sourceLive ? uiText('Поточні показники доступні для підключених серверів. Інші напрями можуть залишатися у ЗБТ або очікувати дані.', 'Current readings are shown for connected servers. Other directions may still be in beta or awaiting data.') : uiText('Напрями серверів показані нижче, але кількість гравців, ping та uptime неможливо підтвердити до підключення моніторингу.', 'Server directions are listed below, but player counts, ping and uptime cannot be verified until monitoring connects.');
    const lastSync = $('[data-monitoring-last-sync]', root);
    if (lastSync) lastSync.textContent = summary.last_checked ? monitoringDateTime(summary.last_checked) : uiText('Очікує дані', 'Waiting for data');
    $$('[data-monitoring-category-count]', root).forEach((count) => { const categoryData = monitoringSummary(root, count.dataset.monitoringCategoryCount); count.textContent = String(Number(categoryData.configured_count) || 0); });
    monitoringUpdateDonut(root, summary);
    monitoringUpdateCharts(root, summary);
    monitoringApplyFilters(root);
}

function initMonitoringControls(root) {
    if (root.dataset.monitoringControlsBound === 'true') return;
    root.dataset.monitoringControlsBound = 'true';
    const tabs = $$('[data-monitoring-category]', root);
    tabs.forEach((button, index) => {
        button.addEventListener('click', () => monitoringApplyCategory(root, button.dataset.monitoringCategory || 'ours'));
        button.addEventListener('keydown', (event) => {
            const next = event.key === 'ArrowRight' ? index + 1 : event.key === 'ArrowLeft' ? index - 1 : event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : null;
            if (next === null) return;
            event.preventDefault();
            const target = tabs[(next + tabs.length) % tabs.length];
            monitoringApplyCategory(root, target.dataset.monitoringCategory || 'ours');
            target.focus();
        });
    });
    $('[data-monitoring-search]', root)?.addEventListener('input', () => monitoringApplyFilters(root));
    $('[data-monitoring-game]', root)?.addEventListener('change', () => monitoringApplyFilters(root));
    $('[data-monitoring-status]', root)?.addEventListener('change', () => monitoringApplyFilters(root));
    monitoringApplyCategory(root, root.dataset.monitoringActiveCategory || 'ours');
}

function initMonitoringPolling() {
    const root = $('[data-monitoring-root]');
    if (!root) return;
    initMonitoringControls(root);
    if (root.dataset.monitoringSource !== 'live') return;
    let refreshing = false;
    const refresh = async () => {
        if (refreshing) return;
        refreshing = true;
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 8000);
        try {
            const response = await fetch('/api/monitoring', { headers: { Accept: 'application/json' }, cache: 'no-store', signal: controller.signal });
            if (!response.ok) throw new Error('Monitoring request failed');
            const payload = await response.json();
            if (payload.categories) root.dataset.monitoringCategories = JSON.stringify(payload.categories);
            monitoringUpdateRows(root, payload.servers);
            monitoringApplyCategory(root, root.dataset.monitoringActiveCategory || 'ours');
        } catch { showToast(uiText('Не вдалося оновити моніторинг. Спробуй ще раз.', 'Monitoring could not be refreshed. Try again.')); }
        finally { window.clearTimeout(timeout); refreshing = false; }
    };
    window.setInterval(refresh, 30000);
}

function initPromo() {
    const row = $('[data-promo]');
    if (!row) return;
    const input = $('[data-promo-code]', row);
    const result = $('[data-promo-result]');
    const apply = $('[data-promo-apply]', row);
    apply?.addEventListener('click', async () => {
        const code = (input?.value || '').trim();
        const subtotal = readCart().reduce((sum, item) => sum + item.price * item.quantity, 0);
        if (!result) return;
        result.hidden = false;
        result.textContent = 'Перевіряємо…';
        try {
            const response = await fetch('/api/promo/validate', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ code, subtotal }) });
            const data = await response.json();
            if (data.ok) {
                result.textContent = 'Промокод ' + data.code + ': −₴' + Number(data.discount).toFixed(2) + '. Зі знижкою: ₴' + Number(data.total).toFixed(2) + '. Застосується після підключення оплати.';
                result.dataset.state = 'ok';
            } else {
                result.textContent = data.message || 'Промокод не прийнято.';
                result.dataset.state = 'error';
            }
        } catch {
            result.textContent = 'Сервіс промокодів недоступний.';
            result.dataset.state = 'error';
        }
    });
    input?.addEventListener('keydown', (event) => { if (event.key === 'Enter') { event.preventDefault(); apply?.click(); } });
}


function initFooterGlobe() {
    $$('[data-footer-globe]').forEach((canvas) => {
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        const dpr = Math.min(1.5, window.devicePixelRatio || 1);
        const points = [];
        for (let i = 0, count = 620; i < count; i++) {
            const y = 1 - (i / (count - 1)) * 2;
            const radius = Math.sqrt(Math.max(0, 1 - y * y));
            const angle = i * 2.39996323;
            const tint = (i * 37) % 23 === 0 ? 'c' : 'b';
            points.push({ x: Math.cos(angle) * radius, y, z: Math.sin(angle) * radius, tint });
        }
        let width = 0; let height = 0; let radius = 0; let rotation = -0.45; let visible = false; let frame = 0;
        const resize = () => {
            const rect = canvas.getBoundingClientRect();
            if (!rect.width || !rect.height) return;
            width = rect.width; height = rect.height;
            canvas.width = Math.round(width * dpr); canvas.height = Math.round(height * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            radius = Math.min(width, height) * .42;
        };
        const render = () => {
            if (!visible || !width || !height) { frame = 0; return; }
            rotation += reducedMotion ? 0 : .0011;
            const cx = width * .5; const cy = height * .5;
            ctx.clearRect(0, 0, width, height);
            const halo = ctx.createRadialGradient(cx, cy, radius * .35, cx, cy, radius * 1.12);
            halo.addColorStop(0, 'rgba(77, 150, 255, .16)'); halo.addColorStop(.65, 'rgba(77, 227, 232, .05)'); halo.addColorStop(1, 'rgba(77, 140, 255, 0)');
            ctx.fillStyle = halo; ctx.beginPath(); ctx.arc(cx, cy, radius * 1.32, 0, Math.PI * 2); ctx.fill();
            const core = ctx.createRadialGradient(cx - radius * .3, cy - radius * .35, radius * .08, cx, cy, radius);
            core.addColorStop(0, 'rgba(28, 43, 76, .88)'); core.addColorStop(1, 'rgba(7, 12, 24, .95)');
            ctx.fillStyle = core; ctx.beginPath(); ctx.arc(cx, cy, radius, 0, Math.PI * 2); ctx.fill();
            ctx.lineWidth = 1; ctx.strokeStyle = 'rgba(91, 140, 255, .22)';
            ctx.beginPath(); ctx.ellipse(cx, cy, radius * 1.04, radius * .36, -.35 + rotation * 8, 0, Math.PI * 2); ctx.stroke();
            ctx.strokeStyle = 'rgba(77, 227, 232, .13)';
            ctx.beginPath(); ctx.ellipse(cx, cy, radius * 1.14, radius * .39, .52 - rotation * 5, 0, Math.PI * 2); ctx.stroke();
            const cyaw = Math.cos(rotation); const syaw = Math.sin(rotation); const cp = Math.cos(.24); const sp = Math.sin(.24);
            for (const point of points) {
                const x = point.x * cyaw + point.z * syaw;
                const z0 = -point.x * syaw + point.z * cyaw;
                const y = point.y * cp - z0 * sp;
                const z = point.y * sp + z0 * cp;
                const depth = (z + 1) * .5;
                ctx.fillStyle = point.tint === 'c'
                    ? `rgba(77, 227, 232, ${(0.08 + depth * .46).toFixed(3)})`
                    : `rgba(124, 157, 220, ${(0.035 + depth * .29).toFixed(3)})`;
                ctx.beginPath(); ctx.arc(cx + x * radius, cy - y * radius, .55 + depth * .8, 0, Math.PI * 2); ctx.fill();
            }
            if (!reducedMotion) frame = requestAnimationFrame(render);
            else frame = 0;
        };
        resize();
        if ('ResizeObserver' in window) new ResizeObserver(() => { resize(); if (visible && reducedMotion) render(); }).observe(canvas);
        const observer = new IntersectionObserver((entries) => {
            visible = entries[0]?.isIntersecting === true;
            if (visible && !frame) render();
            else if (!visible && frame) { cancelAnimationFrame(frame); frame = 0; }
        }, { threshold: 0 });
        observer.observe(canvas);
    });
}

function initNetworkSphere() {
    const wrap = $('[data-network-sphere]');
    if (!wrap || !wrap.getContext) return;
    const canvas = wrap;
    const host = canvas.parentElement;
    const ctx = canvas.getContext('2d');
    const DPR = Math.min(2, window.devicePixelRatio || 1);
    let W = 0; let H = 0; let R = 0; let pageLeft = 0; let viewportTop = 0;

    const landPolygons = globeLand;
    const landBounds = landPolygons.map((ring) => ring.reduce((box, [lon, lat]) => [Math.min(box[0], lon), Math.min(box[1], lat), Math.max(box[2], lon), Math.max(box[3], lat)], [180, 90, -180, -90]));
    const pointInPolygon = (lon, lat, polygon) => {
        let inside = false;
        for (let i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
            const [xi, yi] = polygon[i]; const [xj, yj] = polygon[j];
            const crosses = (yi > lat) !== (yj > lat) && lon < ((xj - xi) * (lat - yi)) / ((yj - yi) || 1e-8) + xi;
            if (crosses) inside = !inside;
        }
        return inside;
    };
    const toSphere = (latDegrees, lonDegrees, tint) => {
        const lat = latDegrees * Math.PI / 180; const lon = lonDegrees * Math.PI / 180;
        return { x: Math.cos(lat) * Math.cos(lon), y: Math.sin(lat), z: Math.cos(lat) * Math.sin(lon), t: tint };
    };
    const graticule = [];
    for (let lat = -60; lat <= 60; lat += 30) {
        const line = [];
        for (let lon = -180; lon <= 180; lon += 4) line.push(toSphere(lat, lon, 'g'));
        graticule.push(line);
    }
    for (let lon = -150; lon <= 180; lon += 30) {
        const line = [];
        for (let lat = -88; lat <= 88; lat += 4) line.push(toSphere(lat, lon, 'g'));
        graticule.push(line);
    }
    const coastlines = landPolygons.map((polygon) => {
        const line = [];
        polygon.forEach(([lonA, latA], index) => {
            const [lonB, latB] = polygon[(index + 1) % polygon.length];
            const steps = Math.max(2, Math.ceil(Math.max(Math.abs(latB - latA), Math.abs(lonB - lonA)) / 1.2));
            for (let step = 0; step < steps; step++) {
                const f = step / steps;
                line.push(toSphere(latA + (latB - latA) * f, lonA + (lonB - lonA) * f, 'b'));
            }
        });
        return line;
    });
    const pts = [];
    for (let i = 0, count = 6500; i < count; i++) {
        const y = 1 - (i / (count - 1)) * 2;
        const radius = Math.sqrt(Math.max(0, 1 - y * y));
        const angle = i * 2.39996323;
        const x = Math.cos(angle) * radius;
        const z = Math.sin(angle) * radius;
        const lat = Math.asin(y) * 180 / Math.PI;
        const lon = Math.atan2(z, x) * 180 / Math.PI;
        if (!landPolygons.some((polygon, index) => {
            const bounds = landBounds[index];
            return lon >= bounds[0] && lon <= bounds[2] && lat >= bounds[1] && lat <= bounds[3] && pointInPolygon(lon, lat, polygon);
        })) continue;
        const roll = (i * 37 % 100) / 100;
        pts.push(toSphere(lat, lon, roll > .89 ? 'c' : roll > .78 ? 'v' : 'l'));
    }
    for (let i = 0, count = 680; i < count; i++) {
        const y = 1 - (i / (count - 1)) * 2;
        const radius = Math.sqrt(Math.max(0, 1 - y * y));
        const angle = i * 2.39996323;
        pts.push({ x: Math.cos(angle) * radius, y, z: Math.sin(angle) * radius, t: 'o' });
    }

    /* data nodes from DOM chips (directions) */
    const chips = $$('.k-chip', host);
    const nodes = chips.map((chip) => {
        const lat = parseFloat(chip.dataset.lat || '49') * Math.PI / 180;
        const lon = parseFloat(chip.dataset.lon || '32') * Math.PI / 180;
        return {
            chip,
            x: Math.cos(lat) * Math.cos(lon),
            y: Math.sin(lat),
            z: Math.cos(lat) * Math.sin(lon),
        };
    });

    const resize = () => {
        const r = host.getBoundingClientRect();
        W = r.width; H = r.height; pageLeft = r.left; viewportTop = r.top;
        canvas.width = W * DPR; canvas.height = H * DPR;
        ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
        R = Math.min(W, H) * 0.435;
    };
    if ('ResizeObserver' in window) new ResizeObserver(resize).observe(host);
    window.addEventListener('scroll', () => { const r = host.getBoundingClientRect(); pageLeft = r.left; viewportTop = r.top; }, { passive: true });
    window.addEventListener('resize', () => { resize(); if (reducedMotion) { run = true; loop(); } }, { passive: true });
    resize();

    let yaw = -1.12; let pitch = 0.3;
    let velYaw = reducedMotion ? 0 : 0.0022;
    let tYaw = yaw; let tPitch = pitch;
    let mx = 0; let my = 0; let tmx = 0; let tmy = 0;
    let dragging = false; let dragId = null; let lastX = 0; let lastY = 0; let idleFrames = 0;
    let run = true; let t = 0;

    host.addEventListener('pointermove', (e) => {
        if (dragging) return;
        const r = canvas.getBoundingClientRect();
        tmx = ((e.clientX - r.left) / r.width - 0.5) * 0.3;
        tmy = ((e.clientY - r.top) / r.height - 0.5) * 0.2;
    });
    host.addEventListener('pointerdown', (e) => {
        if (e.target.closest('.k-chip')) return;
        dragging = true; dragId = e.pointerId; lastX = e.clientX; lastY = e.clientY; idleFrames = 0;
        host.setPointerCapture?.(dragId);
    });
    const endDrag = (e) => {
        if (!dragging || (e.pointerId !== undefined && e.pointerId !== dragId)) return;
        dragging = false; dragId = null;
    };
    host.addEventListener('pointermove', (e) => {
        if (!dragging) return;
        tYaw += (e.clientX - lastX) * 0.006;
        tPitch = Math.max(-1.1, Math.min(1.1, tPitch + (e.clientY - lastY) * 0.004));
        lastX = e.clientX; lastY = e.clientY; idleFrames = 0;
    });
    host.addEventListener('pointerup', endDrag);
    host.addEventListener('pointercancel', endDrag);
    host.addEventListener('lostpointercapture', endDrag);

    /* Tap/click opens the point details; the separate detail link keeps navigation explicit. */
    const unpin = (chip) => {
        chip.classList.remove('is-pinned');
        chip.querySelector('.k-chip__trigger')?.setAttribute('aria-expanded', 'false');
    };
    chips.forEach((chip) => chip.querySelector('.k-chip__trigger')?.addEventListener('click', () => {
        if (chip.classList.contains('is-back')) return;
        const wasPinned = chip.classList.contains('is-pinned');
        chips.forEach(unpin);
        if (!wasPinned) {
            chip.classList.add('is-pinned');
            chip.querySelector('.k-chip__trigger')?.setAttribute('aria-expanded', 'true');
        }
    }));
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.k-chip')) chips.forEach(unpin);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') chips.forEach(unpin);
    });

    const io = new IntersectionObserver((entries) => {
        run = entries[0].isIntersecting;
        if (run) loop();
    }, { threshold: 0 });
    io.observe(canvas);

    function project(p, cy, sy, cx, sx) {
        const x1 = p.x * cy + p.z * sy;
        const z1 = -p.x * sy + p.z * cy;
        const y1 = p.y * cx - z1 * sx;
        const z1b = p.y * sx + z1 * cx;
        return { x: W / 2 + x1 * R, y: H / 2 - y1 * R * 0.98, z: z1b };
    }

    function loop() {
        if (!run) return;
        t += 1;
        idleFrames += 1;
        mx += (tmx - mx) * 0.06;
        my += (tmy - my) * 0.06;
        const autoVel = reducedMotion ? 0 : (dragging || idleFrames < 90 ? 0 : velYaw * Math.min(1, (idleFrames - 60) / 120));
        tYaw += autoVel;
        yaw += (tYaw - yaw) * 0.08;
        pitch += (tPitch - pitch) * 0.08;
        const cy = Math.cos(yaw + mx); const sy = Math.sin(yaw + mx);
        const cx = Math.cos(pitch + my); const sx = Math.sin(pitch + my);

        ctx.clearRect(0, 0, W, H);

        /* ambient indigo glow */
        const g = ctx.createRadialGradient(W / 2, H / 2, R * 0.4, W / 2, H / 2, R * 1.12);
        g.addColorStop(0, 'rgba(94,110,190,.20)');
        g.addColorStop(0.6, 'rgba(77,120,255,.07)');
        g.addColorStop(1, 'rgba(77,120,255,0)');
        ctx.fillStyle = g;
        ctx.beginPath(); ctx.arc(W / 2, H / 2, R * 1.35, 0, Math.PI * 2); ctx.fill();

        /* base sphere fill (graphite) */
        const core = ctx.createRadialGradient(W / 2 - R * 0.3, H / 2 - R * 0.35, R * 0.1, W / 2, H / 2, R);
        core.addColorStop(0, 'rgba(30,40,66,.9)');
        core.addColorStop(1, 'rgba(10,14,26,.9)');
        ctx.fillStyle = core;
        ctx.beginPath(); ctx.arc(W / 2, H / 2, R, 0, Math.PI * 2); ctx.fill();

        /* Cold atmospheric rim keeps the sphere distinct from the dark field. */
        ctx.save();
        ctx.beginPath(); ctx.arc(W / 2, H / 2, R - 1, 0, Math.PI * 2);
        ctx.strokeStyle = 'rgba(111,156,255,.24)'; ctx.lineWidth = 1; ctx.stroke();
        ctx.beginPath(); ctx.arc(W / 2, H / 2, R - 1, -1.16, 1.16);
        ctx.strokeStyle = 'rgba(145,190,255,.76)'; ctx.lineWidth = 1.7;
        ctx.shadowColor = 'rgba(91,140,255,.88)'; ctx.shadowBlur = 17; ctx.stroke();
        ctx.restore();

        /* thin orbit rings: blue + violet */
        ctx.lineWidth = 1;
        ctx.strokeStyle = 'rgba(91,140,255,.14)';
        ctx.beginPath(); ctx.ellipse(W / 2, H / 2, R * 1.02, R * 1.02 * 0.36, -0.35, 0, Math.PI * 2); ctx.stroke();
        ctx.strokeStyle = 'rgba(124,108,255,.12)';
        ctx.beginPath(); ctx.ellipse(W / 2, H / 2, R * 1.14, R * 1.14 * 0.4, 0.5, 0, Math.PI * 2); ctx.stroke();

        /* Fine geographic grid and coastlines make the sphere read as a world map at a glance. */
        const strokeProjectedLines = (lines, color, width) => {
            ctx.strokeStyle = color;
            ctx.lineWidth = width;
            for (const line of lines) {
                let active = false;
                ctx.beginPath();
                for (const point of line) {
                    const projected = project(point, cy, sy, cx, sx);
                    if (projected.z > 0.035) {
                        if (!active) ctx.moveTo(projected.x, projected.y);
                        else ctx.lineTo(projected.x, projected.y);
                        active = true;
                    } else {
                        if (active) ctx.stroke();
                        ctx.beginPath();
                        active = false;
                    }
                }
                if (active) ctx.stroke();
            }
        };
        ctx.save();
        strokeProjectedLines(graticule, 'rgba(115,155,218,.095)', .7);
        ctx.fillStyle = 'rgba(158,205,255,.58)';
        for (const line of coastlines) {
            for (const point of line) {
                const projected = project(point, cy, sy, cx, sx);
                if (projected.z <= 0.035) continue;
                ctx.globalAlpha = .42 + ((projected.z + 1) / 2) * .48;
                ctx.beginPath(); ctx.arc(projected.x, projected.y, 1.05, 0, Math.PI * 2); ctx.fill();
            }
        }
        ctx.globalAlpha = 1;
        ctx.restore();

        /* Dim ocean specks sit behind the brighter, geographic land mass. */
        for (const p of pts) {
            const pr = project(p, cy, sy, cx, sx);
            if (pr.z <= 0.015) continue;
            const s = (pr.z + 2) / 3;
            if (p.t === 'o') {
                ctx.fillStyle = 'rgba(99,132,190,' + (0.035 + s * 0.065).toFixed(3) + ')';
                ctx.beginPath(); ctx.arc(pr.x, pr.y, 0.35 + s * 0.28, 0, Math.PI * 2); ctx.fill();
                continue;
            }
            const a = 0.25 + s * 0.52;
            ctx.fillStyle = p.t === 'c' ? 'rgba(90,226,240,' + (a + .17).toFixed(3) + ')'
                : p.t === 'v' ? 'rgba(135,143,255,' + (a + .08).toFixed(3) + ')'
                : 'rgba(119,164,235,' + a.toFixed(3) + ')';
            ctx.beginPath(); ctx.arc(pr.x, pr.y, 0.55 + s * 0.72, 0, Math.PI * 2); ctx.fill();
        }

        /* data nodes: pulse + projected DOM chips */
        for (let i = 0; i < nodes.length; i++) {
            const pr = project(nodes[i], cy, sy, cx, sx);
            const front = (pr.z + 1) / 2;
            const pulse = 0.5 + 0.5 * Math.sin(t * 0.03 + i * 1.7);
            const chip = nodes[i].chip;
            if (front > 0.18) {
                const dot = chip.querySelector('.dot');
                const col = dot ? getComputedStyle(dot).color : '#5b8cff';
                ctx.globalAlpha = 0.4 + front * 0.6;
                ctx.fillStyle = col; ctx.shadowColor = col; ctx.shadowBlur = 9 * front;
                ctx.beginPath(); ctx.arc(pr.x, pr.y, 2.6 + front * 1.8, 0, Math.PI * 2); ctx.fill();
                ctx.shadowBlur = 0;
                ctx.globalAlpha = (0.2 + pulse * 0.33) * front;
                ctx.strokeStyle = col; ctx.lineWidth = 1;
                ctx.beginPath(); ctx.arc(pr.x, pr.y, (5 + pulse * 5) + front * 3, 0, Math.PI * 2); ctx.stroke();
                ctx.globalAlpha = 1;
            }
            /* position chip at projected point; fade on back hemisphere */
            const cw = chip.offsetWidth || 140;
            const chh = chip.offsetHeight || 38;
            const tip = chip.querySelector('.tip');
            if (tip) {
                const tipWidth = Math.min(260, window.innerWidth - 40);
                const viewportX = pageLeft + pr.x;
                const tipCenter = Math.max(20 + tipWidth / 2, Math.min(window.innerWidth - 20 - tipWidth / 2, viewportX));
                chip.style.setProperty('--tip-anchor-x', (tipCenter - pageLeft - pr.x + cw / 2).toFixed(1) + 'px');
                const tipHeight = tip.offsetHeight || 120;
                const pointY = viewportTop + pr.y;
                const aboveTop = pointY - chh - 28 - tipHeight;
                const preferBelowOnMobile = window.innerWidth <= 640 && pointY < window.innerHeight * .62;
                chip.classList.toggle('is-tip-below', (aboveTop < 8 || preferBelowOnMobile) && pointY + tipHeight + 12 < window.innerHeight - 8);
            }
            chip.style.transform = 'translate3d(' + (pr.x - cw / 2).toFixed(1) + 'px,' + (pr.y - chh - 16).toFixed(1) + 'px,0)';
            const focused = chip.contains(document.activeElement);
            const hiddenOnBack = front < 0.3 && !focused;
            chip.classList.toggle('is-back', hiddenOnBack);
            const trigger = chip.querySelector('.k-chip__trigger');
            const detailLink = chip.querySelector('.tip a');
            if (trigger) trigger.tabIndex = hiddenOnBack ? -1 : 0;
            if (detailLink) detailLink.tabIndex = hiddenOnBack ? -1 : 0;
            chip.classList.add('is-projected');
        }
        if (!reducedMotion) requestAnimationFrame(loop);
    }
    loop();
}


function initSliders() {
    $$('[data-slider]').forEach((slider) => {
        const prev = $('[data-slider-prev]', slider.parentElement);
        const next = $('[data-slider-next]', slider.parentElement);
        const prog = $('[data-slider-prog]', slider.parentElement);
        const stepSize = () => {
            const slide = slider.querySelector('.k-slide');
            return Math.max(260, slide ? slide.getBoundingClientRect().width : 320) + 16;
        };
        prev?.addEventListener('click', () => slider.scrollBy({ left: -stepSize(), behavior: 'smooth' }));
        next?.addEventListener('click', () => slider.scrollBy({ left: stepSize(), behavior: 'smooth' }));
        const update = () => {
            if (!prog) return;
            const max = slider.scrollWidth - slider.clientWidth;
            const ratio = max > 0 ? slider.scrollLeft / max : 0;
            prog.style.width = (18 + ratio * 82) + '%';
        };
        slider.addEventListener('scroll', update, { passive: true });
        update();
    });
}

function initModeReveal() {
    $$('[data-mode-reveal-root]').forEach((root) => {
        const media = $('[data-media-reveal]', root);
        const viewport = $('[data-mode-reveal-viewport]', root);
        const image = $('[data-mode-reveal-image]', root);
        const title = $('[data-mode-reveal-title]', root);
        const copy = $('[data-mode-reveal-copy]', root);
        const game = $('[data-mode-reveal-game]', root);
        const link = $('[data-mode-reveal-link]', root);
        const cta = $('[data-mode-reveal-cta]', root);
        const imageTitle = $('[data-mode-reveal-image-title]', root);
        const imageGame = $('[data-mode-reveal-image-game]', root);
        const liveStatus = $('[data-mode-reveal-status]', root);
        const previousImage = $('[data-mode-reveal-side-image="prev"]', root);
        const nextImage = $('[data-mode-reveal-side-image="next"]', root);
        const previousTitle = $('[data-mode-reveal-side-title="prev"]', root);
        const nextTitle = $('[data-mode-reveal-side-title="next"]', root);
        const previousSide = $('[data-mode-reveal-side="prev"]', root);
        const nextSide = $('[data-mode-reveal-side="next"]', root);
        const previousButton = $('[data-mode-reveal-prev]', root);
        const nextButton = $('[data-mode-reveal-next]', root);
        const tabs = $$('.mode-reveal__tab', root);
        if (!media || !viewport || !image || !tabs.length) return;

        let activeIndex = Math.max(0, tabs.findIndex((tab) => tab.getAttribute('aria-selected') === 'true'));
        const modeName = (tab) => tab.dataset.title || '';
        const setImage = (target, tab) => {
            if (!target || !tab) return;
            if (tab.dataset.srcset) target.srcset = tab.dataset.srcset;
            else target.removeAttribute('srcset');
            target.src = tab.dataset.image || '';
        };
        const updateSide = (direction, targetTab) => {
            const sideImage = direction === 'prev' ? previousImage : nextImage;
            const sideTitle = direction === 'prev' ? previousTitle : nextTitle;
            const sideButton = direction === 'prev' ? previousSide : nextSide;
            setImage(sideImage, targetTab);
            if (sideTitle) sideTitle.textContent = modeName(targetTab);
            if (sideButton) sideButton.setAttribute('aria-label', `${uiText('Показати режим: ', 'Show mode: ')}${modeName(targetTab)}`);
        };
        const select = (requestedIndex, { focusTab = false, announce = true } = {}) => {
            activeIndex = (requestedIndex + tabs.length) % tabs.length;
            const activeTab = tabs[activeIndex];
            const previousTab = tabs[(activeIndex - 1 + tabs.length) % tabs.length];
            const nextTab = tabs[(activeIndex + 1) % tabs.length];
            tabs.forEach((tab, tabIndex) => {
                const selected = tabIndex === activeIndex;
                tab.classList.toggle('is-active', selected);
                tab.setAttribute('aria-selected', String(selected));
                tab.tabIndex = selected ? 0 : -1;
            });
            media.classList.toggle('is-changing', !reducedMotion);
            root.classList.toggle('is-changing', !reducedMotion);
            setImage(image, activeTab);
            image.alt = activeTab.dataset.alt || modeName(activeTab);
            if (title) title.textContent = modeName(activeTab);
            if (copy) copy.textContent = activeTab.dataset.copy || '';
            if (game) game.textContent = `${activeTab.dataset.game || 'KRAI'} / ${uiText('ІГРОВИЙ РЕЖИМ', 'GAME MODE')}`;
            if (imageTitle) imageTitle.textContent = modeName(activeTab);
            if (imageGame) imageGame.textContent = String(activeTab.dataset.game || 'KRAI').toUpperCase();
            if (link && activeTab.dataset.href) {
                link.href = activeTab.dataset.href;
                link.setAttribute('aria-label', `${uiText('Відкрити режим: ', 'Open mode: ')}${modeName(activeTab)}`);
            }
            if (cta && activeTab.dataset.href) cta.href = activeTab.dataset.href;
            updateSide('prev', previousTab);
            updateSide('next', nextTab);
            if (liveStatus && announce) liveStatus.textContent = `${uiText('Режим ', 'Mode ')}${activeIndex + 1} ${uiText('із ', 'of ')}${tabs.length}: ${modeName(activeTab)}`;
            if (focusTab) activeTab.focus({ preventScroll: true });
            window.setTimeout(() => {
                media.classList.remove('is-changing');
                root.classList.remove('is-changing');
            }, reducedMotion ? 0 : 420);
        };

        const revealMedia = () => media.classList.add('is-visible');
        if (reducedMotion || !('IntersectionObserver' in window)) {
            revealMedia();
        } else {
            const observer = new IntersectionObserver((entries) => {
                if (entries[0]?.isIntersecting) {
                    revealMedia();
                    observer.disconnect();
                }
            }, { threshold: .18 });
            observer.observe(media);
        }

        tabs.forEach((tab, tabIndex) => {
            tab.addEventListener('click', () => select(tabIndex));
            tab.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowRight' || event.key === 'ArrowDown') { event.preventDefault(); select(activeIndex + 1, { focusTab: true }); }
                else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') { event.preventDefault(); select(activeIndex - 1, { focusTab: true }); }
                else if (event.key === 'Home') { event.preventDefault(); select(0, { focusTab: true }); }
                else if (event.key === 'End') { event.preventDefault(); select(tabs.length - 1, { focusTab: true }); }
            });
        });
        previousButton?.addEventListener('click', () => select(activeIndex - 1));
        nextButton?.addEventListener('click', () => select(activeIndex + 1));
        previousSide?.addEventListener('click', () => select(activeIndex - 1));
        nextSide?.addEventListener('click', () => select(activeIndex + 1));

        let startX = null;
        viewport.addEventListener('pointerdown', (event) => {
            if (event.pointerType === 'mouse' || event.target.closest('a, button')) return;
            startX = event.clientX;
        }, { passive: true });
        viewport.addEventListener('pointerup', (event) => {
            if (startX === null) return;
            const delta = event.clientX - startX;
            startX = null;
            if (Math.abs(delta) > 48) select(activeIndex + (delta < 0 ? 1 : -1));
        }, { passive: true });
        viewport.addEventListener('pointercancel', () => { startX = null; }, { passive: true });
        select(activeIndex, { announce: false });
    });
}

function initModeAmbient() {
    const scenes = $$('[data-mode-ambient]');
    if (!scenes.length || reducedMotion) return;
    if (!('IntersectionObserver' in window)) {
        scenes.forEach((scene) => scene.classList.add('is-active'));
        return;
    }
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => entry.target.classList.toggle('is-active', entry.isIntersecting));
    }, { rootMargin: '80px 0px', threshold: 0.01 });
    scenes.forEach((scene) => observer.observe(scene));
}

function initModeWorldPreviews() {
    $$('[data-world-pins]').forEach((group) => {
        const pins = $$('[data-world-pin]', group);
        const preview = $('[data-world-preview]', group);
        const image = $('[data-world-preview-image]', preview);
        const title = $('[data-world-preview-title]', preview);
        const text = $('[data-world-preview-text]', preview);
        if (!pins.length || !preview || !image || !title || !text) return;

        let activePin = null;
        let locked = false;

        const close = () => {
            if (!activePin) return;
            activePin = null;
            locked = false;
            pins.forEach((pin) => pin.setAttribute('aria-expanded', 'false'));
            preview.classList.remove('is-visible');
            preview.hidden = true;
        };

        const place = (pin) => {
            if (preview.hidden) return;
            const bounds = group.getBoundingClientRect();
            const pinBounds = pin.getBoundingClientRect();
            const cardWidth = preview.offsetWidth;
            const cardHeight = preview.offsetHeight;
            const pinLeft = pinBounds.left - bounds.left;
            const pinTop = pinBounds.top - bounds.top;
            const pinCenter = pinLeft + pinBounds.width / 2;
            const margin = 12;
            let left = pinCenter > bounds.width * 0.55
                ? pinLeft - cardWidth - 16
                : pinLeft + pinBounds.width + 16;
            if (left < margin || left + cardWidth > bounds.width - margin) {
                left = pinCenter - cardWidth / 2;
            }
            left = Math.max(margin, Math.min(left, bounds.width - cardWidth - margin));
            let top = pinTop + pinBounds.height + 15;
            if (top + cardHeight > bounds.height - margin) top = pinTop - cardHeight - 15;
            const headerBottom = document.querySelector('[data-header]')?.getBoundingClientRect().bottom || 0;
            const minTop = Math.max(margin, headerBottom + 12 - bounds.top);
            const maxTop = Math.min(bounds.height - cardHeight - margin, window.innerHeight - bounds.top - cardHeight - margin);
            if (maxTop >= minTop) top = Math.max(minTop, Math.min(top, maxTop));
            else top = Math.max(margin, Math.min(top, bounds.height - cardHeight - margin));
            preview.style.left = `${left}px`;
            preview.style.top = `${top}px`;
        };

        const show = (pin, shouldLock = false) => {
            activePin = pin;
            locked = shouldLock;
            pins.forEach((candidate) => candidate.setAttribute('aria-expanded', String(candidate === pin)));
            title.textContent = pin.dataset.worldTitle || '';
            text.textContent = pin.dataset.worldText || '';
            image.src = pin.dataset.worldImage || '';
            image.alt = '';
            preview.hidden = false;
            preview.classList.remove('is-visible');
            requestAnimationFrame(() => {
                place(pin);
                preview.classList.add('is-visible');
            });
        };

        pins.forEach((pin) => {
            pin.addEventListener('pointerenter', (event) => {
                if (event.pointerType !== 'touch') show(pin);
            });
            pin.addEventListener('pointerleave', (event) => {
                if (event.pointerType === 'touch' || locked || document.activeElement === pin) return;
                if (!preview.contains(event.relatedTarget)) close();
            });
            pin.addEventListener('focus', () => show(pin));
            pin.addEventListener('blur', () => {
                window.setTimeout(() => {
                    if (!locked && !group.matches(':hover') && !group.contains(document.activeElement)) close();
                }, 0);
            });
            pin.addEventListener('click', () => {
                if (activePin === pin && locked) close();
                else show(pin, true);
            });
        });

        preview.addEventListener('pointerleave', () => {
            if (!locked && !group.matches(':focus-within')) close();
        });
        group.addEventListener('pointerleave', () => {
            if (!locked && !group.matches(':focus-within')) close();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || !activePin) return;
            event.preventDefault();
            close();
        });
        document.addEventListener('pointerdown', (event) => {
            if (activePin && !group.contains(event.target)) close();
        });
        window.addEventListener('resize', () => {
            if (activePin) place(activePin);
        }, { passive: true });
    });
}

function initGameCoverMedia() {
    const cards = $$('[data-game-cover-card]');
    if (!cards.length) return;

    const promote = (card) => {
        const scene = $('[data-game-cover-scene]', card);
        const srcset = scene?.dataset.srcset;
        if (scene && srcset) scene.setAttribute('srcset', srcset);
        if (scene) scene.removeAttribute('data-srcset');
        $$('[data-game-cover-lazy]', card).forEach((image) => {
            const source = image.dataset.src;
            if (source) image.src = source;
            image.removeAttribute('data-src');
        });
    };

    if (!('IntersectionObserver' in window)) {
        cards.forEach(promote);
        return;
    }

    const observer = new IntersectionObserver((entries, currentObserver) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            promote(entry.target);
            currentObserver.unobserve(entry.target);
        });
    }, { rootMargin: '100px 0px' });

    cards.forEach((card) => observer.observe(card));
}

function initModeStory() {
    document.querySelectorAll('[data-mode-story-tabs]').forEach((tabList) => {
        const tabs = [...tabList.querySelectorAll('[role="tab"][data-mode-story-tab]')];
        const region = tabList.closest('[data-mode-story-tab-region]') || tabList.closest('.city-roles');
        if (!tabs.length || !region) return;

        const activate = (tab, moveFocus = false) => {
            tabs.forEach((item) => {
                const selected = item === tab;
                item.setAttribute('aria-selected', String(selected));
                item.tabIndex = selected ? 0 : -1;
                const panelId = item.getAttribute('aria-controls');
                const panel = panelId ? document.getElementById(panelId) : null;
                if (panel) panel.hidden = !selected;
            });
            if (moveFocus) tab.focus();
        };

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => activate(tab));
            tab.addEventListener('keydown', (event) => {
                let next = index;
                if (event.key === 'ArrowRight' || event.key === 'ArrowDown') next = (index + 1) % tabs.length;
                else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') next = (index - 1 + tabs.length) % tabs.length;
                else if (event.key === 'Home') next = 0;
                else if (event.key === 'End') next = tabs.length - 1;
                else return;
                event.preventDefault();
                activate(tabs[next], true);
            });
        });

        const initial = tabs.find((tab) => tab.getAttribute('aria-selected') === 'true') || tabs[0];
        activate(initial);
    });

    document.querySelectorAll('[data-mode-story-open-tab]').forEach((link) => {
        link.addEventListener('click', () => {
            const tab = document.getElementById(`role-tab-${link.dataset.modeStoryOpenTab || ''}`);
            if (tab) tab.click();
        });
    });

    document.querySelectorAll('[data-mode-story-filter-group]').forEach((group) => {
        const buttons = [...group.querySelectorAll('[data-mode-story-filter]')];
        const section = group.closest('.rush-events');
        const items = [...(section?.querySelectorAll('[data-mode-story-filter-list] [data-mode-story-kind]') || [])];
        if (!buttons.length || !items.length) return;
        buttons.forEach((button) => button.addEventListener('click', () => {
            const filter = button.dataset.modeStoryFilter || 'all';
            buttons.forEach((item) => item.setAttribute('aria-pressed', String(item === button)));
            items.forEach((item) => { item.hidden = filter !== 'all' && item.dataset.modeStoryKind !== filter; });
        }));
    });

    document.querySelectorAll('[data-mode-story-map]').forEach((map) => {
        const points = [...map.querySelectorAll('[data-mode-story-point]')];
        const output = map.closest('[data-mode-story]')?.querySelector('[data-mode-story-point-output]');
        if (!points.length || !output) return;

        const activate = (point, moveFocus = false) => {
            points.forEach((item) => {
                const selected = item === point;
                item.setAttribute('aria-pressed', String(selected));
                item.tabIndex = selected ? 0 : -1;
            });
            const title = document.createElement('strong');
            title.textContent = `${String(points.indexOf(point) + 1).padStart(2, '0')} · ${point.dataset.title || ''}`;
            const copy = document.createElement('span');
            copy.textContent = point.dataset.copy || '';
            output.replaceChildren(title, copy);
            if (moveFocus) point.focus();
        };

        points.forEach((point, index) => {
            point.addEventListener('click', () => activate(point));
            point.addEventListener('keydown', (event) => {
                let next = index;
                if (event.key === 'ArrowRight' || event.key === 'ArrowDown') next = (index + 1) % points.length;
                else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') next = (index - 1 + points.length) % points.length;
                else if (event.key === 'Home') next = 0;
                else if (event.key === 'End') next = points.length - 1;
                else return;
                event.preventDefault();
                activate(points[next], true);
            });
        });

        activate(points.find((point) => point.getAttribute('aria-pressed') === 'true') || points[0]);
    });
}

function initForms() {
    $$('[data-placeholder-auth]').forEach((button) => button.addEventListener('click', () => showToast(button.dataset.authMessage || 'Цей спосіб входу поки не підключений.')));
    $$('[data-subscribe]').forEach((form) => form.addEventListener('submit', (event) => { event.preventDefault(); showToast('Підписку буде збережено після підключення newsletter backend.'); }));
}

function initKraiDialogs() {
    const dialog = $('[data-krai-dialog]');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    const title = $('[data-krai-dialog-title]', dialog);
    const description = $('[data-krai-dialog-description]', dialog);
    const eyebrow = $('[data-krai-dialog-eyebrow]', dialog);
    const contactActions = $('[data-krai-dialog-contact-actions]', dialog);
    const gameContent = $('[data-krai-dialog-game-content]', dialog);
    const emailLink = $('[data-krai-dialog-email]', dialog);
    let opener = null;

    const openContact = (trigger) => {
        opener = trigger;
        title.textContent = uiText('Система звернень тимчасово вимкнена', 'The website ticket system is currently disabled');
        description.textContent = uiText(
            'Створити тікет на сайті зараз не можна. Щоб зв’язатися з командою KRAI NETWORK, напиши на support@krai.network або приєднайся до нашого Discord і звернися до власника мережі.',
            'You cannot create a ticket on the website right now. To contact KRAI NETWORK, email support@krai.network or join our Discord and contact the network owner.'
        );
        eyebrow.textContent = uiText('ПІДТРИМКА', 'SUPPORT');
        contactActions.hidden = false;
        gameContent.hidden = true;
        const baseMailto = emailLink.dataset.mailto || emailLink.getAttribute('href');
        const subject = trigger?.dataset.contactSubject || '';
        emailLink.href = subject ? `${baseMailto}?subject=${encodeURIComponent(subject)}` : baseMailto;
        if (!dialog.open) dialog.showModal();
    };

    const openGame = (trigger) => {
        opener = trigger;
        title.textContent = trigger.dataset.gameName || '';
        description.textContent = trigger.dataset.gameSummary || '';
        eyebrow.textContent = uiText('ПРО ГРУ', 'ABOUT THE GAME');
        $('[data-krai-game-creator]', dialog).textContent = trigger.dataset.gameCreator || '';
        $('[data-krai-game-developer]', dialog).textContent = trigger.dataset.gameDeveloper || '';
        $('[data-krai-game-publisher]', dialog).textContent = trigger.dataset.gamePublisher || '';
        gameContent.hidden = false;
        contactActions.hidden = true;
        const source = $('[data-krai-game-source]', dialog);
        source.href = trigger.dataset.gameSource || '#';
        if (!dialog.open) dialog.showModal();
    };

    emailLink.dataset.mailto = emailLink.getAttribute('href');
    $$('[data-krai-dialog-close]', dialog).forEach((button) => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => {
        if (opener?.isConnected) opener.focus({ preventScroll: true });
        opener = null;
    });
    document.addEventListener('click', (event) => {
        const gameTrigger = event.target.closest('[data-game-info]');
        if (gameTrigger) {
            event.preventDefault();
            openGame(gameTrigger);
            return;
        }

        const contactTrigger = event.target.closest('[data-contact-modal]');
        if (contactTrigger) {
            event.preventDefault();
            openContact(contactTrigger);
            return;
        }

        const link = event.target.closest('a[href]');
        if (!link) return;
        let targetUrl;
        try { targetUrl = new URL(link.href, window.location.href); } catch { return; }
        if (targetUrl.origin !== window.location.origin || !/(?:^|\/)(?:en\/)?support\/?$/i.test(targetUrl.pathname)) return;
        event.preventDefault();
        openContact(link);
    });
}

function initSiteMaintenanceScreen() {
    $('[data-site-maintenance-screen]')?.focus({ preventScroll: true });
}

function boot() {
    initMenu();
    initCookieConsent();
    initMotion();
    initCopy();
    initFavorites();
    initServerFilters();
    initStore();
    initPayment();
    initCartGuard();
    initAccordions();
    initNews();
    initCharts();
    initMonitoringPolling();
    initPromo();
    initNetworkSphere();
    initFooterGlobe();
    initSliders();
    initModeReveal();
    initModeAmbient();
    initModeWorldPreviews();
    initGameCoverMedia();
    initModeStory();
    initForms();
    initKraiDialogs();
    initSiteMaintenanceScreen();
    renderCart();
}

document.addEventListener('DOMContentLoaded', boot);
