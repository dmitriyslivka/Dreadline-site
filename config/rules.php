<?php

declare(strict_types=1);

/*
 * Canonical network-wide rules imported read-only from the KRAI NETWORK
 * Discord rules channel. Rules are intentionally kept outside content.php so
 * game-specific server data cannot silently change the rules for the network.
 */
return [
    'version' => '1.1',
    'source' => 'Discord • #📜・правила',
    'published_at' => '17.09.2026',
    'uk' => [
        'eyebrow' => 'Офіційні правила спільноти',
        'title' => 'Правила KRAI NETWORK',
        'description' => 'Перебування на сервері означає згоду з цими правилами та правилами Discord. Їхня мета — зберегти безпечне, чесне й комфортне середовище для всіх учасників.',
        'notice_title' => 'Перед активною участю',
        'notice' => 'Ознайомтеся з актуальною редакцією правил. Адміністрація може оновлювати їх, якщо цього потребує безпека або розвиток спільноти.',
        'warning' => 'Відсутність окремого пункту не означає дозвіл на очевидно шкідливі дії. Адміністрація має право втрутитися, якщо поведінка шкодить учасникам, серверу або репутації KRAI NETWORK.',
        'principle' => 'Грай, спілкуйся та залишайся людиною.',
        'signature' => 'Україна — наш KRAI.',
        'categories' => [
            [
                'id' => 'general',
                'number' => '1',
                'title' => 'Загальні правила',
                'description' => 'Правила спільноти KRAI NETWORK, які діють для всіх учасників і напрямів мережі.',
            ],
            [
                'id' => 'minecraft-anarchy-plus',
                'number' => '2',
                'title' => 'Правила MC | Анархія Plus',
                'description' => 'PvP, рейди, привати, економіка, рейтинги та перевірки програмного забезпечення на режимі.',
            ],
        ],
        'items' => [
            [
                'code' => '1',
                'category' => 'Загальні правила та спілкування',
                'title' => 'Загальні положення',
                'items' => [
                    'Незнання правил не звільняє від відповідальності. Користувач повинен стежити за актуальною редакцією.',
                    'Перебування на сервері означає згоду з правилами KRAI NETWORK і Discord.',
                    'Заборонено навмисно шукати лазівки, маніпулювати формулюваннями та обходити покарання через нові, чужі або альтернативні акаунти, зміну ніку, VPN чи проксі.',
                    'Заборонено видавати себе за власника, адміністрацію, модерацію, розробників, підтримку, партнерів або офіційних представників KRAI NETWORK.',
                    'Ніки, аватарки, банери та статуси, створені для введення людей в оману, можуть бути примусово змінені.',
                    'Внутрішні логи, приватні докази, персональні дані та методи роботи систем безпеки не підлягають публічному розкриттю.',
                    'Рішення модератора можна оскаржити через встановлений канал підтримки.',
                ],
            ],
            [
                'code' => '2',
                'category' => 'Загальні правила та спілкування',
                'title' => 'Спілкування та поведінка',
                'items' => [
                    'Заборонені образи, приниження, систематичне цькування, погрози, переслідування та навмисні провокації.',
                    'Дружні жарти допустимі, якщо вони прийнятні для всіх учасників ситуації. Прохання припинити небажану поведінку потрібно поважати.',
                    'Заборонено розпалювати конфлікти, організовувати масове цькування або переносити особисті сварки на весь сервер.',
                    'Заборонені спам, флуд, дублювання, надмірний CAPS LOCK, беззмістовні повідомлення, зайві згадки та безпричинні пінги адміністрації.',
                    'Офтоп у тематичних каналах може бути видалений, якщо він заважає їх нормальному використанню.',
                    'Якщо модерація вимагає припинити публічний конфлікт, учасники повинні це зробити.',
                ],
            ],
            [
                'code' => '3.1',
                'category' => 'Україна та інформаційний простір',
                'title' => 'Мова спілкування',
                'items' => [
                    'KRAI NETWORK є українською спільнотою, а офіційні матеріали публікуються українською.',
                    'Спілкування російською мовою між учасниками дозволене. Заборонено переслідувати або принижувати людину лише через мову спілкування.',
                ],
            ],
            [
                'code' => '3.2',
                'category' => 'Україна та інформаційний простір',
                'title' => 'Політичні суперечки',
                'items' => [
                    'Сервер не є майданчиком для політичних баталій. Тривалі суперечки про політику, релігію або міжнародні конфлікти можуть бути припинені модерацією.',
                ],
            ],
            [
                'code' => '3.3–3.5',
                'category' => 'Україна та інформаційний простір',
                'title' => 'Російська агресія та пропаганда',
                'items' => [
                    'Категорично заборонено виправдовувати російську агресію, окупацію українських територій, воєнні злочини, удари по містах і вбивства цивільних.',
                    'Заборонено висміювати жертв війни, прославляти військову агресію та поширювати антиукраїнську пропаганду.',
                    'Заборонені провокаційні жарти про загиблих, атаки, окупацію, полонених, ЗСУ та постраждалих від війни.',
                    'Заборонена символіка, гасла, меми, стікери, GIF, відео або аудіо, що використовуються для підтримки агресії. Контекст історичних і документальних матеріалів враховується.',
                ],
                'consequence' => 'Підтримка або виправдання агресії може призвести до негайного довічного блокування.',
            ],
            [
                'code' => '3.6–3.8',
                'category' => 'Україна та інформаційний простір',
                'title' => 'Російські ресурси та проєкти',
                'items' => [
                    'Заборонена публічна реклама, рекомендація або поширення російських серверів, Discord-спільнот, Telegram-каналів, сайтів, магазинів, лаунчерів і проєктів.',
                    'Посилання можна передати адміністрації лише у приватному тікеті як доказ, для перевірки шахрайства або технічного розслідування.',
                    'Обхід заборони через скриншоти, QR-коди, скорочені посилання, назви без URL, invite-коди або завуальовані рекомендації також заборонений.',
                    'За регулярну відкриту гру у відверто російських проєктах може бути видана гумористична роль «Балбєс». Вона не є баном або мутом і не дає права цькувати її власника.',
                ],
            ],
            [
                'code' => '4',
                'category' => 'Безпека, приватність і контент',
                'title' => 'Дискримінація та мова ненависті',
                'items' => [
                    'Заборонені заклики до ненависті або насильства через національність, походження, расу, стать, релігію, інвалідність, сексуальну орієнтацію чи інші особисті ознаки.',
                    'Критика держави, влади або організації не повинна перетворюватися на переслідування людей за походженням.',
                ],
            ],
            [
                'code' => '5',
                'category' => 'Безпека, приватність і контент',
                'title' => 'Заборонений контент',
                'items' => [
                    'Заборонені порнографія, сексуальний контент за участю неповнолітніх, матеріали реального насильства, шок-контент і сцени бойових дій із шокуючим вмістом.',
                    'Заборонено публікувати контент, який прямо порушує правила Discord. NSFW-оформлення профілю може бути підставою для вимоги його змінити.',
                ],
            ],
            [
                'code' => '6',
                'category' => 'Безпека, приватність і контент',
                'title' => 'Персональні дані та приватність',
                'items' => [
                    'Доксинг категорично заборонений.',
                    'Без згоди заборонено публікувати адресу, телефон, IP, документи, приватні фото, електронну пошту, місце навчання, роботи або інші персональні дані.',
                    'Погроза зливом даних також є порушенням. Переслідування у приватних повідомленнях після прохання припинити спілкування заборонене.',
                    'Скриншоти приватного листування можна передати модерації як доказ порушення.',
                ],
            ],
            [
                'code' => '7',
                'category' => 'Безпека, приватність і контент',
                'title' => 'Реклама',
                'items' => [
                    'Реклама сторонніх серверів, спільнот, Telegram-каналів, сайтів, магазинів та інших проєктів без погодження адміністрації заборонена.',
                    'Заборонені прихована реклама, масові розсилки, фішингові посилання, шкідливі програми, викрадачі токенів і фальшиві Nitro/Steam/Discord-сторінки.',
                ],
            ],
            [
                'code' => '8',
                'category' => 'Безпека, приватність і контент',
                'title' => 'Торгівля',
                'items' => [
                    'Заборонено використовувати сервер як сторонній торговий майданчик без дозволу.',
                    'Категорично заборонені крадені акаунти, чити, шкідливе ПЗ, викрадені цифрові товари та шахрайські схеми.',
                    'Адміністрація не несе відповідальності за приватні угоди між користувачами.',
                ],
            ],
            [
                'code' => '9',
                'category' => 'Голос, профілі, боти та акаунти',
                'title' => 'Голосові канали',
                'items' => [
                    'Заборонені крики, сильний шум, навмисні перешкоди, перевантаження мікрофона та безперервний Soundpad.',
                    'Soundpad і Voice Changer дозволені, якщо не заважають іншим. На прохання учасників перешкоди потрібно припинити.',
                    'Заборонено заходити до голосових каналів виключно для тролінгу або публікувати записи приватних розмов без згоди.',
                ],
            ],
            [
                'code' => '10',
                'category' => 'Голос, профілі, боти та акаунти',
                'title' => 'Ніки, аватарки та профілі',
                'items' => [
                    'Заборонені оформлення, що містять підтримку агресії, пропаганду, NSFW, шахрайські посилання, рекламу заборонених ресурсів або імітацію адміністрації.',
                    'Адміністрація може вимагати змінити профіль. Відмова може призвести до блокування.',
                ],
            ],
            [
                'code' => '11',
                'category' => 'Голос, профілі, боти та акаунти',
                'title' => 'Боти та автоматизація',
                'items' => [
                    'Заборонено спамити командами, навмисно перевантажувати ботів або використовувати знайдені баги для переваги.',
                    'Про критичні вразливості повідомляйте адміністрації приватно. Публікація способу експлуатації до виправлення заборонена.',
                ],
            ],
            [
                'code' => '12',
                'category' => 'Голос, профілі, боти та акаунти',
                'title' => 'Акаунти та безпека',
                'items' => [
                    'Власник акаунта відповідає за дії, виконані з нього.',
                    'Заборонені викрадення акаунтів, виманювання паролів, крадіжка Discord-токенів, фішинг, соціальна інженерія та видавання себе за підтримку.',
                    'Фраза «це був мій друг» не є автоматичним виправданням порушення.',
                ],
            ],
            [
                'code' => '13',
                'category' => 'Голос, профілі, боти та акаунти',
                'title' => 'Мультиакаунти',
                'items' => [
                    'Другий акаунт сам по собі не заборонений.',
                    'Заборонено використовувати додаткові акаунти для обходу бану/муту, накручування голосувань, повторної участі у розіграшах, переслідування або обходу обмежень.',
                    'За обхід покарання можуть бути заблоковані всі пов’язані акаунти.',
                ],
            ],
            [
                'code' => '14',
                'category' => 'Звернення, покарання та апеляції',
                'title' => 'Звернення до адміністрації',
                'items' => [
                    'Для допомоги використовуйте систему підтримки або тікети.',
                    'Не пінгуйте всю адміністрацію без необхідності та не створюйте велику кількість однакових тікетів.',
                    'Фальшиві докази, підроблені скриншоти, відео або повідомлення можуть стати окремою причиною для покарання.',
                ],
            ],
            [
                'code' => '15',
                'category' => 'Звернення, покарання та апеляції',
                'title' => 'Покарання',
                'items' => [
                    'Адміністрація може застосувати попередження, видалення повідомлення, мут, обмеження каналів, кік, тимчасовий або довічний бан.',
                    'Покарання визначається з урахуванням тяжкості, наміру, повторюваності, історії користувача та наслідків порушення.',
                    'Адміністрація не зобов’язана застосовувати покарання по черзі. За серйозне або повторне порушення можливе одразу суворе покарання.',
                ],
            ],
            [
                'code' => '16',
                'category' => 'Звернення, покарання та апеляції',
                'title' => 'Негайне довічне блокування',
                'items' => [
                    'Підтримка агресії, воєнна пропаганда, доксинг, серйозні погрози, фішинг, шкідливе ПЗ, викрадення акаунтів, обхід довічного бану, сексуальний контент за участю неповнолітніх, рейд сервера, атака на інфраструктуру та серйозне шахрайство.',
                ],
                'consequence' => 'Довічне блокування без обов’язкового попередження.',
            ],
            [
                'code' => '17',
                'category' => 'Звернення, покарання та апеляції',
                'title' => 'Оскарження',
                'items' => [
                    'Покарання оскаржується через встановлений канал підтримки.',
                    'Звернення має містити Discord ID, причину покарання, пояснення ситуації та докази, якщо вони є.',
                    'Обхід покарання через інший акаунт замість апеляції є окремим порушенням.',
                    'Погрози й образи адміністрації можуть призвести до припинення розгляду апеляції.',
                ],
            ],
            [
                'code' => '18',
                'category' => 'Звернення, покарання та апеляції',
                'title' => 'Заключні положення',
                'items' => [
                    'KRAI NETWORK — українська спільнота. Ми не забороняємо людям спілкуватися російською, але не використовуємо сервер для реклами та популяризації російських пропагандистських або ігрових ресурсів.',
                    'Повага до учасників обов’язкова незалежно від їхньої мови спілкування.',
                ],
            ],
            [
                'code' => '1',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Анархія Plus',
                'title' => 'Свобода та межі режиму',
                'items' => [
                    'PvP, пограбування, пастки, крадіжки та руйнування незапривачених будівель дозволені — це частина задуму Анархії Plus.',
                    'Ігровий обман, торгові хитрощі та засідки дозволені, якщо вони не використовують баги, дюпи або стороннє програмне забезпечення.',
                    'Заборонено навмисно заважати іншим гравцям користуватися спавном, аренами, магазинами, івентами та іншими громадськими зонами.',
                ],
            ],
            [
                'code' => '2',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Анархія Plus',
                'title' => 'Привати та рейди баз',
                'items' => [
                    'Приват захищає територію, але не робить базу повністю недоступною для рейду.',
                    'Рейд захищеної бази дозволений лише передбаченими сервером механіками та предметами.',
                    'Заборонено обходити приват через баги, помилки завантаження чанків, дюпи або нестандартну взаємодію з блоками.',
                    'Для рейдів використовуються передбачені сервером предмети: ТНТ: Заряд I і ТНТ: Заряд II.',
                    'Адміністрація не повертає предмети, втрачені внаслідок звичайного PvP, крадіжки або дозволеного рейду.',
                ],
            ],
            [
                'code' => '3',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Анархія Plus',
                'title' => 'Чесна гра та технічні зловживання',
                'items' => [
                    'Заборонені чити, заборонені модифікації, макроси, боти та інше програмне забезпечення, яке надає перевагу над іншими гравцями.',
                    'Заборонено використовувати, приховувати або поширювати баги сервера.',
                    'Заборонені дюпи предметів, валюти та нагород, навіть якщо помилка спрацьовує випадково.',
                    'Заборонені лаг-машини, надмірна кількість механізмів, навмисне навантаження на сервер і спроби вивести його з ладу.',
                    'Про знайдену критичну помилку потрібно повідомити адміністрації приватно, не поширюючи спосіб її використання.',
                ],
            ],
            [
                'code' => '4',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Анархія Plus',
                'title' => 'Економіка та рейтинги',
                'items' => [
                    'Заборонено отримувати ігрову валюту, предмети або нагороди через помилки, дублювання чи втручання в роботу систем.',
                    'Заборонена штучна накрутка рейтингів гравців і кланів через договірні вбивства, твинків, підставні угоди або інші схеми.',
                    'Заборонено передавати або продавати ігрові цінності за реальні гроші поза офіційними послугами KRAI NETWORK.',
                    'Ігрові угоди між гравцями відбуваються на їхній власний ризик. Адміністрація втручається, якщо угода пов’язана з багом, шахрайством із реальною валютою або компрометацією акаунта.',
                ],
            ],
            [
                'code' => '5',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Анархія Plus',
                'title' => 'Контент та поведінка у світі',
                'items' => [
                    'Заборонені нацистська символіка, екстремістські матеріали, порнографічні будівлі та контент, що порушує законодавство.',
                    'Заборонено будувати конструкції, які навмисно створюють надмірне навантаження або роблять громадські зони непридатними для використання.',
                    'Погрози реальної розправи, доксинг, публікація особистих даних і переслідування поза межами ігрового конфлікту заборонені.',
                    'Внутрішньоігровий конфлікт, суперництво та рейди не виправдовують погрози, цькування або переслідування людини в реальному житті.',
                ],
            ],
            [
                'code' => '6',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Анархія Plus',
                'title' => 'Перевірка програмного забезпечення',
                'items' => [
                    'Перевірку може проводити лише співробітник зі званням Ст. Модератор або вище. Молодший співробітник може передати скаргу, але не проводить перевірку самостійно.',
                    'Перевірка проводиться лише для пошуку читів, заборонених модифікацій, макросів та іншого програмного забезпечення, яке надає перевагу.',
                    'Перевіряючий зобов’язаний назвати причину перевірки та підтвердити свою посаду.',
                    'Гравець має право записувати перевірку на відео.',
                    'Заборонено вимагати паролі, банківські дані, увімкнення камери чи мікрофона, видалення особистих файлів або виконання безглуздих дій.',
                    'Перевіряючий не отримує безумовного доступу до комп’ютера гравця. Дозволені інструменти перевірки публікуються окремо.',
                    'Відмова, вихід із гри або навмисне затягування перевірки розглядаються як ухилення від перевірки, але самі по собі не є доказом використання читів.',
                ],
                'consequence' => 'За підтверджене використання забороненого програмного забезпечення може бути застосоване блокування акаунта та обнулення незаконно отриманих переваг.',
            ],
            [
                'code' => '7',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Анархія Plus',
                'title' => 'Відповідальність та оскарження',
                'items' => [
                    'Покарання визначається з урахуванням тяжкості порушення, наміру, повторюваності, історії акаунта та завданої шкоди.',
                    'За серйозне або повторне порушення може бути застосоване суворе покарання без попередження.',
                    'Рішення модерації можна оскаржити через встановлений канал підтримки. Обхід покарання через інший акаунт є окремим порушенням.',
                ],
            ],
        ],
    ],
    'en' => [
        'eyebrow' => 'Official community rules',
        'title' => 'KRAI NETWORK rules',
        'description' => 'Being on a server means accepting these rules and the Discord rules. Their purpose is to keep the community safe, fair and comfortable for everyone.',
        'notice_title' => 'Before active participation',
        'notice' => 'Read the current edition of the rules. The administration may update them when required by community safety or network development.',
        'warning' => 'The absence of a specific clause does not mean that obviously harmful actions are allowed. The administration may intervene when behavior harms participants, a server or KRAI NETWORK’s reputation.',
        'principle' => 'Play, communicate and stay human.',
        'signature' => 'Ukraine is our KRAI.',
        'categories' => [
            [
                'id' => 'general',
                'number' => '1',
                'title' => 'General rules',
                'description' => 'KRAI NETWORK community rules that apply to all participants and network directions.',
            ],
            [
                'id' => 'minecraft-anarchy-plus',
                'number' => '2',
                'title' => 'MC | Anarchy Plus rules',
                'description' => 'PvP, raids, private territories, economy, rankings and software checks for the mode.',
            ],
        ],
        'items' => [
            [
                'code' => '1',
                'category' => 'General rules and communication',
                'title' => 'General provisions',
                'items' => [
                    'Not knowing the rules is not an excuse. Users must follow the current edition.',
                    'Being on a server means accepting the KRAI NETWORK and Discord rules.',
                    'Deliberately looking for loopholes, manipulating wording or bypassing punishment through new, borrowed or alternative accounts, nickname changes, VPNs or proxies is prohibited.',
                    'Pretending to be the owner, administration, moderation, developers, support, partners or official KRAI NETWORK representatives is prohibited.',
                    'Nicknames, avatars, banners and statuses created to mislead people may be forcibly changed.',
                    'Internal logs, private evidence, personal data and security methods must not be disclosed publicly.',
                    'A moderator’s decision can be appealed through the established support channel.',
                ],
            ],
            [
                'code' => '2',
                'category' => 'General rules and communication',
                'title' => 'Communication and conduct',
                'items' => [
                    'Insults, humiliation, systematic bullying, threats, harassment and deliberate provocation are prohibited.',
                    'Friendly jokes are allowed when acceptable to everyone involved. Requests to stop unwanted behavior must be respected.',
                    'Escalating conflicts, organizing mass bullying or bringing personal disputes to the whole server is prohibited.',
                    'Spam, flooding, duplicates, excessive CAPS LOCK, meaningless messages, unnecessary mentions and unjustified administration pings are prohibited.',
                    'Off-topic content in themed channels may be removed when it interferes with their normal use.',
                    'When moderation asks participants to stop a public conflict, they must do so.',
                ],
            ],
            [
                'code' => '3.1',
                'category' => 'Ukraine and the information space',
                'title' => 'Language of communication',
                'items' => [
                    'KRAI NETWORK is a Ukrainian community and official materials are published in Ukrainian.',
                    'Participants may communicate in Russian. Harassing or humiliating someone solely because of their language is prohibited.',
                ],
            ],
            [
                'code' => '3.2',
                'category' => 'Ukraine and the information space',
                'title' => 'Political arguments',
                'items' => [
                    'The server is not a place for political battles. Moderation may stop prolonged arguments about politics, religion or international conflicts.',
                ],
            ],
            [
                'code' => '3.3–3.5',
                'category' => 'Ukraine and the information space',
                'title' => 'Russian aggression and propaganda',
                'items' => [
                    'Justifying Russian aggression, the occupation of Ukrainian territories, war crimes, strikes on cities or the killing of civilians is strictly prohibited.',
                    'Mocking war victims, glorifying military aggression and spreading anti-Ukrainian propaganda are prohibited.',
                    'Provocative jokes about the dead, attacks, occupation, prisoners of war, the Armed Forces of Ukraine or people affected by the war are prohibited.',
                    'Symbols, slogans, memes, stickers, GIFs, videos or audio used to support aggression are prohibited. Historical and documentary context is taken into account.',
                ],
                'consequence' => 'Supporting or justifying aggression may result in an immediate permanent ban.',
            ],
            [
                'code' => '3.6–3.8',
                'category' => 'Ukraine and the information space',
                'title' => 'Russian resources and projects',
                'items' => [
                    'Public advertising, recommendations or distribution of Russian servers, Discord communities, Telegram channels, websites, stores, launchers and projects is prohibited.',
                    'A link may be sent to the administration only in a private ticket as evidence, for fraud review or a technical investigation.',
                    'Circumventing the restriction through screenshots, QR codes, shortened links, names without URLs, invite codes or disguised recommendations is also prohibited.',
                    'Regularly playing openly Russian projects may result in the humorous “Balbes” role. It is not a ban or mute and does not permit harassing its holder.',
                ],
            ],
            [
                'code' => '4',
                'category' => 'Safety, privacy and content',
                'title' => 'Discrimination and hate speech',
                'items' => [
                    'Calls for hatred or violence based on nationality, origin, race, gender, religion, disability, sexual orientation or other personal traits are prohibited.',
                    'Criticism of a state, authority or organization must not become harassment of people because of their origin.',
                ],
            ],
            [
                'code' => '5',
                'category' => 'Safety, privacy and content',
                'title' => 'Prohibited content',
                'items' => [
                    'Pornography, sexual content involving minors, real violence, shock content and combat scenes containing shocking material are prohibited.',
                    'Publishing content that directly violates Discord rules is prohibited. An NSFW profile may be grounds for requiring it to be changed.',
                ],
            ],
            [
                'code' => '6',
                'category' => 'Safety, privacy and content',
                'title' => 'Personal data and privacy',
                'items' => [
                    'Doxxing is strictly prohibited.',
                    'Publishing an address, phone number, IP, documents, private photos, email, school, workplace or other personal data without consent is prohibited.',
                    'Threatening to leak data is also a violation. Harassment in private messages after a request to stop communication is prohibited.',
                    'Screenshots of private conversations may be sent to moderation as evidence of a violation.',
                ],
            ],
            [
                'code' => '7',
                'category' => 'Safety, privacy and content',
                'title' => 'Advertising',
                'items' => [
                    'Advertising third-party servers, communities, Telegram channels, websites, stores or other projects without administration approval is prohibited.',
                    'Hidden advertising, mass mailings, phishing links, malware, token stealers and fake Nitro/Steam/Discord pages are prohibited.',
                ],
            ],
            [
                'code' => '8',
                'category' => 'Safety, privacy and content',
                'title' => 'Trading',
                'items' => [
                    'Using the server as an outside marketplace without permission is prohibited.',
                    'Stolen accounts, cheats, malware, stolen digital goods and fraudulent schemes are strictly prohibited.',
                    'The administration is not responsible for private deals between users.',
                ],
            ],
            [
                'code' => '9',
                'category' => 'Voice, profiles, bots and accounts',
                'title' => 'Voice channels',
                'items' => [
                    'Screaming, loud noise, deliberate interference, microphone overload and continuous Soundpad use are prohibited.',
                    'Soundpad and Voice Changer are allowed when they do not disturb others. Interference must stop when participants ask.',
                    'Joining voice channels only to troll or publishing recordings of private conversations without consent is prohibited.',
                ],
            ],
            [
                'code' => '10',
                'category' => 'Voice, profiles, bots and accounts',
                'title' => 'Nicknames, avatars and profiles',
                'items' => [
                    'Profiles containing support for aggression, propaganda, NSFW, scam links, advertising of prohibited resources or impersonation of administration are prohibited.',
                    'The administration may require a profile change. Refusal may result in a ban.',
                ],
            ],
            [
                'code' => '11',
                'category' => 'Voice, profiles, bots and accounts',
                'title' => 'Bots and automation',
                'items' => [
                    'Command spam, deliberately overloading bots or using discovered bugs for an advantage is prohibited.',
                    'Report critical vulnerabilities privately to the administration. Publishing an exploitation method before a fix is prohibited.',
                ],
            ],
            [
                'code' => '12',
                'category' => 'Voice, profiles, bots and accounts',
                'title' => 'Accounts and security',
                'items' => [
                    'The account owner is responsible for actions performed through their account.',
                    'Account theft, soliciting passwords, stealing Discord tokens, phishing, social engineering and impersonating support are prohibited.',
                    '“It was my friend” is not an automatic excuse for a violation.',
                ],
            ],
            [
                'code' => '13',
                'category' => 'Voice, profiles, bots and accounts',
                'title' => 'Multiple accounts',
                'items' => [
                    'A second account is not prohibited by itself.',
                    'Using additional accounts to bypass a ban/mute, manipulate votes, re-enter giveaways, harass others or bypass restrictions is prohibited.',
                    'All related accounts may be blocked for bypassing punishment.',
                ],
            ],
            [
                'code' => '14',
                'category' => 'Requests, punishment and appeals',
                'title' => 'Contacting the administration',
                'items' => [
                    'Use the support system or tickets when you need help.',
                    'Do not ping the entire administration without need or create a large number of identical tickets.',
                    'Fake evidence, edited screenshots, videos or messages may be a separate reason for punishment.',
                ],
            ],
            [
                'code' => '15',
                'category' => 'Requests, punishment and appeals',
                'title' => 'Punishments',
                'items' => [
                    'The administration may issue a warning, delete a message, mute, restrict channels, kick, temporarily ban or permanently ban a user.',
                    'Punishment is determined by severity, intent, repetition, user history and the consequences of the violation.',
                    'The administration does not have to apply punishments in order. A serious or repeated violation may receive a severe punishment immediately.',
                ],
            ],
            [
                'code' => '16',
                'category' => 'Requests, punishment and appeals',
                'title' => 'Immediate permanent ban',
                'items' => [
                    'Supporting aggression, war propaganda, doxxing, serious threats, phishing, malware, account theft, bypassing a permanent ban, sexual content involving minors, server raids, infrastructure attacks and serious fraud.',
                ],
                'consequence' => 'Permanent ban without a mandatory warning.',
            ],
            [
                'code' => '17',
                'category' => 'Requests, punishment and appeals',
                'title' => 'Appeals',
                'items' => [
                    'Appeal a punishment through the established support channel.',
                    'An appeal must include the Discord ID, reason for punishment, an explanation of the situation and evidence if available.',
                    'Bypassing punishment through another account instead of appealing is a separate violation.',
                    'Threats and insults toward administration may result in the appeal being closed.',
                ],
            ],
            [
                'code' => '18',
                'category' => 'Requests, punishment and appeals',
                'title' => 'Final provisions',
                'items' => [
                    'KRAI NETWORK is a Ukrainian community. We do not prohibit people from communicating in Russian, but we do not use the server to advertise or promote Russian propaganda or gaming resources.',
                    'Respect for participants is required regardless of their language.',
                ],
            ],
            [
                'code' => '1',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Anarchy Plus',
                'title' => 'Freedom and boundaries',
                'items' => [
                    'PvP, looting, traps, theft and destroying unclaimed buildings are allowed — they are part of the Anarchy Plus concept.',
                    'In-game deception, trade tricks and ambushes are allowed when they do not use bugs, duplication or third-party software.',
                    'Deliberately preventing other players from using the spawn, arenas, shops, events or other public areas is prohibited.',
                ],
            ],
            [
                'code' => '2',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Anarchy Plus',
                'title' => 'Private territories and base raids',
                'items' => [
                    'A private territory protects an area but does not make a base completely immune to raids.',
                    'A protected base may be raided only through the server mechanics intended for that purpose.',
                    'Bypassing a private territory through bugs, chunk-loading errors, duplication or unusual block interactions is prohibited.',
                    'The intended server items for raids are TNT: Charge I and TNT: Charge II.',
                    'The administration does not restore items lost through ordinary PvP, theft or an allowed raid.',
                ],
            ],
            [
                'code' => '3',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Anarchy Plus',
                'title' => 'Fair play and technical abuse',
                'items' => [
                    'Cheats, prohibited modifications, macros, bots and other software that gives an advantage over other players are prohibited.',
                    'Using, hiding or distributing server bugs is prohibited.',
                    'Duplication of items, currency or rewards is prohibited, even when the error is triggered accidentally.',
                    'Lag machines, excessive mechanisms, deliberate server load and attempts to take the server offline are prohibited.',
                    'Report a critical error to the administration privately without sharing how to exploit it.',
                ],
            ],
            [
                'code' => '4',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Anarchy Plus',
                'title' => 'Economy and rankings',
                'items' => [
                    'Obtaining currency, items or rewards through errors, duplication or interference with system operation is prohibited.',
                    'Artificially boosting player or clan rankings through arranged kills, alternate accounts, staged trades or other schemes is prohibited.',
                    'Selling or transferring in-game valuables for real money outside official KRAI NETWORK services is prohibited.',
                    'Player-to-player deals are made at the participants’ own risk. The administration intervenes when a deal involves a bug, real-money fraud or account compromise.',
                ],
            ],
            [
                'code' => '5',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Anarchy Plus',
                'title' => 'Content and behavior in the world',
                'items' => [
                    'Nazi symbols, extremist material, pornographic builds and content that violates the law are prohibited.',
                    'Builds that deliberately create excessive load or make public areas unusable are prohibited.',
                    'Threats of real-world violence, doxxing, publishing personal data and harassment outside the game are prohibited.',
                    'In-game conflict, rivalry and raids do not justify threats, bullying or harassment in real life.',
                ],
            ],
            [
                'code' => '6',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Anarchy Plus',
                'title' => 'Software checks',
                'items' => [
                    'A software check may only be conducted by a staff member with the rank Senior Moderator or higher. A junior staff member may forward a report but may not conduct the check.',
                    'Checks are conducted only to look for cheats, prohibited modifications, macros and other software that gives an advantage.',
                    'The checker must state the reason for the check and confirm their staff rank.',
                    'The player may record the check on video.',
                    'Passwords, banking details, camera or microphone access, deletion of personal files and pointless actions may not be requested.',
                    'The checker does not receive unconditional access to the player’s computer. Approved check tools are published separately.',
                    'Refusing, leaving the game or deliberately delaying a check is treated as evasion, but it is not by itself proof of cheating.',
                ],
                'consequence' => 'Confirmed use of prohibited software may result in an account block and removal of advantages obtained through it.',
            ],
            [
                'code' => '7',
                'section' => 'minecraft-anarchy-plus',
                'category' => 'Minecraft | Anarchy Plus',
                'title' => 'Responsibility and appeals',
                'items' => [
                    'Punishment is determined by the severity of the violation, intent, repetition, account history and harm caused.',
                    'A serious or repeated violation may receive a severe punishment without a warning.',
                    'A moderation decision may be appealed through the established support channel. Bypassing punishment through another account is a separate violation.',
                ],
            ],
        ],
    ],
];
