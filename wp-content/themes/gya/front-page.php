<?php

if (!defined('ABSPATH')) {
    exit;
}

$page_id = get_queried_object_id();
$source_language = function_exists('pll_default_language') ? pll_default_language() : '';
if ($source_language && $source_language === pll_current_language()) {
    $source_language = '';
}

$hero_slides = gya_get_hero_slides_from_posts();
$hero_image = '';
if ($source_language && (!$hero_slides || in_array('', array_column($hero_slides, 'image'), true))) {
    $source_images = array_filter(array_column(gya_get_hero_slides_from_posts($source_language), 'image'));
    $hero_image = reset($source_images) ?: '';
}

if (empty($hero_slides)) {
    $hero_slides[] = array(
        'eyebrow' => '',
        'title' => __('Estrategia y experiencia para decisiones que generan valor.', 'gya'),
        'body' => __('G&A es una firma boutique de consultoría y asesoría empresarial que integra experiencia fiscal, financiera, jurídica y corporativa para acompañar a las empresas con claridad, certeza y visión estratégica.', 'gya'),
        'cta' => __('LA FIRMA', 'gya'),
        'href' => gya_language_page_url('weare'),
        'image' => $hero_image,
    );
}

foreach ($hero_slides as &$hero_slide) {
    if (empty($hero_slide['image'])) {
        $hero_slide['image'] = $hero_image;
    }
}
unset($hero_slide);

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

$areas = array();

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
        'fiscal-y-financiero' => array('title' => __('Fiscal y Financiero', 'gya'), 'description' => __('Estrategias fiscales, cumplimiento y optimización financiera para operar con mayor claridad y seguridad.', 'gya'), 'url' => '#', 'image' => ''),
        'legal-corporativo' => array('title' => __('Legal', 'gya'), 'description' => __('Asesoría legal estratégica para acompañar el crecimiento y operación de tu empresa.', 'gya'), 'url' => '#', 'image' => ''),
        'auditoria' => array('title' => __('Auditoría', 'gya'), 'description' => __('Auditoría financiera, fiscal y operativa con enfoque en transparencia, control y reducción de riesgos.', 'gya'), 'url' => '#', 'image' => ''),
        'nominas' => array('title' => __('Nóminas', 'gya'), 'description' => __('Apoyamos a las empresas en la administración y cumplimiento de sus procesos de nómina y seguridad social.', 'gya'), 'url' => '#', 'image' => ''),
        'ept' => array('title' => __('EPT', 'gya'), 'description' => __('Acompañamos el cumplimiento de obligaciones en materia de estudios de precios de transferencia.', 'gya'), 'url' => '#', 'image' => ''),
        'tecnologia-de-informacion' => array('title' => __('T.I.', 'gya'), 'description' => __('Soluciones a la medida para atender necesidades específicas de negocio.', 'gya'), 'url' => '#', 'image' => ''),
    );

    if ($source_language) {
        $source_areas = get_posts(array(
            'post_type' => 'gya_category',
            'post_status' => 'publish',
            'posts_per_page' => count($areas),
            'post_name__in' => array_keys($areas),
            'lang' => $source_language,
            'suppress_filters' => false,
        ));

        foreach ($source_areas as $source_area) {
            $areas[$source_area->post_name]['image'] = get_the_post_thumbnail_url($source_area, 'large');
        }
    }
}

