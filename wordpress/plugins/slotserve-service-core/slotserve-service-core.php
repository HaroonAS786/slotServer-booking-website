<?php
/**
 * Plugin Name: SlotServe Service Core
 * Description: Service CPTs, service cards, quote lead capture, and booking CTA helpers for SlotServe Booking demo websites.
 * Version: 1.0.0
 * Author: SlotServe Booking
 * License: GPL-2.0-or-later
 * Text Domain: slotserve-service-core
 */

if (!defined('ABSPATH')) {
    exit;
}

const SLOTSERVE_SERVICE_META = [
    '_slotserve_starting_price' => 'Starting Price',
    '_slotserve_currency' => 'Currency',
    '_slotserve_duration' => 'Duration',
    '_slotserve_booking_url' => 'Booking URL',
    '_slotserve_quote_url' => 'Quote URL',
    '_slotserve_featured' => 'Featured Service',
    '_slotserve_whatsapp' => 'WhatsApp Number',
];

add_action('init', 'slotserve_register_content_types');
add_action('add_meta_boxes', 'slotserve_add_service_meta_boxes');
add_action('save_post_slotserve_service', 'slotserve_save_service_meta');
add_action('wp_enqueue_scripts', 'slotserve_enqueue_assets');
add_shortcode('slotserve_service_grid', 'slotserve_service_grid_shortcode');
add_shortcode('slotserve_quote_form', 'slotserve_quote_form_shortcode');
add_shortcode('slotserve_booking_cta', 'slotserve_booking_cta_shortcode');
add_action('admin_post_slotserve_quote_request', 'slotserve_handle_quote_request');
add_action('admin_post_nopriv_slotserve_quote_request', 'slotserve_handle_quote_request');

