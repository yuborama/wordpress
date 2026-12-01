<?php

if (!defined('ABSPATH')) {
    exit;
}

get_header();

while (have_posts()) :
    the_post();

    $member_id = get_the_ID();
    $name = gya_get_post_field_value('name', $member_id, get_the_title());
    $position = gya_get_post_field_value('position', $member_id, '');
    $description = gya_get_post_field_value('description', $member_id, '');
    $image = gya_get_post_field_value('image', $member_id, '');
    $image_url = '';

    if (is_array($image) && isset($image['url'])) {
        $image_url = $image['url'];
    } elseif (is_numeric($image)) {
        $image_url = wp_get_attachment_image_url((int) $image, 'full');
    } elseif (is_string($image)) {
        $image_url = $image;
    }

    if (!$image_url) {
        $image_url = gya_language_post_thumbnail_url($member_id, 'full');
    }

    $contact_email = sanitize_email(get_option('gya_email_to', ''));
    ?>
    <main class="team-detail">
        <section class="team-detail-section" aria-labelledby="team-member-name">
            <div class="team-detail-layout">
                <?php
                get_template_part(
                    'template-parts/team-portrait',
                    null,
                    array(
                        'class' => 'team-detail-portrait',
                        'image_url' => $image_url,
                        'alt' => $name,
                        'loading' => 'eager',
                    )
                );
                ?>

                <article class="team-detail-copy">
                    <h1 id="team-member-name"><?php echo esc_html($name); ?></h1>
                    <?php if ($position) : ?>
                        <p class="team-detail-position"><?php echo esc_html($position); ?></p>
                    <?php endif; ?>

                    <div class="team-detail-actions" aria-label="<?php esc_attr_e('Datos de contacto', 'gya'); ?>">
                        <?php if ($contact_email) : ?>
                            <a class="team-detail-action" href="mailto:<?php echo esc_attr($contact_email); ?>" aria-label="<?php
                                /* translators: %s: Team member name. */
                                echo esc_attr(sprintf(__('Enviar correo a %s', 'gya'), $name));
                            ?>">
                        <?php else : ?>
                            <span class="team-detail-action" aria-hidden="true">
                        <?php endif; ?>
                            <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M3.5 5.5h17v13h-17zM4.5 6.5l7.5 6 7.5-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                        <?php echo $contact_email ? '</a>' : '</span>'; ?>
                    </div>

                    <div class="team-detail-description">
                        <?php
                        if ($description) {
                            echo wp_kses_post(wpautop($description));
                        } else {
                            the_content();
                        }
                        ?>
                    </div>
                </article>
            </div>
        </section>
    </main>
    <?php
endwhile;

get_footer();
