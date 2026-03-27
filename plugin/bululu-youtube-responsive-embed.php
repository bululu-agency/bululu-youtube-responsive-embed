<?php
/**
 * Plugin Name: Bululu YouTube Responsive Embed
 * Plugin URI: https://bululu.agency
 * Description: Embed YouTube videos by URL with configurable responsive aspect ratios.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Bululu Agency
 * Author URI: https://bululu.agency
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 * Text Domain: bululu-youtube-responsive-embed
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Extract a YouTube video ID from common URL formats.
 */
function bululu_yre_extract_video_id($url)
{
    if (!is_string($url) || $url === '') {
        return '';
    }

    $url = trim($url);

    // Direct video ID fallback.
    if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $url)) {
        return $url;
    }

    $parsed = wp_parse_url($url);
    if (empty($parsed['host'])) {
        return '';
    }

    $host = strtolower($parsed['host']);
    $path = isset($parsed['path']) ? trim($parsed['path'], '/') : '';

    if (strpos($host, 'youtu.be') !== false && $path !== '') {
        $id = explode('/', $path)[0];
        return preg_match('/^[a-zA-Z0-9_-]{11}$/', $id) ? $id : '';
    }

    if (strpos($host, 'youtube.com') !== false || strpos($host, 'youtube-nocookie.com') !== false) {
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $query);
            if (!empty($query['v']) && preg_match('/^[a-zA-Z0-9_-]{11}$/', $query['v'])) {
                return $query['v'];
            }
        }

        if ($path !== '') {
            $segments = explode('/', $path);
            if (count($segments) >= 2 && in_array($segments[0], array('embed', 'shorts', 'live'), true)) {
                $id = $segments[1];
                return preg_match('/^[a-zA-Z0-9_-]{11}$/', $id) ? $id : '';
            }
        }
    }

    return '';
}

/**
 * Build ratio padding (height / width * 100).
 */
function bululu_yre_get_padding_percent($ratio)
{
    $ratio = trim((string) $ratio);
    if (!preg_match('/^(\d+)\s*:\s*(\d+)$/', $ratio, $matches)) {
        return 56.25; // Default 16:9.
    }

    $width = (float) $matches[1];
    $height = (float) $matches[2];

    if ($width <= 0 || $height <= 0) {
        return 56.25;
    }

    return ($height / $width) * 100;
}

/**
 * Parse ratio values and return [width, height].
 */
function bululu_yre_parse_ratio_parts($ratio)
{
    $ratio = trim((string) $ratio);
    if (!preg_match('/^(\d+)\s*:\s*(\d+)$/', $ratio, $matches)) {
        return array(16, 9);
    }

    $width = (int) $matches[1];
    $height = (int) $matches[2];

    if ($width <= 0 || $height <= 0) {
        return array(16, 9);
    }

    return array($width, $height);
}

/**
 * Sanitize a CSS size value for width/height constraints.
 * Supports values like: 720, 720px, 90%, 60vw, 40rem.
 */
function bululu_yre_sanitize_css_size($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }

    if (preg_match('/^\d+$/', $value)) {
        return $value . 'px';
    }

    if (preg_match('/^\d+(\.\d+)?(px|%|vw|vh|rem|em)$/', $value)) {
        return $value;
    }

    return '';
}

/**
 * Shortcode usage:
 * [bululu_youtube url="https://www.youtube.com/watch?v=VIDEO_ID" ratio="16:9" width="100%" height="480px" max_height="720px" min_width="320px" max_width="1200px"]
 */
function bululu_yre_shortcode($atts)
{
    $atts = shortcode_atts(
        array(
            'url' => '',
            'ratio' => '16:9',
            'title' => __('YouTube video', 'bululu-youtube-responsive-embed'),
            'width' => '',
            'height' => '',
            'max_height' => '',
            'min_width' => '',
            'max_width' => '',
        ),
        $atts,
        'bululu_youtube'
    );

    $video_id = bululu_yre_extract_video_id($atts['url']);
    if ($video_id === '') {
        return '<p>' . esc_html__('Invalid YouTube URL provided.', 'bululu-youtube-responsive-embed') . '</p>';
    }

    $padding = bululu_yre_get_padding_percent($atts['ratio']);
    list($ratio_width, $ratio_height) = bululu_yre_parse_ratio_parts($atts['ratio']);
    $title = sanitize_text_field($atts['title']);
    $embed_url = 'https://www.youtube-nocookie.com/embed/' . rawurlencode($video_id);
    $width = bululu_yre_sanitize_css_size($atts['width']);
    $height = bululu_yre_sanitize_css_size($atts['height']);
    $max_height = bululu_yre_sanitize_css_size($atts['max_height']);
    $min_width = bululu_yre_sanitize_css_size($atts['min_width']);
    $max_width = bululu_yre_sanitize_css_size($atts['max_width']);

    $is_fixed_height_mode = ($height !== '');
    $wrapper_styles = array('position: relative');

    if ($is_fixed_height_mode) {
        $wrapper_styles[] = 'height: ' . $height;
        $wrapper_styles[] = 'padding-top: 0';
        $wrapper_styles[] = 'width: ' . ($width !== '' ? $width : '100%');
    } else {
        $wrapper_styles[] = 'width: ' . ($width !== '' ? $width : '100%');
        $wrapper_styles[] = 'padding-top: ' . $padding . '%';
    }

    if (!$is_fixed_height_mode && $max_height !== '') {
        // With padding-top ratio wrappers, height is driven by width.
        // Cap width from max-height so the resulting height does not exceed it.
        $ratio_max_width = 'calc(' . $max_height . ' * ' . $ratio_width . ' / ' . $ratio_height . ')';
        $wrapper_styles[] = $max_width !== ''
            ? 'max-width: min(' . $max_width . ', ' . $ratio_max_width . ')'
            : 'max-width: ' . $ratio_max_width;
    } elseif ($max_width !== '') {
        $wrapper_styles[] = 'max-width: ' . $max_width;
    }

    if ($is_fixed_height_mode && $max_height !== '') {
        $wrapper_styles[] = 'max-height: ' . $max_height;
    }

    if ($min_width !== '') {
        $wrapper_styles[] = 'min-width: ' . $min_width;
    }

    // Center when horizontal constraints are applied.
    if ($max_width !== '' || $max_height !== '' || $width !== '') {
        $wrapper_styles[] = 'margin-left: auto';
        $wrapper_styles[] = 'margin-right: auto';
    }

    ob_start();
    ?>
    <div class="bululu-yre-wrapper" style="<?php echo esc_attr(implode('; ', $wrapper_styles)); ?>;">
        <iframe
            src="<?php echo esc_url($embed_url); ?>"
            title="<?php echo esc_attr($title); ?>"
            loading="lazy"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
            allowfullscreen
            referrerpolicy="strict-origin-when-cross-origin"
            style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;"
        ></iframe>
    </div>
    <?php

    return ob_get_clean();
}
add_shortcode('bululu_youtube', 'bululu_yre_shortcode');
