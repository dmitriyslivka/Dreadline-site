<?php $product = $product ?? []; ?>
<article class="product-card" data-product-card data-key="<?= e($product['key'] ?? '') ?>" data-price="<?= e($product['price'] ?? 0) ?>" data-game="<?= e(strtolower((string) ($product['game'] ?? ''))) ?>" data-server="<?= e(strtolower((string) ($product['server_scope'] ?? $product['game'] ?? ''))) ?>" data-category="<?= e(strtolower((string) ($product['type_uk'] ?? ''))) ?>" data-reveal>
    <a href="<?= e(path_url('/store/products/' . ($product['key'] ?? ''))) ?>" aria-label="Відкрити товар <?= e(localized($product, 'name')) ?>"><img class="product-image-contain" src="<?= e(asset($product['image'] ?? 'assets/img/krai/premium.png')) ?>" width="640" height="640" loading="lazy" alt="<?= e(localized($product, 'name')) ?>"></a>
    <span class="discount <?= ($product['accent'] ?? '') === 'yellow' ? 'yellow' : '' ?>"><?= e($product['badge'] ?? '') ?></span>
    <div>
        <span class="eyebrow"><?= e(localized($product, 'type')) ?></span>
        <h3><a href="<?= e(path_url('/store/products/' . ($product['key'] ?? ''))) ?>"><?= e(localized($product, 'name')) ?></a></h3>
        <p><?= e(localized($product, 'description')) ?></p>
        <div class="price-line"><strong>₴<?= e($product['price'] ?? 0) ?></strong><?php if ($product['old_price']): ?><del>₴<?= e($product['old_price']) ?></del><?php endif; ?><span class="coin-price">Або <?= e($product['coins'] ?? 0) ?> <b>●</b></span></div>
        <div class="product-actions"><button class="button <?= ($product['accent'] ?? '') === 'yellow' ? 'button-yellow' : 'button-primary' ?>" type="button" data-add-cart data-key="<?= e($product['key'] ?? '') ?>" data-name="<?= e(localized($product, 'name')) ?>" data-price="<?= e($product['price'] ?? 0) ?>" data-image="<?= e($product['image'] ?? '') ?>"><?= icon('shopping-cart-simple') ?> <?= e(t('common.buy')) ?></button><button class="favorite" type="button" data-favorite data-favorite-key="product:<?= e($product['key'] ?? '') ?>" data-favorite-label-add="<?= e(t('servers_ui.favorite_add')) ?>" data-favorite-label-remove="<?= e(t('servers_ui.favorite_remove', $locale === 'en' ? 'Remove from favorites' : 'Видалити з улюблених')) ?>" aria-label="<?= e(t('servers_ui.favorite_add')) ?>"><?= icon('heart') ?></button></div>
    </div>
</article>
