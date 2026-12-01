<?php

if (!defined('ABSPATH')) {
    exit;
}

require_once get_template_directory() . '/inc/site-data.php';
require_once get_template_directory() . '/inc/theme-helpers.php';
require_once get_template_directory() . '/inc/languages.php';
require_once get_template_directory() . '/inc/platform-access.php';
require_once get_template_directory() . '/inc/virtual-pages.php';
require_once get_template_directory() . '/inc/hero-slides.php';
require_once get_template_directory() . '/inc/acf-fields.php';
require_once get_template_directory() . '/inc/seed-front-page.php';
require_once get_template_directory() . '/inc/gya-email-settings.php';
require_once get_template_directory() . '/inc/gya-email-resend.php';
require_once get_template_directory() . '/inc/gya-contact-form.php';

function gya_theme_setup()
{
    load_theme_textdomain('gya', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('menus');
    add_theme_support('custom-logo');
    add_theme_support('editor-styles');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'));

    register_nav_menus(
        array(
            'primary' => __('Menu principal', 'gya'),
            'footer' => __('Menu de footer', 'gya'),
        )
    );
}
add_action('after_setup_theme', 'gya_theme_setup');

function gya_register_categories_cpt()
{
    register_post_type('gya_category', [
        'labels' => [
            'name' => 'Categorías',
            'singular_name' => 'Categoría',
            'add_new_item' => 'Agregar nueva categoría',
            'edit_item' => 'Editar categoría',
        ],
        'public' => true,
        'menu_icon' => 'dashicons-category',
        'supports' => ['title', 'thumbnail'],
        'has_archive' => false,
        'rewrite' => array(
            'slug' => 'areas',
            'with_front' => false,
        ),
        'show_in_rest' => true,
    ]);
}
add_action('init', 'gya_register_categories_cpt');

function gya_register_subcategories_cpt()
{
    register_post_type('gya_subcategory', [
        'labels' => [
            'name' => 'Subcategorías',
            'singular_name' => 'Subcategoría',
            'add_new_item' => 'Agregar nueva subcategoría',
            'edit_item' => 'Editar subcategoría',
        ],
        'public' => true,
        'menu_icon' => 'dashicons-tag',
        'supports' => ['title'],
        'show_in_rest' => true,
    ]);
}
add_action('init', 'gya_register_subcategories_cpt');

function gya_relationship_meta_query($field_name, $post_id)
{
    return array(
        'relation' => 'OR',
        array(
            'key' => $field_name,
            'value' => (string) $post_id,
            'compare' => '=',
        ),
        array(
            'key' => $field_name,
            'value' => '"' . (int) $post_id . '"',
            'compare' => 'LIKE',
        ),
        array(
            'key' => $field_name,
            'value' => 'i:' . (int) $post_id . ';',
            'compare' => 'LIKE',
        ),
    );
}

function gya_subcategory_admin_parent_filter($post_type)
{
    if ($post_type !== 'gya_subcategory') {
        return;
    }

    $selected_category = isset($_GET['gya_parent_category']) ? absint($_GET['gya_parent_category']) : 0;
    $categories = get_posts(
        array(
            'post_type' => 'gya_category',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
            'no_found_rows' => true,
        )
    );

    if (empty($categories)) {
        return;
    }
    ?>
    <select name="gya_parent_category" id="gya-parent-category-filter">
        <option value=""><?php echo esc_html__('Todas las categorías', 'gya'); ?></option>
        <?php foreach ($categories as $category) : ?>
            <option value="<?php echo esc_attr((string) $category->ID); ?>" <?php selected($selected_category, $category->ID); ?>>
                <?php echo esc_html(get_the_title($category)); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php
}
add_action('restrict_manage_posts', 'gya_subcategory_admin_parent_filter');

function gya_filter_subcategories_by_parent_category($query)
{
    if (!is_admin() || !$query->is_main_query()) {
        return;
    }

    $post_type = $query->get('post_type');

    if ($post_type !== 'gya_subcategory') {
        return;
    }

    $selected_category = isset($_GET['gya_parent_category']) ? absint($_GET['gya_parent_category']) : 0;

    if (!$selected_category) {
        return;
    }

    $existing_meta_query = $query->get('meta_query');
    $parent_meta_query = gya_relationship_meta_query('parent_category', $selected_category);

    if (!empty($existing_meta_query)) {
        $query->set(
            'meta_query',
            array(
                'relation' => 'AND',
                $existing_meta_query,
                $parent_meta_query,
            )
        );
        return;
    }

    $query->set('meta_query', $parent_meta_query);
}
add_action('pre_get_posts', 'gya_filter_subcategories_by_parent_category');

function gya_subcategory_admin_columns($columns)
{
    $updated_columns = array();

    foreach ($columns as $key => $label) {
        $updated_columns[$key] = $label;

        if ($key === 'title') {
            $updated_columns['gya_parent_category'] = __('Categoría padre', 'gya');
        }
    }

    return $updated_columns;
}
add_filter('manage_gya_subcategory_posts_columns', 'gya_subcategory_admin_columns');

function gya_subcategory_admin_column_content($column, $post_id)
{
    if ($column !== 'gya_parent_category') {
        return;
    }

    $parent_categories = gya_get_post_field_value('parent_category', $post_id, array());
    $parent_categories = is_array($parent_categories) ? $parent_categories : array($parent_categories);
    $parent_names = array();

    foreach ($parent_categories as $parent_category) {
        $parent_id = $parent_category instanceof WP_Post ? $parent_category->ID : absint($parent_category);

        if ($parent_id) {
            $parent_names[] = get_the_title($parent_id);
        }
    }

    echo !empty($parent_names) ? esc_html(implode(', ', $parent_names)) : '&mdash;';
}
add_action('manage_gya_subcategory_posts_custom_column', 'gya_subcategory_admin_column_content', 10, 2);

function gya_register_como_ayudamos_cpt()
{
    $labels = array(
        'name' => 'Lo que nos distingue',
        'singular_name' => 'Item Lo que nos distingue',
        'menu_name' => 'Lo que nos distingue',
        'name_admin_bar' => 'Item Lo que nos distingue',
        'add_new' => 'Agregar nuevo',
        'add_new_item' => 'Agregar nuevo item',
        'new_item' => 'Nuevo item',
        'edit_item' => 'Editar item',
        'view_item' => 'Ver item',
        'all_items' => 'Todos los items',
        'search_items' => 'Buscar items',
        'not_found' => 'No se encontraron items',
        'not_found_in_trash' => 'No hay items en la papelera',
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_icon' => 'dashicons-heart',
        'query_var' => true,
        'rewrite' => array('slug' => 'como-ayudamos'),
        'capability_type' => 'post',
        'has_archive' => false,
        'hierarchical' => false,
        'menu_position' => 22,
        'supports' => array('title'),
        'show_in_rest' => true,
    );

    register_post_type('como_ayudamos', $args);
}
add_action('init', 'gya_register_como_ayudamos_cpt');

function gya_register_team_member_cpt()
{
    $labels = array(
        'name' => 'Nuestro equipo',
        'singular_name' => 'Miembro del equipo',
        'menu_name' => 'Nuestro equipo',
        'name_admin_bar' => 'Miembro del equipo',
        'add_new' => 'Añadir nuevo',
        'add_new_item' => 'Añadir nuevo miembro',
        'new_item' => 'Nuevo miembro',
        'edit_item' => 'Editar miembro',
        'view_item' => 'Ver miembro',
        'all_items' => 'Todos los miembros',
        'search_items' => 'Buscar miembros',
        'not_found' => 'No se encontraron miembros',
        'not_found_in_trash' => 'No se encontraron miembros en la papelera',
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_icon' => 'dashicons-groups',
        'supports' => array('title', 'thumbnail', 'page-attributes'),
        'has_archive' => false,
        'rewrite' => array('slug' => 'equipo'),
        'show_in_rest' => true,
    );

    register_post_type('team_member', $args);
}
add_action('init', 'gya_register_team_member_cpt');

function gya_register_team_category_taxonomy()
{
    register_taxonomy(
        'team_category',
        array('team_member'),
        array(
            'labels' => array(
                'name' => 'Categorías del equipo',
                'singular_name' => 'Categoría del equipo',
                'search_items' => 'Buscar categorías',
                'all_items' => 'Todas las categorías',
                'edit_item' => 'Editar categoría',
                'update_item' => 'Actualizar categoría',
                'add_new_item' => 'Añadir categoría',
                'new_item_name' => 'Nombre de la categoría',
                'menu_name' => 'Categorías',
            ),
            'public' => false,
            'show_ui' => true,
            'show_admin_column' => true,
            'show_in_rest' => true,
            'hierarchical' => true,
            'query_var' => true,
            'rewrite' => false,
        )
    );
}
add_action('init', 'gya_register_team_category_taxonomy');

function gya_seed_team_categories()
{
    $categories = array(
        'socios' => 'Socios',
        'directores' => 'Directores',
        'gerentes' => 'Gerentes',
        'colaboradores' => 'Colaboradores',
    );

    foreach ($categories as $slug => $name) {
        if (!term_exists($slug, 'team_category')) {
            wp_insert_term($name, 'team_category', array('slug' => $slug));
        }
    }

    if (get_option('gya_team_categories_migrated')) {
        return;
    }

    $members = get_posts(array(
        'post_type' => 'team_member',
        'post_status' => 'any',
        'posts_per_page' => -1,
        'orderby' => 'date',
        'order' => 'ASC',
    ));

    foreach ($members as $index => $member) {
        if (!has_term('', 'team_category', $member->ID)) {
            $position = gya_get_post_field_value('position', $member->ID, '');
            $normalized = function_exists('remove_accents') ? remove_accents(strtolower($position)) : strtolower($position);
            $category = 'colaboradores';

            if (strpos($normalized, 'socio') !== false) {
                $category = 'socios';
            } elseif (strpos($normalized, 'director') !== false) {
                $category = 'directores';
            } elseif (strpos($normalized, 'gerente') !== false) {
                $category = 'gerentes';
            }

            wp_set_object_terms($member->ID, $category, 'team_category');
        }

        if ((int) $member->menu_order === 0) {
            wp_update_post(array('ID' => $member->ID, 'menu_order' => $index + 1));
        }
    }

    update_option('gya_team_categories_migrated', 1, false);
}
add_action('init', 'gya_seed_team_categories', 20);

function gya_team_admin_columns($columns)
{
    $ordered = array();

    foreach ($columns as $key => $label) {
        if ($key === 'title') {
            $ordered['gya_team_order'] = '<span class="dashicons dashicons-menu" aria-label="Orden"></span>';
        }
        $ordered[$key] = $label;
    }

    return $ordered;
}
add_filter('manage_team_member_posts_columns', 'gya_team_admin_columns');

function gya_team_admin_column_content($column, $post_id)
{
    if ($column === 'gya_team_order') {
        echo '<button type="button" class="gya-order-handle" aria-label="Mover integrante" title="Arrastra para cambiar el orden"><span class="dashicons dashicons-move"></span></button>';
    }
}
add_action('manage_team_member_posts_custom_column', 'gya_team_admin_column_content', 10, 2);

function gya_team_admin_order($query)
{
    if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'team_member') {
        return;
    }

    $query->set('orderby', array('menu_order' => 'ASC', 'title' => 'ASC'));
    $query->set('order', 'ASC');
    $query->set('posts_per_page', -1);
}
add_action('pre_get_posts', 'gya_team_admin_order');

