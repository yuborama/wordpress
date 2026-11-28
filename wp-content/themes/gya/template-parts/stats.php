<?php
if (!defined('ABSPATH')) {
    exit;
}

$landing_data = gya_get_landing_data();
$stats = $landing_data['stats'];
$front_page_id = get_option('show_on_front') === 'page' ? (int) get_option('page_on_front') : 0;

if ($front_page_id > 0) {
    $stats = gya_get_fixed_items_from_acf($stats, 'gya_stat', array('value', 'label'), count($stats), $front_page_id);
}

$stats_heading = isset($args['heading']) ? $args['heading'] : '';
?>
<section class="gya-stats" aria-label="Indicadores">
    <?php if ($stats_heading !== '') : ?>
        <h2 class="gya-design-shell gya-stats__heading"><?php echo esc_html($stats_heading); ?></h2>
    <?php endif; ?>
    <div class="gya-design-shell gya-stats__grid">
        <?php foreach ($stats as $stat) : ?>
            <article>
                <strong><?php echo esc_html($stat['value']); ?></strong>
                <span><?php echo esc_html($stat['label']); ?></span>
            </article>
        <?php endforeach; ?>
    </div>
</section>
