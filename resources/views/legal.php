<div class="atlas-inner atlas-legal">
<?php

$isEnglish = ($locale ?? 'uk') === 'en';
$updatedAt = '21.09.2026';
$legalMeta = [
    'privacy' => $isEnglish ? ['Privacy policy', 'How KRAI NETWORK handles account data, website sessions, support requests, and optional analytics. Contact us about your privacy choices.'] : ['Політика приватності', 'Як KRAI NETWORK обробляє дані акаунта, сеанси сайту, звернення та необов’язкову аналітику. Контакти для питань щодо приватності.'],
    'terms' => $isEnglish ? ['Terms of use', 'Terms for using the KRAI NETWORK website, accounts, game services, and community features, including store availability and support contacts.'] : ['Умови користування', 'Умови користування сайтом, акаунтом, ігровими сервісами та спільнотою KRAI NETWORK. Доступність магазину й контакти підтримки.'],
    'cookies' => $isEnglish ? ['Cookies and privacy choices', 'Learn which cookies KRAI NETWORK uses for sessions and security, how optional analytics works, and how to change your cookie preferences.'] : ['Файли cookies та вибір приватності', 'Які cookies використовує KRAI NETWORK для сеансів і безпеки, як працює необов’язкова аналітика та як змінити свої налаштування cookies.'],
];
[$title, $description] = $legalMeta[$pageSlug] ?? $legalMeta['privacy'];

