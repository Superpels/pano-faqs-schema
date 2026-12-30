<?php
/**
 * Server-side render for the panoramicas/pano-faqs-schema block.
 *
 * Variables in scope: $attributes (array), $content (string), $block (WP_Block).
 *
 * @package Panoramicas\FAQ
 */

use Panoramicas\FAQ\Core;

// Enqueue shared frontend assets on demand (WP deduplicates across multiple blocks on the same page).
pano_faq_enqueue();

$raw = is_array( $attributes['items'] ?? null ) ? $attributes['items'] : array();

$args = array(
	'heading_level' => (int) ( $attributes['headingLevel'] ?? 3 ),
	'section_title' => (string) ( $attributes['sectionTitle'] ?? '' ),
	'first_open'    => (bool) ( $attributes['firstOpen'] ?? false ),
	'single_open'   => (bool) ( $attributes['singleOpen'] ?? false ),
	'schema'        => (bool) ( $attributes['emitSchema'] ?? true ),
);

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core::output() returns escaped HTML (esc_html, esc_attr, wp_kses_post).
echo Core::output( $raw, $args );