function gya_team_category_filter()
{
    global $typenow;

    if ($typenow !== 'team_member') {
        return;
    }

    wp_dropdown_categories(array(
        'show_option_all' => 'Todas las categorías',
        'taxonomy' => 'team_category',
        'name' => 'team_category',
        'orderby' => 'name',
        'selected' => isset($_GET['team_category']) ? sanitize_text_field(wp_unslash($_GET['team_category'])) : '',
        'value_field' => 'slug',
        'hide_empty' => false,
    ));
}
add_action('restrict_manage_posts', 'gya_team_category_filter');

function gya_team_admin_assets($hook)
{
    if ($hook !== 'edit.php' || get_current_screen()->post_type !== 'team_member') {
        return;
    }

    $script_path = get_template_directory() . '/assets/js/team-admin-order.js';
    $style_path = get_template_directory() . '/assets/css/team-admin.css';

    wp_enqueue_script('jquery-ui-sortable');
    wp_enqueue_script('gya-team-admin-order', get_template_directory_uri() . '/assets/js/team-admin-order.js', array('jquery', 'jquery-ui-sortable'), filemtime($script_path), true);
    wp_localize_script('gya-team-admin-order', 'gyaTeamOrder', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('gya_team_order'),
        'errorMessage' => 'No se pudo guardar el orden. Recarga la página e inténtalo de nuevo.',
    ));
    wp_enqueue_style('gya-team-admin', get_template_directory_uri() . '/assets/css/team-admin.css', array(), filemtime($style_path));
}
add_action('admin_enqueue_scripts', 'gya_team_admin_assets');