$legalSections = [
    'uk' => [
        'privacy' => [
            ['title' => '1. Хто відповідає за дані', 'paragraphs' => [
                'Оператором сайту, сервісів і спільноти KRAI NETWORK є команда KRAI NETWORK. Якщо для окремого сервісу буде визначено іншу юридичну особу або платіжного партнера, відповідна інформація буде вказана до початку користування таким сервісом.',
                'З питань щодо персональних даних звертайся на support@krai.network. У зверненні не надсилай пароль, токени авторизації чи платіжні реквізити.'
            ]],
            ['title' => '2. Які дані ми можемо обробляти', 'paragraphs' => [
                'Залежно від того, якими функціями ти користуєшся, це можуть бути email, нікнейм, ідентифікатор Discord або Steam, Minecraft-нікнейм, локаль сайту, дані профілю та статус підтвердження email.',
                'Для безпеки та роботи сервісів можуть фіксуватися IP-адреса, user-agent, технічні журнали, ідентифікатори сесій, час входу, дії в акаунті, дані звернень до підтримки та службові записи адміністративних дій.',
                'Кошик і список обраного зберігаються локально у браузері. Ми не отримуємо їхній вміст, доки він не буде переданий тобою під час оформлення або звернення. Якщо ти погоджуєшся на необов’язкову аналітику, Google Analytics 4 може отримувати технічні та агреговані дані про відвідування сайту.'
            ]],
            ['title' => '3. Для чого це потрібно', 'paragraphs' => [
                'Ми використовуємо дані для створення та захисту акаунта, входу через доступні провайдери, роботи ігрових сервісів, обробки звернень, запобігання шахрайству й зловживанням, ведення технічних журналів та виконання вимог законодавства.',
                'Підставою обробки може бути виконання угоди з користувачем, законний інтерес щодо безпеки та стабільності мережі, виконання юридичного обов’язку або твоя згода, якщо вона потрібна для необов’язкової функції, зокрема для аналітики.'
            ]],
            ['title' => '4. Кому дані можуть передаватися', 'paragraphs' => [
                'Ми не продаємо персональні дані. Доступ до них можуть отримувати лише залучені постачальники хостингу, поштової інфраструктури, авторизації, моніторингу безпеки та підтримки — тільки в обсязі, потрібному для роботи відповідної функції.',
                'Переходячи на Discord, Steam або інший зовнішній сервіс, ти взаємодієш із його оператором за його власними правилами та політикою конфіденційності. Дані можуть бути розкриті державним органам лише у випадках і порядку, передбачених законом.'
            ]],
            ['title' => '5. Строк зберігання та безпека', 'paragraphs' => [
                'Дані зберігаються не довше, ніж це потрібно для відповідної мети, роботи акаунта, розгляду звернення, захисту прав мережі або виконання юридичних обов’язків. Після цього вони видаляються, знеособлюються або обмежуються, якщо інше не вимагає закон.',
                'Ми застосовуємо контроль доступу, захищені сесії, CSRF-захист, обмеження дій і журнали безпеки. Жоден спосіб передавання через інтернет не може гарантувати абсолютну безпеку, тому не передавай секрети через публічні канали.'
            ]],
            ['title' => '6. Твої права', 'paragraphs' => [
                'Ти можеш попросити повідомити, які твої дані обробляються, виправити неточності, видалити дані у випадках, передбачених законом, відкликати згоду на необов’язкову обробку або поставити запитання щодо її використання.',
                'Для захисту акаунта ми можемо попросити підтвердити особу. Надішли запит на support@krai.network із темою «Персональні дані». Якщо відповідь не вирішила питання, ти маєш право звернутися до уповноваженого органу із захисту персональних даних.'
            ]],
            ['title' => '7. Оновлення політики', 'paragraphs' => [
                'Ми можемо змінювати цю політику, якщо змінюється функціональність, законодавство або спосіб обробки даних. Актуальна версія завжди доступна на цій сторінці, а про суттєві зміни ми повідомлятимемо через сайт або офіційні канали KRAI NETWORK.'
            ]],
        ],
        'terms' => [
            ['title' => '1. Загальні положення', 'paragraphs' => [
                'Ця Угода користувача визначає правила доступу до сайту KRAI NETWORK, ігрових серверів, акаунта, підтримки, Discord-спільноти та пов’язаних сервісів. Користуючись ними, ти підтверджуєш, що прочитав і приймаєш цю Угоду.',
                'Для окремого сервера або події можуть діяти додаткові правила. Вони є частиною умов користування відповідним сервісом і не скасовують загальні правила мережі.'
            ]],
            ['title' => '2. Акаунт і доступ', 'paragraphs' => [
                'Користувач відповідає за актуальність даних акаунта та збереження доступу до пошти, Discord, Steam або іншого підключеного способу входу. Не передавай пароль, код підтвердження, токен чи сесію іншій особі.',
                'Ми можемо тимчасово обмежити або припинити доступ до акаунта, сайту, сервера чи спільноти, якщо це потрібно для безпеки, розслідування порушення, захисту інших гравців або виконання вимог закону.'
            ]],
            ['title' => '3. Правила та модерація', 'paragraphs' => [
                'До цієї Угоди входять Правила KRAI NETWORK, правила конкретного сервера та правила офіційної Discord-спільноти. Заборонені шахрайство, крадіжка акаунтів, обхід блокувань, експлуатація вразливостей, шкідливі дії та поведінка, що створює ризик для інших.',
                'Адміністрація може застосовувати попередження, обмеження чату, тимчасове або постійне блокування, вилучення отриманих через порушення переваг та інші пропорційні заходи. Рішення можна оскаржити через офіційний канал підтримки.'
            ]],
            ['title' => '4. Користувацький контент', 'paragraphs' => [
                'Ти зберігаєш права на власні повідомлення, зображення та інші матеріали, які розміщуєш у сервісах. Ти дозволяєш KRAI NETWORK зберігати, відображати та технічно обробляти їх у межах роботи сайту, підтримки, модерації та спільноти.',
                'Не публікуй чужі персональні дані, матеріали, на які не маєш права, шкідливі файли, шахрайські посилання, незаконний або небезпечний контент.'
            ]],
            ['title' => '5. Магазин і цифрові послуги', 'paragraphs' => [
                'На момент публікації цієї Угоди реальні платежі та автоматичне зарахування товарів на сайті вимкнені. Кошик може бути доступний для попереднього вибору, але він не підтверджує оплату або отримання привілею.',
                'До запуску платіжної функції ми окремо опублікуємо актуальні ціни, опис цифрового товару, умови отримання, повернення та реквізити оператора. Умови оплати не можуть змінюватися приховано після підтвердження замовлення.'
            ]],
            ['title' => '6. Доступність і відповідальність', 'paragraphs' => [
                'Сайт, сервери та окремі функції можуть бути недоступні через технічні роботи, оновлення, атаки, помилки сторонніх постачальників або інші обставини. Ми намагаємося відновлювати роботу, але не обіцяємо безперервну доступність кожної функції.',
                'Ігрові результати, обмін між гравцями, втрата прогресу через порушення правил або власні дії користувача відбуваються на його ризик у межах закону. Адміністрація не є стороною приватних угод між гравцями.'
            ]],
            ['title' => '7. Зміни та контакти', 'paragraphs' => [
                'Ми можемо оновлювати Угоду разом із розвитком мережі. Продовження користування після публікації нової редакції означає прийняття змін. Якщо ти не погоджуєшся з умовами, припини користування сервісами та звернися до support@krai.network.'
            ]],
        ],
        'cookies' => [
            ['title' => '1. Що таке cookies', 'paragraphs' => [
                'Cookies — це невеликі файли або значення, які сайт зберігає у браузері. Вони допомагають підтримувати сесію, безпеку форм і вибір користувача. Локальне сховище браузера — окремий механізм, але ми описуємо його тут, щоб інформація була повною.'
            ]],
            ['title' => '2. Що використовується на KRAI NETWORK', 'paragraphs' => [
                'Необхідні cookies: krai_network_session підтримує серверну сесію, авторизацію та CSRF-захист; краще не блокувати її, інакше вхід і захищені форми можуть не працювати. Cookie krai_remember створюється лише після вибору «Запам’ятати мене» та потрібна для відновлення входу.',
                'Налаштування: вибір у банері зберігається в localStorage браузера під технічним ключем. Кошик і обране також зберігаються локально у браузері та не є рекламними трекерами.',
                'Аналітика: за згодою «Прийняти» завантажується Google Analytics 4 для статистики відвідувань, переглядів сторінок, прокручування та вихідних переходів. Вона не завантажується, якщо обрано «Тільки необхідні». Рекламні cookies і рекламна персоналізація KRAI NETWORK не підключає.'
            ]],
            ['title' => '3. Згода та банер', 'paragraphs' => [
                'Під час першого входу на сайт з’являється статичний банер у нижній частині вікна. Ти можеш прийняти всі запропоновані необов’язкові cookies або залишити лише необхідні. Відмова від необов’язкових cookies не повинна блокувати доступ до основного вмісту сайту.',
                'Необхідні cookies можуть використовуватися без окремої згоди, якщо без них неможливо надати запитану функцію. Твій вибір не передається рекламним мережам і може бути змінений у будь-який момент.'
            ]],
            ['title' => '4. Як змінити вибір', 'paragraphs' => [
                'Натисни «Змінити вибір cookies» на цій сторінці, щоб знову відкрити банер. Також можна очистити cookies та localStorage у налаштуваннях браузера. Після очищення сайт попросить підтвердити вибір повторно, а локальний кошик і обране можуть бути втрачені.',
                'Під час переходу на Discord, Steam, платіжний або інший зовнішній сервіс його оператор може встановлювати власні cookies за власною політикою.'
            ]],
            ['title' => '5. Оновлення', 'paragraphs' => [
                'Ми можемо змінити перелік cookies через нову функцію або зміну постачальника. Актуальний перелік і дата оновлення завжди доступні на цій сторінці.'
            ]],
        ],
    ],
    'en' => [
        'privacy' => [
            ['title' => '1. Who is responsible for your data', 'paragraphs' => ['KRAI NETWORK operates this website, services and community. If a separate legal entity or payment partner is responsible for a specific service, that information will be shown before you use it.', 'For privacy questions, contact support@krai.network. Do not send passwords, authentication tokens or payment details in a support request.']],
            ['title' => '2. Data we may process', 'paragraphs' => ['Depending on the features you use, this may include your email, username, Discord or Steam identifier, Minecraft nickname, locale, profile data and email-verification status.', 'For security and service operation, we may record IP address, user agent, technical logs, session identifiers, login time, account actions, support requests and administrative audit records.', 'Your cart and favourites are stored locally in your browser. We do not receive their contents unless you submit them through a service or support request. If you consent to optional analytics, Google Analytics 4 may receive technical and aggregated website-visit data.']],
            ['title' => '3. Why we use it', 'paragraphs' => ['We use data to create and protect accounts, provide sign-in methods, operate game services, handle support requests, prevent fraud and abuse, understand website usage and comply with legal obligations.', 'The legal basis may be performance of the user agreement, legitimate interest in security and network stability, a legal obligation or your consent where consent is required for an optional feature, including analytics.']],
            ['title' => '4. Who may receive data', 'paragraphs' => ['We do not sell personal data. Access may be provided to hosting, email, authentication, security and support providers only to the extent required for the relevant function.', 'When you open Discord, Steam or another external service, you interact with its operator under its own privacy policy. Data may be disclosed to public authorities only where required by law.']],
            ['title' => '5. Retention and security', 'paragraphs' => ['We keep data only as long as needed for the relevant purpose, account operation, support handling, protection of the network or legal obligations. After that, it is deleted, anonymised or restricted unless the law requires otherwise.', 'We use access controls, protected sessions, CSRF protection, action limits and security logs. No internet transmission method can guarantee absolute security, so do not share secrets through public channels.']],
            ['title' => '6. Your rights', 'paragraphs' => ['You may ask what data we process, request correction, request deletion where the law allows it, withdraw consent for optional processing or ask questions about its use.', 'To protect accounts, we may ask you to verify your identity. Contact support@krai.network with the subject “Personal data”.']],
            ['title' => '7. Updates', 'paragraphs' => ['We may update this policy when functionality, law or data processing changes. The current version is always available on this page; significant changes may also be announced through KRAI NETWORK channels.']],
        ],
        'terms' => [
            ['title' => '1. General terms', 'paragraphs' => ['These Terms govern access to the KRAI NETWORK website, game servers, account, support, Discord community and connected services. By using them, you confirm that you have read and accepted these Terms.', 'A specific server or event may have additional rules. They form part of the conditions for that service and do not cancel the general network rules.']],
            ['title' => '2. Account and access', 'paragraphs' => ['You are responsible for keeping account details accurate and protecting access to your email, Discord, Steam or another sign-in method. Do not share passwords, verification codes, tokens or sessions.', 'We may temporarily restrict or suspend an account, website, server or community access when needed for security, investigation of a violation, protection of other players or legal compliance.']],
            ['title' => '3. Rules and moderation', 'paragraphs' => ['These Terms include the KRAI NETWORK rules, specific server rules and official Discord rules. Fraud, account theft, ban evasion, vulnerability abuse, harmful actions and conduct that creates risk for others are prohibited.', 'Moderation may apply warnings, chat limits, temporary or permanent bans, removal of advantages obtained through violations and other proportionate measures. Decisions may be appealed through official support.']],
            ['title' => '4. User content', 'paragraphs' => ['You retain rights to messages, images and other material you publish. You allow KRAI NETWORK to store, display and technically process it as needed for the website, support, moderation and community.', 'Do not publish other people’s personal data, material you do not have rights to, malicious files, scam links or unlawful and dangerous content.']],
            ['title' => '5. Store and digital services', 'paragraphs' => ['At the date of this version, real payments and automatic delivery of store products are disabled. A cart may be available for planning, but it does not confirm payment or delivery of a benefit.', 'Before payments launch, we will publish current prices, digital-product details, delivery and refund terms, and the operator’s details. Payment terms may not be changed secretly after order confirmation.']],
            ['title' => '6. Availability and liability', 'paragraphs' => ['The website, servers and individual features may be unavailable because of maintenance, updates, attacks, third-party failures or other circumstances. We work to restore service but cannot promise uninterrupted availability.', 'Game outcomes, player-to-player exchanges and progress lost through a violation or the user’s own actions are at the user’s risk within the limits of law. The administration is not a party to private deals between players.']],
            ['title' => '7. Changes and contact', 'paragraphs' => ['We may update these Terms as the network develops. Continued use after a new version is published means acceptance of the changes. If you disagree, stop using the services and contact support@krai.network.']],
        ],
        'cookies' => [
            ['title' => '1. What cookies are', 'paragraphs' => ['Cookies are small files or values stored by a website in your browser. They help maintain a session, protect forms and remember your choice. Browser local storage is a separate mechanism, but it is described here for completeness.']],
            ['title' => '2. What KRAI NETWORK uses', 'paragraphs' => ['Necessary cookies: krai_network_session supports the server session, authentication and CSRF protection. The krai_remember cookie is created only when you choose “Remember me” and is used to restore sign-in.', 'Preferences: the cookie-banner choice is stored in browser local storage. The cart and favourites are also stored locally and are not advertising trackers.', 'Analytics: after you choose “Accept”, Google Analytics 4 loads to measure visits, page views, scrolling and outbound clicks. It does not load when you choose “Only necessary”. KRAI NETWORK does not use advertising cookies or ad personalisation.']],
            ['title' => '3. Consent and the banner', 'paragraphs' => ['On your first visit, a fixed banner appears at the bottom of the viewport. You can accept optional cookies or keep only necessary cookies. Refusing optional cookies should not block access to the main website content.', 'Necessary cookies may be used without separate consent where they are required to provide a requested feature. Your choice is not shared with advertising networks and can be changed at any time.']],
            ['title' => '4. Changing your choice', 'paragraphs' => ['Use “Change cookie settings” on this page to open the banner again. You can also clear cookies and local storage in your browser. After clearing them, the site will ask for your choice again and your local cart or favourites may be lost.', 'When you visit Discord, Steam, a payment provider or another external service, its operator may use its own cookies under its own policy.']],
            ['title' => '5. Updates', 'paragraphs' => ['We may change the cookie list when a feature or provider changes. The current list and update date are available on this page.']],
        ],
    ],
];