register_activation_hook(__FILE__, function (): void {
    slotserve_register_content_types();
    slotserve_seed_default_terms();
    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function (): void {
    flush_rewrite_rules();
});

function slotserve_register_content_types(): void
{
    register_post_type('slotserve_service', [
        'labels' => [
            'name' => __('Services', 'slotserve-service-core'),
            'singular_name' => __('Service', 'slotserve-service-core'),
            'add_new_item' => __('Add New Service', 'slotserve-service-core'),
            'edit_item' => __('Edit Service', 'slotserve-service-core'),
        ],
        'public' => true,
        'has_archive' => 'services',
        'menu_icon' => 'dashicons-calendar-alt',
        'rewrite' => ['slug' => 'services'],
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions'],
        'show_in_rest' => true,
    ]);

    register_post_type('slotserve_lead', [
        'labels' => [
            'name' => __('Quote Leads', 'slotserve-service-core'),
            'singular_name' => __('Quote Lead', 'slotserve-service-core'),
        ],
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-email-alt2',
        'supports' => ['title', 'editor', 'custom-fields'],
        'capability_type' => 'post',
    ]);

    register_post_type('slotserve_testimonial', [
        'labels' => [
            'name' => __('Testimonials', 'slotserve-service-core'),
            'singular_name' => __('Testimonial', 'slotserve-service-core'),
        ],
        'public' => true,
        'has_archive' => 'testimonials',
        'menu_icon' => 'dashicons-format-quote',
        'supports' => ['title', 'editor', 'thumbnail', 'revisions'],
        'show_in_rest' => true,
    ]);

    register_taxonomy('slotserve_service_category', ['slotserve_service'], [
        'labels' => [
            'name' => __('Service Categories', 'slotserve-service-core'),
            'singular_name' => __('Service Category', 'slotserve-service-core'),
        ],
        'public' => true,
        'hierarchical' => true,
        'rewrite' => ['slug' => 'service-category'],
        'show_admin_column' => true,
        'show_in_rest' => true,
    ]);

    register_taxonomy('slotserve_service_area', ['slotserve_service'], [
        'labels' => [
            'name' => __('Service Areas', 'slotserve-service-core'),
            'singular_name' => __('Service Area', 'slotserve-service-core'),
        ],
        'public' => true,
        'hierarchical' => true,
        'rewrite' => ['slug' => 'service-area'],
        'show_admin_column' => true,
        'show_in_rest' => true,
    ]);
}

function slotserve_seed_default_terms(): void
{
    $terms = [
        'slotserve_service_category' => [
            'Cleaning',
            'Salon and Beauty',
            'Clinics and Wellness',
            'HVAC',
            'Plumbing',
            'Repairs',
            'Consulting',
            'Pest Control',
            'Lawn Care',
            'Home Services',
        ],
        'slotserve_service_area' => [
            'New York',
            'London',
            'Kuala Lumpur',
            'Amsterdam',
            'Jakarta',
            'Dubai',
        ],
    ];

    foreach ($terms as $taxonomy => $names) {
        foreach ($names as $name) {
            if (!term_exists($name, $taxonomy)) {
                wp_insert_term($name, $taxonomy);
            }
        }
    }
}

function slotserve_add_service_meta_boxes(): void
{
    add_meta_box(
        'slotserve_service_details',
        __('Service Details', 'slotserve-service-core'),
        'slotserve_render_service_meta_box',
        'slotserve_service',
        'normal',
        'high'
    );
}

function slotserve_render_service_meta_box(WP_Post $post): void
{
    wp_nonce_field('slotserve_save_service_meta', 'slotserve_service_meta_nonce');

    echo '<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;">';
    foreach (SLOTSERVE_SERVICE_META as $key => $label) {
        $value = get_post_meta($post->ID, $key, true);
        $type = strpos($key, '_url') !== false ? 'url' : 'text';
        $type = $key === '_slotserve_starting_price' ? 'number' : $type;

        echo '<label style="display:grid;gap:6px;font-weight:600;">';
        echo esc_html($label);

        if ($key === '_slotserve_featured') {
            printf(
                '<select name="%1$s"><option value="">No</option><option value="1" %2$s>Yes</option></select>',
                esc_attr($key),
                selected($value, '1', false)
            );
        } else {
            printf(
                '<input type="%1$s" name="%2$s" value="%3$s" style="width:100%%;" />',
                esc_attr($type),
                esc_attr($key),
                esc_attr($value)
            );
        }

        echo '</label>';
    }
    echo '</div>';
}

function slotserve_save_service_meta(int $post_id): void
{
    if (!isset($_POST['slotserve_service_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['slotserve_service_meta_nonce'])), 'slotserve_save_service_meta')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    foreach (array_keys(SLOTSERVE_SERVICE_META) as $key) {
        $raw = isset($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
        $value = strpos($key, '_url') !== false ? esc_url_raw($raw) : sanitize_text_field($raw);
        update_post_meta($post_id, $key, $value);
    }
}

function slotserve_enqueue_assets(): void
{
    wp_enqueue_style(
        'slotserve-service-core',
        plugin_dir_url(__FILE__) . 'assets/css/slotserve-service-core.css',
        [],
        '1.0.0'
    );
}

function slotserve_service_grid_shortcode(array $atts): string
{
    $atts = shortcode_atts([
        'limit' => 6,
        'featured' => '',
        'category' => '',
    ], $atts, 'slotserve_service_grid');

    $args = [
        'post_type' => 'slotserve_service',
        'post_status' => 'publish',
        'posts_per_page' => absint($atts['limit']),
    ];

    if ($atts['featured'] === 'true') {
        $args['meta_key'] = '_slotserve_featured';
        $args['meta_value'] = '1';
    }

    if ($atts['category'] !== '') {
        $args['tax_query'] = [[
            'taxonomy' => 'slotserve_service_category',
            'field' => 'slug',
            'terms' => sanitize_title($atts['category']),
        ]];
    }

    $query = new WP_Query($args);

    if (!$query->have_posts()) {
        return '<p>' . esc_html__('No services found.', 'slotserve-service-core') . '</p>';
    }

    ob_start();
    echo '<div class="slotserve-service-grid">';
    while ($query->have_posts()) {
        $query->the_post();
        slotserve_render_service_card(get_the_ID());
    }
    echo '</div>';
    wp_reset_postdata();

    return (string) ob_get_clean();
}

function slotserve_render_service_card(int $post_id): void
{
    $price = get_post_meta($post_id, '_slotserve_starting_price', true);
    $currency = get_post_meta($post_id, '_slotserve_currency', true) ?: 'USD';
    $duration = get_post_meta($post_id, '_slotserve_duration', true);
    $booking_url = get_post_meta($post_id, '_slotserve_booking_url', true) ?: home_url('/booking/');
    $quote_url = get_post_meta($post_id, '_slotserve_quote_url', true) ?: home_url('/request-a-quote/');
    $categories = get_the_terms($post_id, 'slotserve_service_category');
    $category = (!is_wp_error($categories) && $categories) ? $categories[0]->name : __('Service', 'slotserve-service-core');
    ?>
    <article class="slotserve-service-card">
        <a href="<?php echo esc_url(get_permalink($post_id)); ?>" class="slotserve-service-card__media">
            <?php if (has_post_thumbnail($post_id)) : ?>
                <?php echo get_the_post_thumbnail($post_id, 'large', ['class' => 'slotserve-service-card__image']); ?>
            <?php else : ?>
                <span class="slotserve-service-card__placeholder"><?php esc_html_e('Service Image', 'slotserve-service-core'); ?></span>
            <?php endif; ?>
        </a>
        <div class="slotserve-service-card__body">
            <div class="slotserve-service-card__category"><?php echo esc_html($category); ?></div>
            <h3><a href="<?php echo esc_url(get_permalink($post_id)); ?>"><?php echo esc_html(get_the_title($post_id)); ?></a></h3>
            <p><?php echo esc_html(get_the_excerpt($post_id)); ?></p>
            <div class="slotserve-service-card__meta">
                <?php if ($price !== '') : ?><span><?php echo esc_html(sprintf('%s %s+', $currency, number_format((float) $price))); ?></span><?php endif; ?>
                <?php if ($duration !== '') : ?><span><?php echo esc_html($duration); ?></span><?php endif; ?>
            </div>
            <div class="slotserve-service-card__actions">
                <a class="slotserve-button" href="<?php echo esc_url($booking_url); ?>"><?php esc_html_e('Book Now', 'slotserve-service-core'); ?></a>
                <a class="slotserve-link" href="<?php echo esc_url($quote_url); ?>"><?php esc_html_e('Request Quote', 'slotserve-service-core'); ?></a>
            </div>
        </div>
    </article>
    <?php
}

function slotserve_quote_form_shortcode(array $atts): string
{
    $atts = shortcode_atts([
        'title' => __('Request a Service Quote', 'slotserve-service-core'),
    ], $atts, 'slotserve_quote_form');

    $success = isset($_GET['slotserve_quote']) && $_GET['slotserve_quote'] === 'success';

    ob_start();
    if ($success) {
        echo '<div class="slotserve-form-success">' . esc_html__('Thanks. Your quote request has been received.', 'slotserve-service-core') . '</div>';
    }
    ?>
    <form class="slotserve-quote-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
        <input type="hidden" name="action" value="slotserve_quote_request" />
        <input type="hidden" name="source_url" value="<?php echo esc_url(get_permalink()); ?>" />
        <?php wp_nonce_field('slotserve_quote_request', 'slotserve_quote_nonce'); ?>

        <h3><?php echo esc_html($atts['title']); ?></h3>

        <div class="slotserve-form-grid">
            <label><?php esc_html_e('Full Name', 'slotserve-service-core'); ?><input type="text" name="full_name" required /></label>
            <label><?php esc_html_e('Email', 'slotserve-service-core'); ?><input type="email" name="email" required /></label>
            <label><?php esc_html_e('Phone', 'slotserve-service-core'); ?><input type="tel" name="phone" required /></label>
            <label><?php esc_html_e('Preferred Contact', 'slotserve-service-core'); ?>
                <select name="contact_method" required>
                    <option value="Phone"><?php esc_html_e('Phone', 'slotserve-service-core'); ?></option>
                    <option value="Email"><?php esc_html_e('Email', 'slotserve-service-core'); ?></option>
                    <option value="WhatsApp"><?php esc_html_e('WhatsApp', 'slotserve-service-core'); ?></option>
                </select>
            </label>
            <label><?php esc_html_e('Service Category', 'slotserve-service-core'); ?><input type="text" name="service_category" required /></label>
            <label><?php esc_html_e('Address or Area', 'slotserve-service-core'); ?><input type="text" name="service_area" required /></label>
            <label><?php esc_html_e('Preferred Date', 'slotserve-service-core'); ?><input type="date" name="preferred_date" /></label>
            <label><?php esc_html_e('Urgency', 'slotserve-service-core'); ?>
                <select name="urgency" required>
                    <option value="Standard"><?php esc_html_e('Standard', 'slotserve-service-core'); ?></option>
                    <option value="Same Week"><?php esc_html_e('Same Week', 'slotserve-service-core'); ?></option>
                    <option value="Urgent"><?php esc_html_e('Urgent', 'slotserve-service-core'); ?></option>
                </select>
            </label>
        </div>

        <label><?php esc_html_e('Job Details', 'slotserve-service-core'); ?><textarea name="job_details" rows="5" required></textarea></label>
        <label class="slotserve-consent"><input type="checkbox" name="consent" value="1" required /> <?php esc_html_e('I agree to be contacted about this quote request.', 'slotserve-service-core'); ?></label>
        <button type="submit"><?php esc_html_e('Send Quote Request', 'slotserve-service-core'); ?></button>
    </form>
    <?php
    return (string) ob_get_clean();
}

function slotserve_handle_quote_request(): void
{
    if (!isset($_POST['slotserve_quote_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['slotserve_quote_nonce'])), 'slotserve_quote_request')) {
        wp_die(esc_html__('Security check failed.', 'slotserve-service-core'), '', ['response' => 403]);
    }

    $fields = [
        'full_name',
        'email',
        'phone',
        'contact_method',
        'service_category',
        'service_area',
        'preferred_date',
        'urgency',
        'job_details',
        'source_url',
    ];

    $data = [];
    foreach ($fields as $field) {
        $raw = isset($_POST[$field]) ? wp_unslash($_POST[$field]) : '';
        if ($field === 'email') {
            $data[$field] = sanitize_email($raw);
        } elseif ($field === 'job_details') {
            $data[$field] = sanitize_textarea_field($raw);
        } elseif ($field === 'source_url') {
            $data[$field] = esc_url_raw($raw);
        } else {
            $data[$field] = sanitize_text_field($raw);
        }
    }

    if (!$data['full_name'] || !$data['email'] || !$data['phone'] || !$data['job_details']) {
        wp_die(esc_html__('Please complete all required fields.', 'slotserve-service-core'), '', ['response' => 400]);
    }

    $lead_id = wp_insert_post([
        'post_type' => 'slotserve_lead',
        'post_status' => 'private',
        'post_title' => sprintf('%s - %s', $data['full_name'], $data['service_category']),
        'post_content' => $data['job_details'],
    ]);

    if ($lead_id && !is_wp_error($lead_id)) {
        foreach ($data as $key => $value) {
            update_post_meta($lead_id, '_' . $key, $value);
        }
    }

    $admin_email = get_option('admin_email');
    $subject = sprintf(__('New quote request from %s', 'slotserve-service-core'), $data['full_name']);
    $message = slotserve_format_quote_email($data);

    wp_mail($admin_email, $subject, $message);
    wp_mail($data['email'], __('We received your quote request', 'slotserve-service-core'), __('Thanks. We received your quote request and will respond with next steps shortly.', 'slotserve-service-core'));

    $redirect = add_query_arg('slotserve_quote', 'success', $data['source_url'] ?: home_url('/request-a-quote/'));
    wp_safe_redirect($redirect);
    exit;
}

function slotserve_format_quote_email(array $data): string
{
    $lines = [];
    foreach ($data as $key => $value) {
        $label = ucwords(str_replace('_', ' ', $key));
        $lines[] = $label . ': ' . $value;
    }

    return implode("\n", $lines);
}

function slotserve_booking_cta_shortcode(array $atts): string
{
    $atts = shortcode_atts([
        'title' => __('Ready to book?', 'slotserve-service-core'),
        'text' => __('Choose a service, pick a time, and receive confirmation by email.', 'slotserve-service-core'),
        'booking_url' => home_url('/booking/'),
        'quote_url' => home_url('/request-a-quote/'),
    ], $atts, 'slotserve_booking_cta');

    ob_start();
    ?>
    <section class="slotserve-booking-cta">
        <div>
            <h3><?php echo esc_html($atts['title']); ?></h3>
            <p><?php echo esc_html($atts['text']); ?></p>
        </div>
        <div class="slotserve-booking-cta__actions">
            <a class="slotserve-button" href="<?php echo esc_url($atts['booking_url']); ?>"><?php esc_html_e('Book Now', 'slotserve-service-core'); ?></a>
            <a class="slotserve-secondary-button" href="<?php echo esc_url($atts['quote_url']); ?>"><?php esc_html_e('Request Quote', 'slotserve-service-core'); ?></a>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}
