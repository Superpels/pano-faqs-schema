<?php
/**
 * Public template tag for the Pano FAQ plugin.
 *
 * Usage in theme templates:
 *
 *   pano_faq( $items );
 *   pano_faq( $items, [ 'heading_level' => 2, 'section_title' => 'FAQs' ] );
 *   $html = pano_faq( $items, [], false );
 *
 * @package Panoramicas\FAQ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue the plugin's shared frontend assets.
 *
 * Call this conditionally inside your theme's wp_enqueue_scripts hook so
 * assets load in <head> only on pages that actually contain a FAQ. Calling
 * it unconditionally would enqueue on every front-end page — the opposite
 * of the plugin's on-demand loading strategy:
 *
 *   add_action( 'wp_enqueue_scripts', function () {
 *       if ( is_category( 'escalada' ) ) {
 *           pano_faq_enqueue();
 *       }
 *   } );
 *
 * The plugin registers both handles on every front-end request, so they are
 * always available to enqueue. Use pano_faq_enqueue() when pano_faq() is
 * called from a template that runs after wp_head() has fired (inside the
 * loop, sidebar, etc.) and you want to avoid a flash of unstyled content.
 *
 * Handle names (for use with wp_enqueue_style/script directly if preferred):
 *   pano-faqs-schema-style  — accordion CSS.
 *   pano-faqs-schema-view   — deep-linking JS (footer, progressive enhancement).
 */
function pano_faq_enqueue(): void {
	wp_enqueue_style( 'pano-faqs-schema-style' );
	wp_enqueue_script( 'pano-faqs-schema-view' );
}

/**
 * Retrieve FAQ items stored in term meta for a category.
 *
 * Returns items in the exact shape Core::output() expects:
 *   [ [ 'question' => '…', 'answer' => '…' ], … ]
 *
 * Pass the result directly to pano_faq() or Core::output():
 *   pano_faq( pano_faq_get_term_items( get_queried_object_id() ) );
 *
 * @param int $term_id Term ID.
 * @return array[] Stored items, or an empty array if none are saved.
 */
function pano_faq_get_term_items( int $term_id ): array {
	$items = get_term_meta( $term_id, '_pano_faq_items', true );

	if ( ! is_array( $items ) ) {
		return array();
	}

	return array_values(
		array_filter(
			$items,
			static function ( $item ) {
				return is_array( $item )
					&& array_key_exists( 'question', $item )
					&& array_key_exists( 'answer', $item );
			}
		)
	);
}

/**
 * Render an FAQ accordion and collect its items for the FAQPage schema.
 *
 * @param array[] $raw  Items. Each must contain 'question' (string, plain text)
 *                      and 'answer' (string, HTML allowed). Optional 'anchor'
 *                      (string) overrides the auto-derived slug.
 * @param array   $args Options, all of them optional:
 *                      - 'heading_level' (int)    2–4. Default 3.
 *                      - 'section_title' (string) Visible heading above the list. Default none.
 *                      - 'first_open'    (bool)   Open the first item on load. Default false.
 *                      - 'single_open'   (bool)   Exclusive accordion. Default false.
 *                      - 'schema'        (bool)   Collect items for the FAQPage JSON-LD. Default true.
 * @param bool    $display Whether to print the output. Default true.
 * @return string HTML markup, or empty string when it has been printed.
 */
function pano_faq( array $raw, array $args = array(), bool $display = true ): string {
	pano_faq_enqueue();

	$html = Panoramicas\FAQ\Core::output( $raw, $args );

	if ( $display ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core::output() returns escaped HTML (esc_html, esc_attr, wp_kses_post).
		echo $html;
		return '';
	}

	return $html;
}

/**
 * Shortcode callback for [pano_faq].
 *
 * Renders the FAQ items stored for a term as an accessible accordion.
 * All rendering is delegated to Core::output() — no render logic here.
 *
 * Registered in pano_faq_init() via add_shortcode().
 * Always returns; never echoes (shortcode contract).
 *
 * Usage:
 *   [pano_faq]                                           — current term archive
 *   [pano_faq term="escalada"]                           — category slug
 *   [pano_faq term="42"]                                 — term ID
 *   [pano_faq term="escalada" taxonomy="post_tag"]       — custom taxonomy
 *   [pano_faq term="escalada" heading_level="2" section_title="FAQs" first_open="true"]
 *   [pano_faq term="escalada" schema="false"]            — skip FAQPage schema
 *
 * @param array|string $atts Shortcode attributes passed by WordPress.
 * @return string HTML output, or empty string when no items are found.
 */
function pano_faq_shortcode( $atts ): string {
	$atts = shortcode_atts(
		array(
			'term'          => '',
			'taxonomy'      => 'category',
			'heading_level' => 3,
			'section_title' => '',
			'first_open'    => false,
			'single_open'   => false,
			'schema'        => true,
		),
		$atts,
		'pano_faq'
	);

	// --- Resolve term ID -------------------------------------------

	$term_slug = trim( (string) $atts['term'] );
	$taxonomy  = sanitize_key( (string) $atts['taxonomy'] );
	$term_id   = 0;

	if ( '' !== $term_slug ) {
		if ( is_numeric( $term_slug ) ) {
			$term_id = intval( $term_slug );
		} else {
			$resolved = get_term_by( 'slug', $term_slug, $taxonomy );
			if ( $resolved instanceof WP_Term ) {
				$term_id = $resolved->term_id;
			}
		}
	} else {
		// No term specified: fall back to the currently queried term archive.
		$queried = get_queried_object();
		if ( $queried instanceof WP_Term ) {
			$term_id = (int) $queried->term_id;
		}
	}

	if ( ! $term_id ) {
		return '';
	}

	// --- Fetch items -----------------------------------------------

	$items = pano_faq_get_term_items( $term_id );

	if ( empty( $items ) ) {
		return '';
	}

	// --- Enqueue shared assets and delegate to Core ---------------

	pano_faq_enqueue();

	$args = array(
		'heading_level' => max( 2, min( 4, intval( $atts['heading_level'] ) ) ),
		'section_title' => sanitize_text_field( (string) $atts['section_title'] ),
		'first_open'    => filter_var( $atts['first_open'], FILTER_VALIDATE_BOOLEAN ),
		'single_open'   => filter_var( $atts['single_open'], FILTER_VALIDATE_BOOLEAN ),
		'schema'        => filter_var( $atts['schema'], FILTER_VALIDATE_BOOLEAN ),
	);

	return Panoramicas\FAQ\Core::output( $items, $args );
}
