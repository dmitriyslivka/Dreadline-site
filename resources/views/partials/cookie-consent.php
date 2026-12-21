<aside class="cookie-consent" data-cookie-consent hidden role="dialog" aria-labelledby="cookie-consent-title" aria-describedby="cookie-consent-description">
    <div class="cookie-consent__copy">
        <span class="eyebrow"><?= e($locale === 'en' ? 'Privacy choices' : 'Конфіденційність') ?></span>
        <h2 id="cookie-consent-title"><?= e($locale === 'en' ? 'Choose how cookies work' : 'Обери, як працюють cookies') ?></h2>
        <p id="cookie-consent-description"><?= e($locale === 'en' ? 'We use necessary cookies for sessions and security. If you choose “Accept”, Google Analytics 4 will also collect website visit statistics.' : 'Ми використовуємо необхідні cookies для сесій і безпеки. Якщо натиснеш «Прийняти», Google Analytics 4 також збиратиме статистику відвідувань сайту.') ?></p>
        <a class="cookie-consent__link" href="<?= e(path_url('/cookies')) ?>"><?= e($locale === 'en' ? 'Read the Cookies policy' : 'Прочитати політику Cookies') ?></a>
    </div>
    <div class="cookie-consent__actions">
        <button class="button button-ghost" type="button" data-cookie-necessary><?= e($locale === 'en' ? 'Only necessary' : 'Тільки необхідні') ?></button>
        <button class="button button-primary" type="button" data-cookie-accept><?= e($locale === 'en' ? 'Accept' : 'Прийняти') ?></button>
    </div>
</aside>
