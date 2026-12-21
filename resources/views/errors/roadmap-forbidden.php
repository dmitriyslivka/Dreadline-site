<section class="error-page error-page--forbidden">
    <div class="shell">
        <strong>403</strong>
        <span class="eyebrow">KRAI NETWORK / PRIVATE AREA</span>
        <h1><?= e($title ?? 'Доступ обмежено') ?></h1>
        <p><?= e($description ?? 'Публічна дорожня карта тимчасово недоступна.') ?></p>
        <a class="button button-primary" href="<?= e(path_url('/')) ?>">Повернутися на головну <?= icon('arrow-right') ?></a>
    </div>
</section>
