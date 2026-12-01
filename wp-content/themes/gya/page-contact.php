<?php
/**
 * Template Name: GYA Contact
 * Template Post Type: page
 */

if (!defined('ABSPATH')) {
    exit;
}

$areas = get_posts(array(
    'post_type' => 'gya_category',
    'post_status' => 'publish',
    'posts_per_page' => -1,
    'orderby' => 'title',
    'order' => 'ASC',
    'suppress_filters' => false,
));
$area_names = array_map('get_the_title', $areas);
if (!$area_names && function_exists('pll_current_language') && pll_current_language() === 'en') {
    $area_names = array(
        __('Fiscal y Financiero', 'gya'),
        __('Legal', 'gya'),
        __('Auditoría', 'gya'),
        __('Nóminas', 'gya'),
        __('EPT', 'gya'),
        __('T.I.', 'gya'),
    );
}

$upload_dir = wp_upload_dir();
$contact_image_id = absint(get_option('gya_contact_image_id', 0));
$contact_image = $contact_image_id ? wp_get_attachment_image_url($contact_image_id, 'full') : '';

if (!$contact_image) {
    $contact_image = trailingslashit($upload_dir['baseurl']) . '2026/07/EPT.png';
}
$building_image = get_template_directory_uri() . '/assets/images/contact-building.png';
$address = 'Anillo Perif. 3332 piso 1201, Jardines del Pedregal, Álvaro Obregón, 01900 Ciudad de México, CDMX';
$phone = '(+52) 55 57 40 38 76';
$phone_href = preg_replace('/[^0-9+]/', '', $phone);

get_header();
?>
<main class="contact-page">
    <section class="contact-section" aria-labelledby="contact-title">
        <div class="contact-layout">
            <div class="contact-copy">
                <header class="contact-heading">
                    <h1 id="contact-title"><?php esc_html_e('CONTACTO', 'gya'); ?></h1>
                    <p><?php esc_html_e('Cuéntanos brevemente qué necesitas y un especialista de G&A te contactará para orientarte.', 'gya'); ?></p>
                </header>

                <form id="gya-contact-form" class="contact-form" novalidate>
                    <?php wp_nonce_field('gya_contact_form', 'gya_contact_nonce'); ?>
                    <?php if (function_exists('pll_current_language') && pll_current_language()) : ?>
                        <input type="hidden" name="lang" value="<?php echo esc_attr(pll_current_language()); ?>">
                    <?php endif; ?>
                    <label>
                        <span><?php esc_html_e('Área de interés', 'gya'); ?></span>
                        <select name="area">
                            <option value=""><?php esc_html_e('Área de interés', 'gya'); ?></option>
                            <?php foreach ($area_names as $area_name) : ?>
                                <option value="<?php echo esc_attr($area_name); ?>"><?php echo esc_html($area_name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label><span><?php esc_html_e('Nombre completo*', 'gya'); ?></span><input type="text" name="name" placeholder="<?php esc_attr_e('Nombre completo*', 'gya'); ?>" autocomplete="name" required></label>
                    <label><span><?php esc_html_e('Puesto*', 'gya'); ?></span><input type="text" name="position" placeholder="<?php esc_attr_e('Puesto*', 'gya'); ?>" autocomplete="organization-title" required></label>
                    <label><span><?php esc_html_e('Correo electrónico*', 'gya'); ?></span><input type="email" name="email" placeholder="<?php esc_attr_e('Correo electrónico*', 'gya'); ?>" autocomplete="email" required></label>
                    <label><span><?php esc_html_e('Teléfono / WhatsApp', 'gya'); ?></span><input type="tel" name="phone" placeholder="<?php esc_attr_e('Teléfono / WhatsApp', 'gya'); ?>" autocomplete="tel"></label>
                    <label><span><?php esc_html_e('Compañía / Organización*', 'gya'); ?></span><input type="text" name="company" placeholder="<?php esc_attr_e('Compañía / Organización*', 'gya'); ?>" autocomplete="organization" required></label>

                    <label><span><?php esc_html_e('Describe tu necesidad', 'gya'); ?></span><textarea name="message" placeholder="<?php esc_attr_e('Describe tu necesidad', 'gya'); ?>" required></textarea></label>

                    <button class="contact-submit" type="submit"><span><?php esc_html_e('Enviar', 'gya'); ?></span><span class="contact-submit__arrow" aria-hidden="true">→</span></button>
                    <p class="contact-message" id="gya-contact-message" role="status" aria-live="polite"></p>
                </form>
            </div>

            <div class="contact-visual" aria-hidden="true">
                <img src="<?php echo esc_url($contact_image); ?>" alt="">
            </div>
        </div>
    </section>

    <section class="contact-facilities" aria-labelledby="facilities-title">
        <div class="shell">
            <h2 id="facilities-title"><?php esc_html_e('NUESTRAS INSTALACIONES', 'gya'); ?></h2>
            <div class="contact-facilities__grid">
                <img src="<?php echo esc_url($building_image); ?>" alt="<?php esc_attr_e('Edificio de las oficinas de G&A', 'gya'); ?>">
                <address class="contact-address">
                    <p><?php echo esc_html($address); ?></p>
                    <a href="tel:<?php echo esc_attr($phone_href); ?>"><?php echo esc_html($phone); ?></a>
                </address>
            </div>
        </div>
    </section>
</main>
<?php get_footer(); ?>
