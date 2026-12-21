<?php
declare(strict_types=1);

use Broken\Core\Database;
use Broken\Core\Locale;
use Broken\Core\View;

test('db: homepage renders saved SEO in the selected language', static function (): void {
    $pdo = Database::connection();
    $locale = Locale::current();
    $pdo->beginTransaction();
    try {
        Database::execute(
            "UPDATE site_pages SET seo_title_uk = :title, seo_description_uk = :description WHERE slug = 'home'",
            ['title' => 'KRAI — заголовок для перевірки', 'description' => 'Текст із редактора сторінки.'],
        );
        $data = ['pageSlug' => 'home', 'canonicalPath' => '/', 'title' => 'KRAI default'];
        Locale::set('uk');
        $uk = View::render('home', $data);
        assert_true(str_contains($uk, '<title>KRAI — заголовок для перевірки</title>'));
        assert_true(str_contains($uk, '<meta name="description" content="Текст із редактора сторінки.">'));
        Locale::set('en');
        assert_true(!str_contains(View::render('home', $data), 'заголовок для перевірки'));
    } finally {
        Locale::set($locale);
        $pdo->rollBack();
    }
});