$sections = $legalSections[$isEnglish ? 'en' : 'uk'][$pageSlug] ?? $legalSections[$isEnglish ? 'en' : 'uk']['privacy'];
if ($pageSlug === 'privacy') {
    $sections[1]['paragraphs'][] = $isEnglish
        ? 'When you submit a team application or cooperation proposal through the careers or opportunities forms, we store the information you provide: name, contact, optional portfolio, experience, availability or project details, your message, locale and the recorded consent version and time. If you are signed in, the submission may be linked to your account. Access is limited to team members authorised to review applications. There are no file uploads or automatic email or Discord submissions from this form. To withdraw your application or ask for deletion, contact support@krai.network and identify the submission; we may need to verify the request.'
        : 'Коли ти подаєш заявку в команду або пропозицію співпраці через форми вакансій чи можливостей, ми зберігаємо надані тобою дані: ім’я, контакт, необов’язкові портфоліо, досвід, доступність чи опис проєкту, повідомлення, мову та версію і час згоди. Якщо ти увійшов до акаунта, заявка може бути пов’язана з ним. Доступ мають лише учасники команди, уповноважені розглядати заявки. Форма не завантажує файлів і не надсилає автоматичних повідомлень на email чи в Discord. Щоб відкликати заявку або попросити видалення, напиши на support@krai.network і вкажи, про яку заявку йдеться; може знадобитися перевірка звернення.';
    $sections[1]['paragraphs'][] = $isEnglish
        ? 'Partnership applications are a separate form linked to your signed-in account. They store your name, reply contact, project name, optional links and audience information, proposal, review status and submission time. The authorised team uses this information to review and respond. To add details, withdraw your proposal or request deletion, contact support@krai.network and include the application reference. No public partner status is granted automatically.'
        : 'Заявка на партнерство — окрема форма, пов’язана з акаунтом, до якого ти увійшов. Вона зберігає ім’я, контакт для відповіді, назву проєкту, необов’язкові посилання й інформацію про аудиторію, пропозицію, статус розгляду та час надсилання. Уповноважена команда використовує ці дані для розгляду й відповіді. Щоб додати деталі, відкликати пропозицію або попросити видалення, напиши на support@krai.network і вкажи номер заявки. Публічний статус партнера не надається автоматично.';
}
?>
<section class="page-hero">
    <div class="shell">
        <span class="eyebrow"><?= e($isEnglish ? 'KRAI NETWORK legal' : 'KRAI NETWORK · правова інформація') ?></span>
        <h1><?= e($title) ?></h1>
        <p><?= e($description) ?></p>
    </div>