function gya_save_team_order()
{
    check_ajax_referer('gya_team_order', 'nonce');

    if (!current_user_can('edit_posts')) {
        wp_send_json_error(array('message' => 'No tienes permisos para ordenar integrantes.'), 403);
    }

    $post_ids = isset($_POST['postIds']) ? array_map('absint', (array) $_POST['postIds']) : array();

    foreach ($post_ids as $index => $post_id) {
        if (get_post_type($post_id) === 'team_member' && current_user_can('edit_post', $post_id)) {
            wp_update_post(array('ID' => $post_id, 'menu_order' => $index + 1));
        }
    }

    wp_send_json_success();
}
add_action('wp_ajax_gya_save_team_order', 'gya_save_team_order');

function gya_register_insights_cpt() {
    register_post_type('insights', array(
        'labels' => array(
            'name' => 'Insights',
            'singular_name' => 'Insight',
            'add_new' => 'Agregar Insight',
            'add_new_item' => 'Agregar nuevo Insight',
            'edit_item' => 'Editar Insight',
            'new_item' => 'Nuevo Insight',
            'view_item' => 'Ver Insight',
            'search_items' => 'Buscar Insights',
            'not_found' => 'No se encontraron Insights',
            'not_found_in_trash' => 'No se encontraron Insights en la papelera',
        ),
        'public' => true,
        'menu_icon' => 'dashicons-lightbulb',
        'supports' => array('title', 'thumbnail'),
        'has_archive' => true,
        'rewrite' => array('slug' => 'insights'),
        'show_in_rest' => true,
    ));
}
add_action('init', 'gya_register_insights_cpt');

