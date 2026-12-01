<?php
/**
 * Template Name: GYA Our Team
 * Template Post Type: page
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>
<main class="team-directory-page">
    <section class="team-directory-page__content" aria-label="<?php esc_attr_e('Nuestro equipo', 'gya'); ?>">
        <div class="shell">
            <?php get_template_part('template-parts/team'); ?>
        </div>
    </section>
</main>
<?php
get_footer();
