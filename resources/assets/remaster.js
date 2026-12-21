const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>Array.from(r.querySelectorAll(s));
const uiText=(uk,en)=>document.documentElement.lang==='en'?en:uk;
const CART_KEY='krai-network-cart-v2';
const reducedMotion=matchMedia('(prefers-reduced-motion: reduce)').matches;
function showToast(message){const el=$('[data-toast]');if(!el)return;el.textContent=message;el.classList.add('is-visible');clearTimeout(showToast.timer);showToast.timer=setTimeout(()=>el.classList.remove('is-visible'),3200);}
const menu=$('[data-nav-dialog]'), opener=$('[data-nav-open]');
opener?.addEventListener('click',()=>{menu.showModal();opener.setAttribute('aria-expanded','true');});
$('[data-nav-close]')?.addEventListener('click',()=>menu.close());
menu?.addEventListener('close',()=>{opener.setAttribute('aria-expanded','false');opener.focus();});
menu?.addEventListener('click',e=>{if(e.target===menu){const r=menu.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)menu.close();}});
$$('[data-copy]').forEach(button=>button.addEventListener('click',async()=>{const value=button.dataset.copy;try{if(navigator.clipboard?.writeText){await navigator.clipboard.writeText(value);}else{const input=document.createElement('textarea');input.value=value;input.style.position='fixed';input.style.opacity='0';document.body.append(input);input.select();const copied=document.execCommand('copy');input.remove();button.focus();if(!copied)throw new Error('copy');}showToast(uiText('Адресу скопійовано','Address copied'));}catch{showToast(uiText('Не вдалося скопіювати. Адреса: ','Could not copy. Address: ')+value);}}));
const track=$('[data-mode-track]');
if(track){const first=track.querySelector('.rm-mode-card--featured');if(innerWidth<=850&&first)track.scrollLeft=first.offsetLeft-(innerWidth-first.offsetWidth)/2;}
for(const [selector,direction] of [['[data-carousel-prev]',-1],['[data-carousel-next]',1]]) $(selector)?.addEventListener('click',()=>track?.scrollBy({left:direction*(track.querySelector('a').offsetWidth+22),behavior:reducedMotion?'instant':'smooth'}));
track?.addEventListener('keydown',e=>{if(e.target!==track||!['ArrowLeft','ArrowRight'].includes(e.key))return;e.preventDefault();track.scrollBy({left:(e.key==='ArrowLeft'?-1:1)*(track.querySelector('a').offsetWidth+22),behavior:reducedMotion?'instant':'smooth'});});

// Analytics is loaded only after an explicit choice; a local preview has no measurement ID.
const analyticsId=document.body.dataset.analyticsId||'', consentKey='krai-cookie-consent-v2';
const consentBanner=$('[data-cookie-consent]');let analyticsLoaded=false;
function grantAnalytics(){if(!analyticsId||analyticsLoaded)return;analyticsLoaded=true;window.dataLayer=window.dataLayer||[];window.gtag=function(){window.dataLayer.push(arguments)};window.gtag('consent','default',{analytics_storage:'granted',ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied'});window.gtag('js',new Date());window.gtag('config',analyticsId);const script=document.createElement('script');script.async=true;script.src='https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(analyticsId);document.head.append(script);}
function readConsent(){try{return JSON.parse(localStorage.getItem(consentKey)||'null')?.choice}catch{return null}}
function setConsent(choice){try{localStorage.setItem(consentKey,JSON.stringify({version:2,choice,savedAt:new Date().toISOString()}))}catch{}if(choice==='all')grantAnalytics();else window.gtag?.('consent','update',{analytics_storage:'denied'});if(consentBanner)consentBanner.hidden=true;}
if(analyticsId&&consentBanner){const choice=readConsent();if(choice==='all')grantAnalytics();else if(choice!=='necessary')consentBanner.hidden=false;}
$('[data-cookie-accept]')?.addEventListener('click',()=>setConsent('all'));$('[data-cookie-necessary]')?.addEventListener('click',()=>setConsent('necessary'));
$$('[data-cookie-settings]').forEach(el=>el.addEventListener('click',()=>{if(!consentBanner)return;if(!analyticsId){showToast(uiText('Використовуються лише необхідні cookies.','Only necessary cookies are used.'));return}consentBanner.hidden=false;consentBanner.querySelector('button')?.focus();}));
const contact=$('[data-krai-dialog]');
$$('[data-contact-modal]').forEach(link=>link.addEventListener('click',e=>{if(!contact)return;e.preventDefault();$('[data-krai-dialog-title]',contact).textContent=uiText('Напиши команді KRAI','Contact the KRAI team');$('[data-krai-dialog-description]',contact).textContent=uiText('Ми на зв’язку поштою та в Discord. Обери зручний спосіб.','Find us by email or on Discord. Choose what works for you.');$('[data-krai-dialog-contact-actions]',contact).hidden=false;contact.showModal();}));
$$('[data-krai-dialog-close]').forEach(b=>b.addEventListener('click',()=>contact?.close()));
contact?.addEventListener('click',e=>{if(e.target===contact){const r=contact.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)contact.close();}});

const globeDialog = document.querySelector('[data-globe-dialog]');
const globeButton = document.querySelector('[data-globe-open]');
if (globeDialog && globeButton && typeof globeDialog.showModal === 'function') {
    let globe;
    globeButton.hidden = false;
    globeButton.addEventListener('click', () => {
        globeDialog.showModal();
        globe ??= import('./remaster-sphere.js').then(module => module.initSphere()).catch(() => {
            globe = null;
        });
    });
    globeDialog.addEventListener('click', event => {
        if (event.target === globeDialog) globeDialog.close();
    });
    globeDialog.addEventListener('close', () => globeButton.focus());
}

if(document.documentElement.dataset.seasonalTheme){const start=()=>import('./remaster-season.js').then(m=>m.initSeason()).catch(()=>{});const defer=()=>{if('requestIdleCallback' in window)requestIdleCallback(start,{timeout:1800});else setTimeout(start,0)};if(document.readyState==='complete')defer();else window.addEventListener('load',defer,{once:true});}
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
    try { localStorage.setItem(CART_KEY, JSON.stringify(normalizeCart(cart))); } catch { showToast(uiText('Кошик недоступний: дозволь локальне сховище у браузері.','Cart unavailable: allow local storage in your browser.')); return; }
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
// Native rule disclosures also open when a shared link points to a nested rule.
function openRuleHash(){let id;try{id=decodeURIComponent(location.hash.slice(1))}catch{return}const target=id&&document.getElementById(id);if(!target)return;for(let el=target;el;el=el.parentElement)if(el.tagName==='DETAILS')el.open=true;}
openRuleHash();window.addEventListener('hashchange',openRuleHash);
if(document.body.dataset.legacyPrivate !== '1'){
initCartGuard();renderCart();
$$('[data-add-cart]').forEach(button=>button.addEventListener('click',()=>addToCart({key:button.dataset.key,name:button.dataset.name,price:Number(button.dataset.price),image:button.dataset.image})));
}
