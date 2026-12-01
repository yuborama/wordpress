<?php

if (!defined('ABSPATH')) {
    exit;
}

get_header();

while (have_posts()) :
    the_post();

    $category_id = get_the_ID();
    $category_title = get_the_title();
    $category_description = gya_get_post_field_value('short_description', $category_id, '');

    if ($category_description === '') {
        $category_description = wp_trim_words(wp_strip_all_tags(gya_get_post_field_value('long_description', $category_id, '')), 28, '...');
    }

    $hero_image = gya_language_post_thumbnail_url($category_id, 'full');

    $subcategories_query = new WP_Query(
        array(
            'post_type' => 'gya_subcategory',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => array(
                'menu_order' => 'ASC',
                'date' => 'ASC',
            ),
            'meta_query' => gya_relationship_meta_query('parent_category', $category_id),
            'no_found_rows' => true,
        )
    );
    ?>
    <main class="category-detail">
        <section class="category-detail-hero" aria-labelledby="category-title">
            <?php if ($hero_image) : ?>
                <div class="category-detail-hero__image" style="background-image:url('<?php echo esc_url($hero_image); ?>');"></div>
            <?php endif; ?>
            <div class="shell category-detail-hero__inner">
                <h1 id="category-title"><?php echo esc_html($category_title); ?></h1>
                <?php if ($category_description !== '') : ?>
                    <p><?php echo esc_html($category_description); ?></p>
                <?php endif; ?>
            </div>
        </section>

        <section class="category-detail-solutions" aria-labelledby="solutions-title">
            <div class="shell">
                <h2 class="category-detail-eyebrow" id="solutions-title"><?php esc_html_e('SOLUCIONES', 'gya'); ?></h2>
                <?php if ($subcategories_query->have_posts()) : ?>
                    <div class="category-detail-solutions-grid">
                        <?php while ($subcategories_query->have_posts()) : ?>
                            <?php
                            $subcategories_query->the_post();
                            $subcategory_id = get_the_ID();
                            $subcategory_title = gya_get_post_field_value('title', $subcategory_id, get_the_title());
                            $subcategory_description = gya_get_post_field_value('description', $subcategory_id, '');
                            ?>
                            <article class="category-detail-solution-card">
                                <h3><?php echo esc_html($subcategory_title); ?></h3>
                                <?php if ($subcategory_description !== '') : ?>
                                    <p><?php echo esc_html($subcategory_description); ?></p>
                                <?php endif; ?>
                            </article>
                        <?php endwhile; ?>
                    </div>
                    <?php wp_reset_postdata(); ?>
                <?php else : ?>
                    <p class="category-detail-empty"><?php esc_html_e('No hay soluciones publicadas para esta área.', 'gya'); ?></p>
                <?php endif; ?>
            </div>
        </section>

        <?php
        get_template_part(
            'template-parts/relations-section',
            null,
            array(
                'section_class' => 'category-detail-relations',
                'inner_class' => 'shell category-detail-relations__grid',
                'copy_class' => '',
                'title_id' => 'category-relations-title',
            )
        );
        ?>
    </main>
    <?php
endwhile;

get_footer();
