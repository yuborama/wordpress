<?php

if (!defined('ABSPATH')) {
    exit;
}

// Make custom content available to Polylang, including the non-public hero slides.
add_filter('pll_get_post_types', function ($post_types) {
    foreach (array('gya_category', 'gya_subcategory', 'como_ayudamos', 'team_member', 'insights', 'hero_slide') as $type) {
        $post_types[$type] = $type;
    }
    return $post_types;
});

function gya_language_home_url()
{
    return function_exists('pll_home_url') && pll_current_language() ? pll_home_url() : home_url('/');
}

function gya_language_page_url($slug)
{
    $page = get_page_by_path($slug);
    if ($page && function_exists('pll_get_post')) {
        $translation = pll_get_post($page->ID);
        if ($translation && get_post_status($translation) === 'publish') {
            return get_permalink($translation);
        }
    }
    return home_url('/' . $slug . '/');
}

function gya_language_front_page_id()
{
    $page_id = (int) get_option('page_on_front');
    if ($page_id && function_exists('pll_get_post') && pll_current_language()) {
        return (int) pll_get_post($page_id);
    }
    return $page_id;
}

function gya_language_navigation_data()
{
    if (!function_exists('pll_the_languages') || !($current = pll_current_language())) {
        return array();
    }

    $languages = pll_the_languages(array('raw' => true, 'hide_if_empty' => false));
    if (count($languages) < 2) {
        return array();
    }

    $home_urls = array();
    $has_alternate = false;
    foreach ($languages as $slug => $language) {
        $home_urls[$slug] = pll_home_url($slug);
        if ($slug !== $current && !$language['no_translation']) {
            $has_alternate = true;
        }
    }

    $links = array($home_urls);
    foreach (array('weare', 'contact', 'areas', 'team', 'acceso', 'aviso-de-privacidad', 'cookies') as $path) {
        $page = get_page_by_path($path);
        if (!$page) {
            continue;
        }

        $urls = array();
        foreach (pll_get_post_translations($page->ID) as $slug => $id) {
            if (isset($languages[$slug]) && get_post_status($id) === 'publish') {
                $urls[$slug] = get_permalink($id);
            }
        }
        if (count($urls) > 1) {
            $links[] = $urls;
        }
    }

    // Polylang prefixes the archive permalink using the same directory as the homepage.
    $archive = get_post_type_archive_link('insights');
    if ($archive && isset($home_urls[$current]) && str_starts_with($archive, $home_urls[$current]) && $archive !== $home_urls[$current]) {
        $archive_path = substr($archive, strlen($home_urls[$current]));
        $links[] = array_map(function ($home) use ($archive_path) {
            return trailingslashit($home) . $archive_path;
        }, $home_urls);
    }

    return array(
        'current' => $current,
        'rememberCurrent' => $current !== pll_default_language() || $has_alternate || is_front_page(),
        'links' => $links,
    );
}

function gya_language_post_thumbnail_url($post_id, $size)
{
    $image = get_the_post_thumbnail_url($post_id, $size);
    if (!$image && function_exists('pll_get_post')) {
        $source_id = pll_get_post($post_id, pll_default_language());
        if ($source_id && $source_id !== $post_id && get_post_status($source_id) === 'publish') {
            $image = get_the_post_thumbnail_url($source_id, $size);
        }
    }
    return $image;
}

add_filter('acf/location/rule_match/page_type', function ($match, $rule, $screen) {
    if (($rule['value'] ?? '') !== 'front_page' || empty($screen['post_id']) || !function_exists('pll_get_post_translations')) {
        return $match;
    }

    $front_page_id = (int) get_option('page_on_front');
    if (!$front_page_id || !in_array((int) $screen['post_id'], pll_get_post_translations($front_page_id), true)) {
        return $match;
    }
    return $rule['operator'] === '==';
}, 10, 3);

function gya_language_switcher()
{
    if (!function_exists('pll_the_languages')) {
        return;
    }

    $languages = pll_the_languages(array('raw' => true, 'hide_if_empty' => false));
    if (count((array) $languages) < 2) {
        return;
    }
    ?>
    <nav class="gya-language-switcher" aria-label="<?php esc_attr_e('Idioma', 'gya'); ?>">
        <?php foreach ($languages as $language) : ?>
            <a href="<?php echo esc_url($language['url']); ?>"
                lang="<?php echo esc_attr($language['slug']); ?>"
                hreflang="<?php echo esc_attr($language['slug']); ?>"
                aria-label="<?php echo esc_attr($language['name']); ?>"
                <?php if ($language['current_lang']) : ?>aria-current="true"<?php endif; ?>>
                <?php echo esc_html(strtoupper($language['slug'])); ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php
}
