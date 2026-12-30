<?php
/**
 * Plugin Name:       Pano FAQ Schema
 * Plugin URI:        https://github.com/Superpels/pano-faqs-schema
 * Description:       Accessible FAQ accordion with FAQPage JSON-LD schema for AEO.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            Antxon Saúco
 * Author URI:        https://sauco-web.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pano-faqs-schema
 *
 * @package Panoramicas\FAQ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PANO_FAQ_FILE', __FILE__ );
define( 'PANO_FAQ_VERSION', '0.1.0' );

require_once __DIR__ . '/includes/class-core.php';
require_once __DIR__ . '/includes/template-tags.php';
require_once __DIR__ . '/includes/class-term-meta-box.php';
require_once __DIR__ . '/includes/class-category-auto-display.php';

Panoramicas\FAQ\Term_Meta_Box::register();
Panoramicas\FAQ\Category_Auto_Display::register();

// Emit the FAQPage JSON-LD once all FAQ output on the page has been collected.
add_action( 'wp_footer', array( Panoramicas\FAQ\Core::class, 'schema_render_footer' ), 20 );

/**
 * Registers the Gutenberg block and the [pano_faq] shortcode.
 * Frontend assets are enqueued on demand by whichever door is used.
 */
function pano_faq_init(): void {
	register_block_type( __DIR__ . '/build' );
	add_shortcode( 'pano_faq', 'pano_faq_shortcode' );
}
add_action( 'init', 'pano_faq_init' );

/**
 * Registers shared frontend handles. Actual enqueuing is done by each "door"
 * (block render callback, template tag, shortcode) so assets only load on
 * pages that actually contain a FAQ.
 */
function pano_faq_register_assets(): void {
	$index_asset = require __DIR__ . '/build/index.asset.php';
	$view_asset  = require __DIR__ . '/build/view.asset.php';

	wp_register_style(
		'pano-faqs-schema-style',
		plugins_url( 'build/style-index.css', __FILE__ ),
		array(),
		$index_asset['version']
	);

	wp_register_script(
		'pano-faqs-schema-view',
		plugins_url( 'build/view.js', __FILE__ ),
		$view_asset['dependencies'],
		$view_asset['version'],
		array( 'in_footer' => true )
	);
}
add_action( 'wp_enqueue_scripts', 'pano_faq_register_assets' );