function gya_flush_rewrite_rules_once()
{
    $rewrite_version = '20260920_areas_category_urls';

    if (get_option('gya_rewrite_rules_version') === $rewrite_version) {
        return;
    }

    flush_rewrite_rules(false);
    update_option('gya_rewrite_rules_version', $rewrite_version);
}
add_action('init', 'gya_flush_rewrite_rules_once', 30);

function gya_is_team_page_request()
{
    global $wp;

    $request = isset($wp->request) ? trim((string) $wp->request, '/') : '';

    return is_page('team') || is_page_template('page-team.php') || $request === 'team';
}

function gya_is_weare_page_request()
{
    global $wp;

    $request = isset($wp->request) ? trim((string) $wp->request, '/') : '';

    return is_page('weare') || is_page_template('page-weare.php') || $request === 'weare';
}

function gya_is_contact_page_request()
{
    global $wp;

    $request = isset($wp->request) ? trim((string) $wp->request, '/') : '';

    return is_page('contact') || is_page_template('page-contact.php') || $request === 'contact';
}

function gya_is_areas_page_request()
{
    global $wp;

    $request = isset($wp->request) ? trim((string) $wp->request, '/') : '';

    return is_page('areas') || is_page_template('page-areas.php') || $request === 'areas';
}

function gya_is_privacy_page_request()
{
    global $wp;

    $request = isset($wp->request) ? trim((string) $wp->request, '/') : '';

    return is_page('privacy') || is_page('aviso-de-privacidad') || in_array($request, array('privacy', 'aviso-de-privacidad'), true);
}

