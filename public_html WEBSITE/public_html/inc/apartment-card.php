<?php
$services = get_apartment_services((int) $apartment['id']);
?>
<article class="card apartment-card">
    <a class="apartment-image" href="<?= h(url('apartment/' . $apartment['slug'] . '/')); ?>">
        <img src="<?= h(upload_url($apartment['main_image'])); ?>" alt="<?= h(t_apt($apartment, 'title')); ?>">
        <?php if ((int) $apartment['show_price'] === 1) : ?>
            <span class="price-badge"><?= h(t('from_label')); ?> $<?= number_format((float) $apartment['price_per_night'], 0); ?> / <?= h(t('per_night')); ?></span>
        <?php else : ?>
            <span class="price-badge"><?= h(t('book_on_request')); ?></span>
        <?php endif; ?>
    </a>
    <div class="card-body">
        <h3><a href="<?= h(url('apartment/' . $apartment['slug'] . '/')); ?>"><?= h(t_apt($apartment, 'title')); ?></a></h3>
        <p><?= h(t_apt($apartment, 'short_description')); ?></p>
        <div class="meta compact-meta">
            <span><i class="fa-solid fa-user-group"></i> <?= (int) $apartment['max_adults']; ?> <?= h(t('adults_label')); ?></span>
            <span><i class="fa-solid fa-child"></i> <?= (int) $apartment['max_children']; ?> <?= h(t('children_label')); ?></span>
            <span><i class="fa-solid fa-baby"></i> <?= (int) $apartment['max_infants']; ?> <?= h(t('infants_label')); ?></span>
        </div>
        <div class="service-pills">
            <?php foreach (array_slice($services, 0, 4) as $service) : ?>
                <span><i class="<?= h($service['icon']); ?>"></i><?= h($service['title']); ?></span>
            <?php endforeach; ?>
        </div>
        <a class="card-link" href="<?= h(url('apartment/' . $apartment['slug'] . '/')); ?>"><?= h(t('btn_view_details')); ?> <i class="fa-solid fa-arrow-right"></i></a>
    </div>
</article>
