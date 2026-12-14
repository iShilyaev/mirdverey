<?php $brands = md_catalog_terms('product_brand'); ?>
<?php if ($brands) : ?>
    <section id="sp-section-14" aria-labelledby="md-brands-title">
        <div class="container"><div class="container-inner"><div class="row"><div id="sp-user4" class="col-lg-12"><div class="sp-column"><div class="sp-module">
            <h3 id="md-brands-title" class="sp-module-title">Бренды</h3>
            <div class="sp-module-content"><div class="manufacturer-slider">
                <?php foreach ($brands as $brand) : ?>
                    <div class="manufacturer-block">
                        <a href="<?php echo esc_url(get_term_link($brand)); ?>" aria-label="<?php echo esc_attr($brand->name); ?>">
                            <div class="manufacturer-image">
                                <?php $image = (int) get_term_meta($brand->term_id, 'thumbnail_id', true); ?>
                                <?php if ($image) : ?>
                                    <?php echo wp_get_attachment_image($image, 'full', false, ['alt' => $brand->name]); ?>
                                <?php else : ?><span class="md-brand-name"><?php echo esc_html($brand->name); ?></span><?php endif; ?>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div></div>
        </div></div></div></div></div></div>
    </section>
<?php endif; ?>