function gya_is_cookies_page_request()
{
    global $wp;

    $request = isset($wp->request) ? trim((string) $wp->request, '/') : '';

    return is_page('cookies') || is_page('politica-de-cookies') || in_array($request, array('cookies', 'politica-de-cookies'), true);
}

function gya_enqueue_assets()
{
    $theme_version = wp_get_theme()->get('Version');
    $css_path = get_template_directory() . '/assets/css/main.css';
    $hero_css_path = get_template_directory() . '/assets/css/hero.css';
    $home_redesign_css_path = get_template_directory() . '/assets/css/home-redesign.css';
    $solutions_css_path = get_template_directory() . '/assets/css/solutions.css';
    $areas_page_css_path = get_template_directory() . '/assets/css/areas-page.css';
    $insights_css_path = get_template_directory() . '/assets/css/insights.css';
    $insights_archive_css_path = get_template_directory() . '/assets/css/insights-archive.css';
    $insight_detail_css_path = get_template_directory() . '/assets/css/insight-detail.css';
    $service_detail_css_path = get_template_directory() . '/assets/css/service-detail.css';
    $category_detail_css_path = get_template_directory() . '/assets/css/category-detail.css';
    $cta_css_path = get_template_directory() . '/assets/css/cta-banner.css';
    $iso_banner_css_path = get_template_directory() . '/assets/css/iso-banner.css';
    $services_css_path = get_template_directory() . '/assets/css/services.css';
    $team_css_path = get_template_directory() . '/assets/css/team.css';
    $team_page_css_path = get_template_directory() . '/assets/css/team-page.css';
    $team_detail_css_path = get_template_directory() . '/assets/css/team-detail.css';
    $weare_page_css_path = get_template_directory() . '/assets/css/weare-page.css';
    $contact_page_css_path = get_template_directory() . '/assets/css/contact-page.css';
    $privacy_page_css_path = get_template_directory() . '/assets/css/privacy-page.css';
    $intro_loader_css_path = get_template_directory() . '/assets/css/intro-loader.css';
    $js_path = get_template_directory() . '/assets/js/main.js';
    $contact_form_js_path = get_template_directory() . '/assets/js/contact-form.js';
    $intro_loader_js_path = get_template_directory() . '/assets/js/intro-loader.js';
    $intro_lottie_path = get_template_directory() . '/assets/lottie/intro_white.json';

    wp_enqueue_style(
        'gya-main-style',
        get_template_directory_uri() . '/assets/css/main.css',
        array(),
        file_exists($css_path) ? filemtime($css_path) : $theme_version
    );

    wp_enqueue_style(
        'gya-hero-style',
        get_template_directory_uri() . '/assets/css/hero.css',
        array('gya-main-style'),
        file_exists($hero_css_path) ? filemtime($hero_css_path) : $theme_version
    );

    wp_enqueue_style(
        'gya-solutions-style',
        get_template_directory_uri() . '/assets/css/solutions.css',
        array('gya-main-style'),
        file_exists($solutions_css_path) ? filemtime($solutions_css_path) : $theme_version
    );

    wp_enqueue_style(
        'gya-insights-style',
        get_template_directory_uri() . '/assets/css/insights.css',
        array('gya-main-style'),
        file_exists($insights_css_path) ? filemtime($insights_css_path) : $theme_version
    );

    if (is_post_type_archive('insights')) {
        wp_enqueue_style(
            'gya-insights-archive-style',
            get_template_directory_uri() . '/assets/css/insights-archive.css',
            array('gya-main-style', 'gya-insights-style', 'gya-cta-banner-style'),
            file_exists($insights_archive_css_path) ? filemtime($insights_archive_css_path) : $theme_version
        );
    }

    if (is_singular('insights')) {
        wp_enqueue_style(
            'gya-insight-detail-style',
            get_template_directory_uri() . '/assets/css/insight-detail.css',
            array('gya-main-style'),
            file_exists($insight_detail_css_path) ? filemtime($insight_detail_css_path) : $theme_version
        );
    }

    if (is_singular('como_ayudamos')) {
        wp_enqueue_style(
            'gya-service-detail-style',
            get_template_directory_uri() . '/assets/css/service-detail.css',
            array('gya-main-style', 'gya-services-style'),
            file_exists($service_detail_css_path) ? filemtime($service_detail_css_path) : $theme_version
        );
    }

    if (is_singular('gya_category')) {
        wp_enqueue_style(
            'gya-category-detail-style',
            get_template_directory_uri() . '/assets/css/category-detail.css',
            array('gya-main-style', 'gya-insights-style', 'gya-cta-banner-style'),
            file_exists($category_detail_css_path) ? filemtime($category_detail_css_path) : $theme_version
        );
    }

    wp_enqueue_style(
        'gya-cta-banner-style',
        get_template_directory_uri() . '/assets/css/cta-banner.css',
        array('gya-main-style'),
        file_exists($cta_css_path) ? filemtime($cta_css_path) : $theme_version
    );

    wp_enqueue_style(
        'gya-iso-banner-style',
        get_template_directory_uri() . '/assets/css/iso-banner.css',
        array('gya-main-style'),
        file_exists($iso_banner_css_path) ? filemtime($iso_banner_css_path) : $theme_version
    );

    wp_enqueue_style(
        'gya-services-style',
        get_template_directory_uri() . '/assets/css/services.css',
        array('gya-main-style'),
        file_exists($services_css_path) ? filemtime($services_css_path) : $theme_version
    );

    wp_enqueue_style(
        'gya-team-style',
        get_template_directory_uri() . '/assets/css/team.css',
        array('gya-main-style'),
        file_exists($team_css_path) ? filemtime($team_css_path) : $theme_version
    );

    if (gya_is_team_page_request()) {
        wp_enqueue_style(
            'gya-team-page-style',
            get_template_directory_uri() . '/assets/css/team-page.css',
            array('gya-main-style', 'gya-team-style'),
            file_exists($team_page_css_path) ? filemtime($team_page_css_path) : $theme_version
        );
    }

    if (is_singular('team_member')) {
        wp_enqueue_style(
            'gya-team-detail-style',
            get_template_directory_uri() . '/assets/css/team-detail.css',
            array('gya-main-style', 'gya-home-redesign-style', 'gya-areas-page-style'),
            file_exists($team_detail_css_path) ? filemtime($team_detail_css_path) : $theme_version
        );
    }

    if (gya_is_weare_page_request()) {
        wp_enqueue_style(
            'gya-weare-page-style',
            get_template_directory_uri() . '/assets/css/weare-page.css',
            array('gya-main-style', 'gya-team-style'),
            file_exists($weare_page_css_path) ? filemtime($weare_page_css_path) : $theme_version
        );
    }

    if (gya_is_contact_page_request()) {
        wp_enqueue_style(
            'gya-contact-page-style',
            get_template_directory_uri() . '/assets/css/contact-page.css',
            array('gya-main-style'),
            file_exists($contact_page_css_path) ? filemtime($contact_page_css_path) : $theme_version
        );
    }

    if (gya_is_privacy_page_request() || gya_is_cookies_page_request()) {
        wp_enqueue_style(
            'gya-privacy-page-style',
            get_template_directory_uri() . '/assets/css/privacy-page.css',
            array('gya-main-style'),
            file_exists($privacy_page_css_path) ? filemtime($privacy_page_css_path) : $theme_version
        );
    }

    if ((is_front_page() || is_home()) && file_exists($intro_lottie_path)) {
        wp_enqueue_style(
            'gya-intro-loader-style',
            get_template_directory_uri() . '/assets/css/intro-loader.css',
            array('gya-main-style'),
            file_exists($intro_loader_css_path) ? filemtime($intro_loader_css_path) : $theme_version
        );

        wp_enqueue_script(
            'lottie-web',
            'https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js',
            array(),
            '5.12.2',
            true
        );

        wp_enqueue_script(
            'gya-intro-loader',
            get_template_directory_uri() . '/assets/js/intro-loader.js',
            array('lottie-web'),
            file_exists($intro_loader_js_path) ? filemtime($intro_loader_js_path) : $theme_version,
            true
        );

        wp_localize_script(
            'gya-intro-loader',
            'gyaIntroLoader',
            array(
                'animationPath' => get_template_directory_uri() . '/assets/lottie/intro_white.json',
                'storageKey' => 'gyaIntroLoaderPlayed',
            )
        );
    }

    wp_enqueue_script(
        'gya-main-script',
        get_template_directory_uri() . '/assets/js/main.js',
        array(),
        file_exists($js_path) ? filemtime($js_path) : $theme_version,
        true
    );

    wp_enqueue_style(
        'gya-home-redesign-style',
        get_template_directory_uri() . '/assets/css/home-redesign.css',
        array('gya-main-style'),
        file_exists($home_redesign_css_path) ? filemtime($home_redesign_css_path) : $theme_version
    );

    wp_enqueue_style(
        'gya-areas-page-style',
        get_template_directory_uri() . '/assets/css/areas-page.css',
        array('gya-main-style', 'gya-home-redesign-style'),
        file_exists($areas_page_css_path) ? filemtime($areas_page_css_path) : $theme_version
    );

    wp_localize_script(
        'gya-main-script',
        'gyaTiming',
        array(
            'heroAutoplayMs' => function_exists('gya_get_duration_ms') ? gya_get_duration_ms('gya_hero_duration_seconds', 10) : 10000,
            'carouselAutoplayMs' => function_exists('gya_get_duration_ms') ? gya_get_duration_ms('gya_carousel_duration_seconds', 10) : 10000,
        )
    );

    $language_navigation = gya_language_navigation_data();
    if ($language_navigation) {
        wp_add_inline_script('gya-main-script', 'window.gyaLanguageNavigation = ' . wp_json_encode(
            $language_navigation,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ) . ';', 'before');
    }

    if (gya_is_contact_page_request()) {
        wp_enqueue_script(
            'gya-contact-form',
            get_template_directory_uri() . '/assets/js/contact-form.js',
            array(),
            file_exists($contact_form_js_path) ? filemtime($contact_form_js_path) : $theme_version,
            true
        );

        wp_localize_script(
            'gya-contact-form',
            'gyaContactForm',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'sending' => __('Enviando...', 'gya'),
                'failure' => __('No se pudo enviar el formulario.', 'gya'),
                'success' => __('Tu solicitud fue enviada correctamente.', 'gya'),
                'networkError' => __('Ocurrió un error. Intenta nuevamente.', 'gya'),
            )
        );
    }
}
add_action('wp_enqueue_scripts', 'gya_enqueue_assets');

