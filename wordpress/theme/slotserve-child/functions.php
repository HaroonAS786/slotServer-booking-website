<?php
/**
 * SlotServe child theme bootstrap.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function (): void {
    wp_enqueue_style(
        'slotserve-child',
        get_stylesheet_directory_uri() . '/assets/css/slotserve.css',
        [],
        '1.0.0'
    );
});

