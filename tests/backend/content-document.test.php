<?php

declare(strict_types=1);

use Broken\Core\ContentDocument;

test('document: normalizes known blocks and drops unknown types', function () {
    $result = ContentDocument::normalize([
        ['type' => 'paragraph', 'text' => 'Привіт'],
        ['type' => 'nonsense', 'x' => 1],
        ['type' => 'heading', 'text' => 'Заголовок', 'level' => 9],
        ['type' => 'divider'],
    ]);
    $types = array_map(static fn(array $block): string => $block['type'], $result['document']['blocks']);
    assert_equal(['paragraph', 'heading', 'divider'], $types);
    assert_equal(4, $result['document']['blocks'][1]['level'], 'heading level capped to 4');
    assert_true(str_contains($result['warnings'][0] ?? '', 'nonsense'));
});

test('document: renders inline mini-markup safely', function () {
    $html = ContentDocument::render(ContentDocument::encode(ContentDocument::normalize([
        ['type' => 'paragraph', 'text' => '**жирний** *курсив* __підкреслений__ ~~закреслений~~ [.site](https://krai.network)'],
    ])['document']));
    assert_true(str_contains($html, '<strong>жирний</strong>'));
    assert_true(str_contains($html, '<em>курсив</em>'));
    assert_true(str_contains($html, '<u>підкреслений</u>'));
    assert_true(str_contains($html, '<s>закреслений</s>'));
    assert_true(str_contains($html, '<a href="https://krai.network"'));
});

test('document: XSS payloads never survive rendering', function () {
    $payloads = [
        '<script>alert(1)</script>',
        '<img src=x onerror=alert(1)>',
        'text [link](javascript:alert(1)) more',
        '"><svg onload=alert(1)>',
    ];
    foreach ($payloads as $payload) {
        $html = ContentDocument::render(ContentDocument::encode(ContentDocument::normalize([
            ['type' => 'paragraph', 'text' => $payload],
        ])['document']));
        // Raw tags must never appear — escaping turns them into entities.
        assert_true(!str_contains($html, '<script'), "script survived: {$payload}");
        assert_true(!str_contains($html, '<img'), "img tag survived: {$payload}");
        assert_true(!str_contains($html, '<svg'), "svg survived: {$payload}");
        assert_true(!str_contains(strtolower($html), '"javascript:'), "javascript: href survived: {$payload}");
    }
    // The escaped payload is visibly present as text, proving escaping ran.
    $escaped = ContentDocument::render(ContentDocument::encode(ContentDocument::normalize([
        ['type' => 'paragraph', 'text' => '<img src=x onerror=alert(1)>'],
    ])['document']));
    assert_true(str_contains($escaped, '&lt;img src=x onerror=alert(1)&gt;'));
});

test('document: code blocks escape fully (no inline parsing)', function () {
    $html = ContentDocument::render(ContentDocument::encode(ContentDocument::normalize([
        ['type' => 'code', 'language' => 'php', 'code' => '<?php echo "<b>not bold</b>"; ?>'],
    ])['document']));
    assert_true(str_contains($html, '&lt;?php'));
    assert_true(!str_contains($html, '<b>'));
});

test('document: legacy plain text renders as paragraphs', function () {
    $html = ContentDocument::render("Перший абзац.\n\nДругий абзац.");
    assert_equal(2, substr_count($html, '<p'));
});

test('document: image src allows assets and https only', function () {
    $html = ContentDocument::render(ContentDocument::encode(ContentDocument::normalize([
        ['type' => 'image', 'src' => 'assets/uploads/admin/x.png'],
        ['type' => 'image', 'src' => 'http://evil.example/x.png'],
    ])['document']));
    assert_true(str_contains($html, '/assets/uploads/admin/x.png'));
    assert_true(!str_contains($html, 'evil.example'));
});

test('document: table renders header and rows', function () {
    $html = ContentDocument::render(ContentDocument::encode(ContentDocument::normalize([
        ['type' => 'table', 'header' => ['Сервер', 'Статус'], 'rows' => [['Anarchy', 'online']]],
    ])['document']));
    assert_true(str_contains($html, '<th>Сервер</th>'));
    assert_true(str_contains($html, '<td>online</td>'));
});

test('document: decode rejects non-document JSON', function () {
    assert_true(ContentDocument::decode('{"foo":1}') === null);
    assert_true(ContentDocument::decode(null) === null);
    assert_true(is_array(ContentDocument::decode('{"schema":"krai/doc/v1","blocks":[]}')));
});

test('document: toPlainText strips markup for excerpts', function () {
    $stored = ContentDocument::encode(ContentDocument::normalize([
        ['type' => 'paragraph', 'text' => '**Важлива** новина про [сервер](https://krai.network)'],
    ])['document']);
    assert_equal('Важлива новина про сервер', ContentDocument::toPlainText($stored));
});