function gya_team_page_template($template)
{
    if (!gya_is_team_page_request()) {
        return $template;
    }

    $team_template = get_template_directory() . '/page-team.php';

    if (file_exists($team_template)) {
        global $wp_query;

        if ($wp_query) {
            $wp_query->is_404 = false;
        }

        status_header(200);
    }

    return file_exists($team_template) ? $team_template : $template;
}
add_filter('template_include', 'gya_team_page_template');

function gya_areas_page_template($template)
{
    if (!gya_is_areas_page_request()) {
        return $template;
    }

    $areas_template = get_template_directory() . '/page-areas.php';

    if (file_exists($areas_template)) {
        global $wp_query;

        if ($wp_query) {
            $wp_query->is_404 = false;
        }

        status_header(200);
    }

    return file_exists($areas_template) ? $areas_template : $template;
}
add_filter('template_include', 'gya_areas_page_template');

function gya_areas_body_class($classes)
{
    $classes[] = 'gya-redesign-page';

    if (gya_is_areas_page_request()) {
        $classes[] = 'gya-areas-page';
    }

    return $classes;
}
add_filter('body_class', 'gya_areas_body_class');

function gya_weare_page_template($template)
{
    if (!gya_is_weare_page_request()) {
        return $template;
    }

    $weare_template = get_template_directory() . '/page-weare.php';

    if (file_exists($weare_template)) {
        global $wp_query;

        if ($wp_query) {
            $wp_query->is_404 = false;
        }

        status_header(200);
    }

    return file_exists($weare_template) ? $weare_template : $template;
}
add_filter('template_include', 'gya_weare_page_template');

