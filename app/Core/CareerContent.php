<?php
declare(strict_types=1);
namespace Broken\Core;

final class CareerContent
{
    public static function label(string $group, string $value, ?string $locale = null): string
    {
        $labels = [
            "department" => [
                "development" => ["Розробка", "Development"],
                "art" => ["Мистецтво та світи", "Art & worlds"],
                "testing" => ["Тестування", "Testing"],
                "community" => ["Спільнота", "Community"],
                "operations" => ["Організація та сервери", "Operations"],
                "other" => ["Інші напрями", "Other areas"],
            ],
            "engagement" => [
                "paid" => ["Оплачувана роль", "Paid role"],
                "contract" => ["Проєктна співпраця", "Project contract"],
                "volunteer" => ["Волонтерська участь", "Volunteer role"],
                "unspecified" => ["Умови обговорюються", "Terms to be discussed"],
            ],
            "work_format" => [
                "remote" => ["Дистанційно", "Remote"],
                "hybrid" => ["Гібридний формат", "Hybrid"],
                "onsite" => ["На місці", "On site"],
                "unspecified" => ["Формат уточнюється", "Format to be discussed"],
            ],
            "kind" => [
                "general" => ["Власна пропозиція", "Your proposal"],
                "vacancy" => ["Відгук на роль", "Role application"],
                "franchise" => ["Свій ігровий проєкт", "Your game project"],
                "sponsorship" => ["Підтримка розвитку", "Supporting the network"],
            ],
        ];
        return $labels[$group][$value][($locale ?? Locale::current()) === "en" ? 1 : 0] ?? $value;
    }

    public static function errors(array $errors): array
    {
        $en = Locale::current() === "en";
        $messages = [
            "name" => [
                "Вкажи ім’я: від 2 до 120 символів.",
                "Enter your name, between 2 and 120 characters.",
            ],
            "contact" => [
                "Вкажи email або контакт Discord: до 190 символів.",
                "Enter an email or Discord contact, up to 190 characters.",
            ],
            "message" => [
                "Напиши повідомлення: від 20 до 6000 символів.",
                "Write a message between 20 and 6000 characters.",
            ],
            "portfolio_url" => [
                "Додай повне посилання http:// або https://, або залиш поле порожнім.",
                "Use a full http:// or https:// link, or leave this field empty.",
            ],
            "consent" => [
                "Підтвердь згоду на використання цих даних для розгляду заявки.",
                "Confirm consent to use these details to review your submission.",
            ],
            "vacancy" => [
                "Набір на цю роль уже закрито. Переглянь інші можливості.",
                "Applications for this role are closed. Explore the other opportunities.",
            ],
            "availability" => [
                "Скороти опис доступного часу до 500 символів.",
                "Keep availability details within 500 characters.",
            ],
            "experience" => [
                "Скороти опис досвіду до 6000 символів.",
                "Keep experience details within 6000 characters.",
            ],
            "project_name" => [
                "Скороти назву проєкту до 160 символів.",
                "Keep the project name within 160 characters.",
            ],
            "form" => [
                "Форма застаріла або вже надіслана. Онови сторінку та спробуй ще раз.",
                "This form has expired or was already sent. Refresh the page and try again.",
            ],
            "limit" => [
                "Зараз надіслано забагато заявок. Спробуй пізніше або зв’яжися з командою.",
                "Too many submissions were sent recently. Try later or contact the team.",
            ],
            "unavailable" => [
                "Заявку не збережено. Спробуй пізніше або напиши команді напряму.",
                "Your submission was not saved. Try later or contact the team directly.",
            ],
        ];
        $result = [];
        foreach ($errors as $error) {
            $key = explode(":", (string) $error, 2)[0];
            $result[$key] =
                $messages[$key][$en ? 1 : 0] ??
                ($en ? "Check this field and try again." : "Перевір це поле та спробуй ще раз.");
        }
        return $result;
    }
}
