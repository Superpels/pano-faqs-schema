<?php
/**
 * Core render engine — the single source of truth for FAQ output.
 *
 * Five public entry points:
 *   normalize()            – validate and resolve anchors.
 *   render()               – build HTML (pure, no side-effects).
 *   schema_collect()       – push items into the page accumulator.
 *   schema_render_footer() – emit one FAQPage JSON-LD (hooked to wp_footer).
 *   output()               – orchestrator used by all three doors.
 *
 * This file has no side-effects when required; the wp_footer hook is
 * registered in the plugin bootstrap (pano-faqs-schema.php).
 *
 * @package Panoramicas\FAQ
 */

namespace Panoramicas\FAQ;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the accordion markup and the page-level FAQPage schema.
 */
class Core {

	/**
	 * Page-level schema accumulator (items collected across all output() calls).
	 *
	 * @var array[]
	 */
	private static array $schema_items = array();

	/**
	 * Page-level anchor registry.
	 * Shared across all normalize() calls so IDs are unique within the whole page.
	 *
	 * @var string[]
	 */
	private static array $anchors_used = array();

	// -------------------------------------------------------------------------
	// Public API
	// -------------------------------------------------------------------------

	/**
	 * Normalize raw input into validated, anchor-resolved items.
	 *
	 * @param array[] $raw Each element: { question: string, answer: string, anchor?: string }.
	 * @return array[] Normalized items: { question, answer, anchor }.
	 */
	public static function normalize( array $raw ): array {
		$items = array();

		foreach ( $raw as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$question = trim( (string) ( $entry['question'] ?? '' ) );
			$answer   = trim( (string) ( $entry['answer'] ?? '' ) );

			if ( '' === $question || '' === $answer ) {
				continue;
			}

			$base   = sanitize_title( ! empty( $entry['anchor'] ) ? (string) $entry['anchor'] : $question );
			$anchor = $base;
			$suffix = 2;

			while ( in_array( $anchor, self::$anchors_used, true ) ) {
				$anchor = $base . '-' . $suffix;
				++$suffix;
			}

			self::$anchors_used[] = $anchor;

			$items[] = array(
				'question' => $question,
				'answer'   => $answer,
				'anchor'   => $anchor,
			);
		}

		return $items;
	}

	/**
	 * Render normalized items as accessible HTML.
	 *
	 * Pure: does not touch the schema accumulator or any global state.
	 *
	 * @param array[] $items Normalized items from normalize().
	 * @param array   $args  Render options; see pano_faq() for the full list.
	 * @return string HTML markup (empty string when $items is empty).
	 */
	public static function render( array $items, array $args = array() ): string {
		if ( empty( $items ) ) {
			return '';
		}

		$heading_level = max( 2, min( 4, (int) ( $args['heading_level'] ?? 3 ) ) );
		$section_title = trim( (string) ( $args['section_title'] ?? '' ) );
		$first_open    = (bool) ( $args['first_open'] ?? false );
		$single_open   = (bool) ( $args['single_open'] ?? false );

		$has_title   = '' !== $section_title;
		$wrapper_tag = $has_title ? 'section' : 'div';
		$instance_id = wp_unique_id( 'pano-faq-' );

		// Build wrapper opening tag.
		$wrapper_attrs = 'class="pano-faq"';
		if ( $has_title ) {
			$wrapper_attrs .= sprintf( ' aria-labelledby="%s-title"', esc_attr( $instance_id ) );
		}

		$html = "<{$wrapper_tag} {$wrapper_attrs}>\n";

		if ( $has_title ) {
			$title_level = max( 2, $heading_level - 1 );
			$html       .= sprintf(
				"<h%1\$d id=\"%2\$s-title\" class=\"pano-faq__title\">%3\$s</h%1\$d>\n",
				$title_level,
				esc_attr( $instance_id ),
				esc_html( $section_title )
			);
		}

		// Native exclusive accordion: browsers sharing a <details name> close siblings on open.
		// Pre-2024 browsers without support silently degrade to all items being independent.
		$name_attr = $single_open ? sprintf( ' name="%s"', esc_attr( $instance_id ) ) : '';

		foreach ( $items as $index => $item ) {
			$open_attr = ( $first_open && 0 === $index ) ? ' open' : '';

			$html .= sprintf(
				"<details class=\"pano-faq__item\" id=\"%s\"%s%s>\n",
				esc_attr( $item['anchor'] ),
				$open_attr,
				$name_attr
			);
			$html .= "<summary class=\"pano-faq__question\">\n";
			$html .= sprintf(
				"<h%1\$d class=\"pano-faq__question-text\">%2\$s</h%1\$d>\n",
				$heading_level,
				esc_html( $item['question'] )
			);
			$html .= "</summary>\n";
			$html .= "<div class=\"pano-faq__answer\">\n";
			$html .= wp_kses_post( $item['answer'] ) . "\n";
			$html .= "</div>\n";
			$html .= "</details>\n";
		}

		$html .= "</{$wrapper_tag}>\n";

		return $html;
	}

