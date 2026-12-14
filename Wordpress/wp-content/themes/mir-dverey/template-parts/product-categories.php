<?php $categories = md_catalog_terms('product_cat'); ?>
<div class="custom md-product-categories">
    <?php foreach (array_chunk($categories, 4) as $row) : ?>
        <div class="row">
            <?php foreach ($row as $category) : ?>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <a class="item1" href="<?php echo esc_url(get_term_link($category)); ?>">
                        <?php echo wp_get_attachment_image((int) get_term_meta($category->term_id, 'thumbnail_id', true), 'full', false, ['class' => 'pic', 'alt' => '']); ?>
                        <div class="ttl_i"><div class="ttl"><?php echo esc_html($category->name); ?></div></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
