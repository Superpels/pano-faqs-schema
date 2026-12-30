<?php
/**
 * Automatic FAQ injection on classic-theme category archives.
 *
 * When the "Show automatically after the category description" checkbox is
 * enabled for a term, this class appends Core::output() to the archive
 * description and enqueues assets early (in <head>) to prevent FOUC.
 *
 * NO render logic lives here — everything is delegated to Core::output().
 *
 * WARNING — double-output risk:
 * If the active theme (or a template) also calls pano_faq(), uses the
 * [pano_faq] shortcode, or directly calls Core::output() for the same
 * category, the FAQ accordion will appear twice. To avoid this, either
 * uncheck the "Show automatically" option for that term or remove the
 * manual call from the template.
 *
 * @package Panoramicas\FAQ
 */

namespace Panoramicas\FAQ;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Appends the stored FAQs to the category description when the term opts in.
 */
class Category_Auto_Display {

	/**
	 * Register all hooks. Called once from the plugin bootstrap.
	 */
	public static function register(): void {
		// Register the injection filter after init so themes can override
		// pano_faq_auto_display_hook from functions.php before it is applied.
		add_action( 'init', array( __CLASS__, 'register_injection_hook' ) );

		// Enqueue at priority 11 — after pano_faq_register_assets() (priority 10)
		// has registered the handles, so wp_enqueue_style/script can find them.
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ), 11 );
	}

	/**
	 * Add the description injection filter on the hook chosen by the site owner.
	 *
	 * Runs on 'init' so functions.php can use add_filter( 'pano_faq_auto_display_hook' )
	 * before this method reads the filter value.
	 */
	public static function register_injection_hook(): void {
		/**
		 * Filter the WordPress filter hook used to append FAQs after the archive description.
		 *
		 * The default hook, get_the_archive_description, is used by most classic
		 * themes. Some themes display the category description via term_description
		 * instead — switch to that hook with:
		 *
		 *   add_filter( 'pano_faq_auto_display_hook', fn() => 'term_description' );
		 *
		 * Add this filter in functions.php before the plugin's init callback runs.
		 *
		 * @param string $hook WordPress filter hook name. Default 'get_the_archive_description'.
		 */
		$hook = (string) apply_filters( 'pano_faq_auto_display_hook', 'get_the_archive_description' );
		add_filter( $hook, array( __CLASS__, 'maybe_append' ) );
	}

	/**
	 * Append the FAQ accordion after the archive description when conditions are met.
	 *
	 * Hooked to get_the_archive_description (or the override) by register_injection_hook().
	 * Works even when $description is empty (no category description set).
	 *
	 * @param string $description Current archive description HTML.
	 * @return string Original description, with FAQ HTML appended when applicable.
	 */
	public static function maybe_append( string $description ): string {
		$data = self::get_auto_display_data();

		if ( empty( $data ) ) {
			return $description;
		}

		return $description . Core::output( $data['items'] );
	}

	/**
	 * Enqueue frontend assets early (in <head>) to prevent flash of unstyled content.
	 *
	 * Hooked to wp_enqueue_scripts at priority 11.
	 */
	public static function maybe_enqueue(): void {
		if ( empty( self::get_auto_display_data() ) ) {
			return;
		}

		pano_faq_enqueue();
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Resolve the data needed for auto-display, or return an empty array.
	 *
	 * Returns a non-empty array only when all three conditions hold:
	 *   1. The current page is a category archive (is_category()).
	 *   2. The queried term has the auto-display meta enabled.
	 *   3. The term has at least one FAQ item stored.
	 *
	 * @return array{ items: array[] }|array{}
	 */
	private static function get_auto_display_data(): array {
		if ( ! is_category() ) {
			return array();
		}

		$term = get_queried_object();

		if ( ! $term instanceof \WP_Term ) {
			return array();
		}

		if ( ! get_term_meta( $term->term_id, Term_Meta_Box::AUTO_DISPLAY_KEY, true ) ) {
			return array();
		}

		$items = pano_faq_get_term_items( $term->term_id );

		if ( empty( $items ) ) {
			return array();
		}

		return array( 'items' => $items );
	}
}