	/**
	 * Push normalized items into the page-level schema accumulator.
	 *
	 * @param array[] $items Normalized items from normalize().
	 */
	public static function schema_collect( array $items ): void {
		foreach ( $items as $item ) {
			self::$schema_items[] = $item;
		}
	}

	/**
	 * Emit a single FAQPage JSON-LD <script> in the footer.
	 *
	 * Deduplicates entries by question (case-insensitive). Silently returns
	 * when the accumulator is empty or the global filter disables schema output.
	 *
	 * Hooked to wp_footer at priority 20 by the plugin bootstrap.
	 */
	public static function schema_render_footer(): void {
		/**
		 * Filter: return false to suppress the FAQPage JSON-LD entirely.
		 * Use when your SEO plugin already emits an FAQPage schema.
		 *
		 * @param bool $emit Whether to emit the schema. Default true.
		 */
		if ( ! apply_filters( 'pano_faq_emit_schema', true ) ) {
			return;
		}

		if ( empty( self::$schema_items ) ) {
			return;
		}

		// Deduplicate by lower-cased question string.
		$seen    = array();
		$deduped = array();

		foreach ( self::$schema_items as $item ) {
			$key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $item['question'] ) : strtolower( $item['question'] );
			if ( ! isset( $seen[ $key ] ) ) {
				$seen[ $key ] = true;
				$deduped[]    = $item;
			}
		}

		$entities = array();
		foreach ( $deduped as $item ) {
			$entities[] = array(
				'@type'          => 'Question',
				'name'           => self::schema_safe_text( $item['question'] ),
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => self::schema_safe_text( $item['answer'] ),
				),
			);
		}

		$schema = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $entities,
		);

		// JSON_HEX_TAG converts < and > to their \uXXXX Unicode escapes in the JSON output,
		// preventing </script> tag breakout even if schema_safe_text() (first defense) were bypassed.
		$json = wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_PRETTY_PRINT );

		if ( false === $json ) {
			return;
		}

		echo '<script type="application/ld+json">' . "\n";
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- structured JSON; angle brackets escaped by JSON_HEX_TAG.
		echo $json;
		echo "\n</script>\n";
	}

	/**
	 * Orchestrator — the single entry point for all three doors.
	 *
	 * Normalize → (if schema) collect → render.
	 *
	 * @param array[] $raw  Raw FAQ items (see normalize() for shape).
	 * @param array   $args Render + schema options (see render(); plus 'schema' bool).
	 * @return string HTML markup.
	 */
	public static function output( array $raw, array $args = array() ): string {
		$collect_schema = (bool) ( $args['schema'] ?? true );

		$items = self::normalize( $raw );

		if ( $collect_schema ) {
			self::schema_collect( $items );
		}

		return self::render( $items, $args );
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Strip HTML tags and normalize whitespace for safe use in JSON-LD text fields.
	 *
	 * @param string $text Raw text or HTML.
	 * @return string Plain text suitable for JSON output.
	 */
	private static function schema_safe_text( string $text ): string {
		$text = wp_strip_all_tags( $text );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( (string) preg_replace( '/\s+/', ' ', $text ) );
	}
}