function gya_contact_page_template($template)
{
    if (!gya_is_contact_page_request()) {
        return $template;
    }

    $contact_template = get_template_directory() . '/page-contact.php';

    if (file_exists($contact_template)) {
        global $wp_query;

        if ($wp_query) {
            $wp_query->is_404 = false;
        }

        status_header(200);
    }

    return file_exists($contact_template) ? $contact_template : $template;
}
add_filter('template_include', 'gya_contact_page_template');

function gya_privacy_page_template($template)
{
    if (!gya_is_privacy_page_request()) {
        return $template;
    }

    $privacy_template = get_template_directory() . '/page-privacy.php';

    if (file_exists($privacy_template)) {
        global $wp_query;

        if ($wp_query) {
            $wp_query->is_404 = false;
        }

        status_header(200);
    }

    return file_exists($privacy_template) ? $privacy_template : $template;
}
add_filter('template_include', 'gya_privacy_page_template');

function gya_cookies_page_template($template)
{
    if (!gya_is_cookies_page_request()) {
        return $template;
    }

    $cookies_template = get_template_directory() . '/page-cookies.php';

    if (file_exists($cookies_template)) {
        global $wp_query;

        if ($wp_query) {
            $wp_query->is_404 = false;
        }

        status_header(200);
    }

    return file_exists($cookies_template) ? $cookies_template : $template;
}
add_filter('template_include', 'gya_cookies_page_template');