get_header();
?>
<main class="home-redesign">
    <section class="gya-hero" aria-labelledby="hero-title" data-gya-hero>
        <div class="gya-hero__media-stack" aria-hidden="true">
            <?php foreach ($hero_slides as $index => $slide) : ?>
                <?php if (!empty($slide['image'])) : ?>
                    <div
                        class="gya-hero__media <?php echo $index === 0 ? 'is-active' : ''; ?>"
                        style="background-image:url('<?php echo esc_url($slide['image']); ?>');"
                        data-gya-hero-media="<?php echo esc_attr((string) $index); ?>"></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <div class="gya-design-shell gya-hero__content" aria-live="polite">
            <?php foreach ($hero_slides as $index => $slide) : ?>
                <div class="gya-hero__slide <?php echo $index === 0 ? 'is-active' : ''; ?>" data-gya-hero-slide="<?php echo esc_attr((string) $index); ?>">
                    <?php if (!empty($slide['eyebrow'])) : ?>
                        <span class="gya-hero__eyebrow"><?php echo esc_html($slide['eyebrow']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($slide['title'])) : ?>
                        <h1<?php echo $index === 0 ? ' id="hero-title"' : ''; ?>><?php echo esc_html($slide['title']); ?></h1>
                    <?php endif; ?>
                    <?php if (!empty($slide['body'])) : ?>
                        <p><?php echo esc_html($slide['body']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($slide['cta']) && !empty($slide['href'])) : ?>
                        <a class="gya-orange-button" href="<?php echo esc_url($slide['href']); ?>"><?php echo esc_html($slide['cta']); ?> <span aria-hidden="true">→</span></a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php get_template_part('template-parts/stats'); ?>

    <?php get_template_part('template-parts/services', null, array('page_id' => $page_id, 'home_cards' => true)); ?>

    <section class="gya-areas gya-grid-bg" id="areas">
        <div class="gya-design-shell">
            <h2><?php esc_html_e('ÁREAS', 'gya'); ?></h2>
            <div class="gya-areas__grid">
                <?php foreach (array_slice($areas, 0, 6) as $area) : ?>
                    <?php if ($area['url'] === '#') : ?>
                        <article class="gya-area-card">
                    <?php else : ?>
                        <a class="gya-area-card" href="<?php echo esc_url($area['url']); ?>">
                    <?php endif; ?>
                        <?php if (!empty($area['image'])) : ?>
                            <img src="<?php echo esc_url($area['image']); ?>" alt="<?php echo esc_attr($area['title']); ?>" loading="lazy">
                        <?php endif; ?>
                        <span><?php echo esc_html($area['title']); ?></span>
                        <p><?php echo esc_html($area['description']); ?></p>
                    <?php if ($area['url'] === '#') : ?>
                        </article>
                    <?php else : ?>
                            <i aria-hidden="true">→</i>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php get_template_part('template-parts/insights', null, array('page_id' => $page_id, 'home_cards' => true)); ?>

    <?php
    get_template_part(
        'template-parts/relations-section',
        null,
        array(
            'section_id' => 'nosotros',
            'cta_url' => gya_language_page_url('contact'),
        )
    );
    ?>

    <section class="gya-distinguish gya-grid-bg" id="servicios">
        <div class="gya-design-shell">
            <h2><?php esc_html_e('LO QUE NOS DISTINGUE', 'gya'); ?></h2>
            <div class="gya-distinguish__grid">
                <article>
                    <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/nosotros/seguimiento.svg'); ?>" alt="">
                    <h3><?php esc_html_e('TECNOLOGÍA Y SEGUIMIENTO', 'gya'); ?></h3>
                    <p><?php esc_html_e('Integramos herramientas y metodologías de trabajo que nos permiten dar seguimiento a proyectos, centralizar información clave y mantener una comunicación más clara durante cada etapa del servicio.', 'gya'); ?></p>
                </article>
                <article>
                    <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/nosotros/iso.svg'); ?>" alt="">
                    <h3><?php esc_html_e('CALIDAD CERTIFICADA', 'gya'); ?></h3>
                    <p><?php esc_html_e('Nuestra firma evalúa y fortalece continuamente sus procesos mediante un Sistema de Calidad ISO 9001:2015, con el objetivo de ofrecer un servicio más sólido, ordenado y confiable.', 'gya'); ?></p>
                </article>
                <article>
                    <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/nosotros/defensa.svg'); ?>" alt="">
                    <h3><?php esc_html_e('RECONOCIMIENTO', 'gya'); ?></h3>
                    <p><?php esc_html_e('G&A fue reconocida por segundo año consecutivo por la revista Defensa Fiscal como una de las Grandes Firmas de Fiscalistas en México, reflejo de la experiencia y especialización de nuestro equipo.', 'gya'); ?></p>
                </article>
            </div>
        </div>
    </section>

    <?php get_template_part('template-parts/clients'); ?>
</main>
<?php
get_footer();
