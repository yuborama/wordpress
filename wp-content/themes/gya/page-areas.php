<?php
/**
 * Template Name: GYA Practice Areas
 * Template Post Type: page
 */

if (!defined('ABSPATH')) {
    exit;
}

$areas = array();
$areas_query = new WP_Query(
    array(
        'post_type' => 'gya_category',
        'post_status' => 'publish',
        'posts_per_page' => 6,
        'orderby' => array(
            'menu_order' => 'ASC',
            'date' => 'ASC',
        ),
        'no_found_rows' => true,
    )
);

if ($areas_query->have_posts()) {
    while ($areas_query->have_posts()) {
        $areas_query->the_post();

        $area_id = get_the_ID();
        $title = get_the_title();
        $description = gya_get_post_field_value('short_description', $area_id, '');

        if ($description === '') {
            $description = wp_trim_words(wp_strip_all_tags(gya_get_post_field_value('long_description', $area_id, '')), 18, '...');
        }

        $areas[] = array(
            'title' => $title,
            'description' => $description,
            'url' => get_permalink($area_id),
            'image' => gya_language_post_thumbnail_url($area_id, 'large'),
        );
    }

    wp_reset_postdata();
}

if (empty($areas)) {
    $areas = array(
        array('title' => __('Fiscal y Financiero', 'gya'), 'description' => __('Estrategias fiscales, cumplimiento y optimización financiera para operar con mayor claridad y seguridad.', 'gya'), 'url' => '', 'image' => ''),
        array('title' => __('Legal', 'gya'), 'description' => __('Asesoría legal estratégica para acompañar el crecimiento y operación de tu empresa.', 'gya'), 'url' => '', 'image' => ''),
        array('title' => __('Auditoría', 'gya'), 'description' => __('Auditoría financiera, fiscal y operativa con enfoque en transparencia, control y reducción de riesgos.', 'gya'), 'url' => '', 'image' => ''),
        array('title' => __('Nóminas', 'gya'), 'description' => __('Apoyamos a las empresas en la administración y cumplimiento de sus procesos de nómina y seguridad social.', 'gya'), 'url' => '', 'image' => ''),
        array('title' => __('EPT', 'gya'), 'description' => __('Acompañamos al cumplimiento de obligaciones en materia de estudios de precios de transferencia.', 'gya'), 'url' => '', 'image' => ''),
        array('title' => __('T.I.', 'gya'), 'description' => __('Soluciones a la medida para atender necesidades específicas de negocio.', 'gya'), 'url' => '', 'image' => ''),
    );
}

get_header();
?>
<main class="home-redesign areas-page">
    <section class="gya-areas gya-grid-bg" aria-labelledby="areas-title">
        <div class="gya-design-shell">
            <h1 id="areas-title"><?php esc_html_e('ÁREAS', 'gya'); ?></h1>
            <div class="gya-areas__grid">
                <?php foreach ($areas as $area) : ?>
                    <?php if ($area['url']) : ?>
                        <a class="gya-area-card" href="<?php echo esc_url($area['url']); ?>">
                    <?php else : ?>
                        <article class="gya-area-card">
                    <?php endif; ?>
                        <?php if ($area['image']) : ?>
                            <img src="<?php echo esc_url($area['image']); ?>" alt="<?php echo esc_attr($area['title']); ?>" loading="lazy">
                        <?php endif; ?>
                        <span><?php echo esc_html($area['title']); ?></span>
                        <p><?php echo esc_html($area['description']); ?></p>
                    <?php if ($area['url']) : ?>
                            <i aria-hidden="true">→</i>
                        </a>
                    <?php else : ?>
                        </article>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php get_template_part('template-parts/relations-section'); ?>
</main>
<?php
get_footer();