function gya_add_favicon()
{
    $favicon_path = get_template_directory() . '/assets/images/icons/favicon.ico';

    if (!file_exists($favicon_path)) {
        return;
    }

    echo '<link rel="icon" href="' . esc_url(get_template_directory_uri() . '/assets/images/icons/favicon.ico') . '" sizes="any">' . "\n";
}
add_action('wp_head', 'gya_add_favicon');
add_action('admin_head', 'gya_add_favicon');
add_action('login_head', 'gya_add_favicon');

function gya_media_upload_size_limit($size)
{
    return 100 * MB_IN_BYTES;
}
add_filter('upload_size_limit', 'gya_media_upload_size_limit', 999);

function gya_intro_loader_head_state()
{
    if (!(is_front_page() || is_home())) {
        return;
    }

    if (!file_exists(get_template_directory() . '/assets/lottie/intro_white.json')) {
        return;
    }

    ?>
    <script>
    (function () {
      try {
        if (window.sessionStorage && window.sessionStorage.getItem('gyaIntroLoaderPlayed') === 'true') {
          document.documentElement.classList.add('gya-intro-loader-played');
        }
      } catch (error) {}
    })();
    </script>
    <?php
}
add_action('wp_head', 'gya_intro_loader_head_state', 1);

function gya_intro_loader_markup()
{
    if (!(is_front_page() || is_home())) {
        return;
    }

    if (!file_exists(get_template_directory() . '/assets/lottie/intro_white.json')) {
        return;
    }

    ?>
    <div class="page-loader" id="page-loader" aria-hidden="true">
        <div class="page-loader__animation" id="page-loader-lottie"></div>
    </div>
    <?php
}
add_action('wp_body_open', 'gya_intro_loader_markup');


function gya_primary_menu_fallback()
{
    echo '<ul class="menu">';
    echo '<li><a href="#soluciones">Soluciones</a></li>';
    echo '<li><a href="#insights">Insights</a></li>';
    echo '<li><a href="#servicios">Lo que nos distingue</a></li>';
    echo '<li><a href="#nosotros">Nosotros</a></li>';
    echo '</ul>';
}

function gya_footer_menu_fallback()
{
    echo '<ul class="menu">';
    echo '<li><a href="#top">Inicio</a></li>';
    echo '<li><a href="#blog">Blog</a></li>';
    echo '<li><a href="#contacto">Contacto</a></li>';
    echo '</ul>';
}