</section>
<section class="section page-section">
    <div class="shell atlas-legal-layout"><nav class="atlas-legal-nav" aria-label="<?= e($isEnglish ? 'Document sections' : 'Розділи документа') ?>"><?php foreach ($sections as $index => $section): ?><a href="#legal-<?= $index + 1 ?>"><?= e($section['title']) ?></a><?php endforeach; ?></nav>
        <article class="legal-card rm-card rm-reading-width">
            <?php foreach ($sections as $index => $section): ?>
                <h2 id="legal-<?= $index + 1 ?>"><?= e($section['title']) ?></h2>
                <?php foreach ($section['paragraphs'] as $paragraph): ?><p><?= e($paragraph) ?></p><?php endforeach; ?>
            <?php endforeach; ?>
            <?php if ($pageSlug === 'cookies'): ?>
                <div class="cookie-preferences">
                    <strong><?= e($isEnglish ? 'Cookie choice' : 'Вибір cookies') ?></strong>
                    <p><?= e($isEnglish ? 'Open the banner again to change your choice.' : 'Відкрий банер ще раз, щоб змінити свій вибір.') ?></p>
                    <button class="button button-ghost" type="button" data-cookie-settings><?= e($isEnglish ? 'Change cookie settings' : 'Змінити вибір cookies') ?></button>
                </div>
            <?php endif; ?>
            <p class="legal-updated"><strong><?= e($isEnglish ? 'Last updated:' : 'Останнє оновлення:') ?></strong> <?= e($updatedAt) ?>. <?= e($isEnglish ? 'Questions: ' : 'Питання: ') ?><a class="text-link" href="mailto:<?= e(site_support_email()) ?>"><?= e(site_support_email()) ?></a>.</p>
        </article>
    </div>
</section>

</div>
