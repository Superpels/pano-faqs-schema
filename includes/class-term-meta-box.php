<?php
/**
 * Category term meta box — FAQ items repeater.
 *
 * Registers, renders, and saves FAQ items attached to category terms.
 * Admin assets (repeater JS + CSS) are enqueued only on the category
 * add/edit screens.
 *
 * @package Panoramicas\FAQ
 */

namespace Panoramicas\FAQ;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages the FAQ repeater field on category add/edit screens.
 */
class Term_Meta_Box {

	const META_KEY         = '_pano_faq_items';
	const AUTO_DISPLAY_KEY = '_pano_faq_auto_display';
	const NONCE_NAME       = 'pano_faq_nonce';
	const NONCE_ACTION     = 'pano_faq_save_term_meta';

	/**
	 * Register all hooks. Called once from the plugin bootstrap.
	 */
	public static function register(): void {
		add_action( 'category_add_form_fields', array( __CLASS__, 'render_add_fields' ) );
		add_action( 'category_edit_form_fields', array( __CLASS__, 'render_edit_fields' ) );
		add_action( 'created_category', array( __CLASS__, 'save' ) );
		add_action( 'edited_category', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	// -------------------------------------------------------------------------
	// Render callbacks
	// -------------------------------------------------------------------------

	/**
	 * Render FAQ fields on the "Add category" screen (div-based form).
	 */
	public static function render_add_fields(): void {
		?>
		<div class="form-field pano-faq-admin-wrap">
			<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>
			<h3><?php esc_html_e( 'FAQ Items', 'pano-faqs-schema' ); ?></h3>
			<?php self::render_repeater( array() ); ?>
			<?php self::render_auto_display_checkbox( false ); ?>
		</div>
		<?php
	}

	/**
	 * Render FAQ fields on the "Edit category" screen (table-row form).
	 *
	 * @param \WP_Term $term Current term object.
	 */
	public static function render_edit_fields( \WP_Term $term ): void {
		$items       = pano_faq_get_term_items( $term->term_id );
		$auto_active = (bool) get_term_meta( $term->term_id, self::AUTO_DISPLAY_KEY, true );
		?>
		<tr class="form-field pano-faq-admin-wrap">
			<th scope="row"><?php esc_html_e( 'FAQ Items', 'pano-faqs-schema' ); ?></th>
			<td>
				<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>
				<?php self::render_repeater( $items ); ?>
				<?php self::render_auto_display_checkbox( $auto_active ); ?>
			</td>
		</tr>
		<?php
	}

	// -------------------------------------------------------------------------
	// Save callback
	// -------------------------------------------------------------------------

	/**
	 * Save FAQ items to term meta.
	 * Hooked to both created_category and edited_category.
	 *
	 * @param int $term_id Term ID.
	 */
	public static function save( int $term_id ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- this IS the nonce lookup.
		$nonce = isset( $_POST[ self::NONCE_NAME ] )
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_categories' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		$has_items = isset( $_POST['pano_faq_items'] ) && is_array( $_POST['pano_faq_items'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash
		$raw_items = $has_items ? (array) $_POST['pano_faq_items'] : array();

		$items = array();

		foreach ( $raw_items as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}

			$question = sanitize_text_field( wp_unslash( (string) ( $raw['question'] ?? '' ) ) );
			$answer   = wp_kses_post( wp_unslash( (string) ( $raw['answer'] ?? '' ) ) );

			// Discard rows where both fields are empty.
			if ( '' === $question && '' === $answer ) {
				continue;
			}

			$items[] = array(
				'question' => $question,
				'answer'   => $answer,
			);
		}

		if ( empty( $items ) ) {
			delete_term_meta( $term_id, self::META_KEY );
		} else {
			update_term_meta( $term_id, self::META_KEY, $items );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		$auto_display = isset( $_POST['pano_faq_auto_display'] ) && '1' === $_POST['pano_faq_auto_display'];

		if ( $auto_display ) {
			update_term_meta( $term_id, self::AUTO_DISPLAY_KEY, '1' );
		} else {
			delete_term_meta( $term_id, self::AUTO_DISPLAY_KEY );
		}
	}

	// -------------------------------------------------------------------------
	// Admin asset enqueue
	// -------------------------------------------------------------------------

	/**
	 * Enqueue admin assets only on the category add/edit screens.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public static function enqueue_admin_assets( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, array( 'edit-tags.php', 'term.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'category' !== $screen->taxonomy ) {
			return;
		}

		wp_enqueue_style(
			'pano-faqs-schema-admin',
			plugins_url( 'admin/term-meta-box.css', PANO_FAQ_FILE ),
			array(),
			PANO_FAQ_VERSION
		);

		wp_enqueue_script(
			'pano-faqs-schema-admin',
			plugins_url( 'admin/term-meta-box.js', PANO_FAQ_FILE ),
			array(),
			PANO_FAQ_VERSION,
			array( 'in_footer' => true )
		);
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Render the auto-display opt-in checkbox.
	 *
	 * @param bool $checked Whether the checkbox should be pre-checked.
	 */
	private static function render_auto_display_checkbox( bool $checked ): void {
		?>
		<p class="pano-faq-admin-auto-display">
			<label>
				<input
					type="checkbox"
					name="pano_faq_auto_display"
					value="1"
					<?php checked( $checked ); ?>
				/>
				<?php esc_html_e( 'Show automatically after the category description', 'pano-faqs-schema' ); ?>
			</label>
		</p>
		<?php
	}

	/**
	 * Render the repeater UI: existing rows, add button, and row <template>.
	 *
	 * @param array[] $items Pre-populated items (empty array on the add screen).
	 */
	private static function render_repeater( array $items ): void {
		?>
		<div id="pano-faq-admin-list">
			<?php foreach ( $items as $index => $item ) : ?>
			<div class="pano-faq-admin-row">
				<input
					type="text"
					name="<?php echo esc_attr( "pano_faq_items[{$index}][question]" ); ?>"
					value="<?php echo esc_attr( $item['question'] ); ?>"
					aria-label="<?php esc_attr_e( 'Question', 'pano-faqs-schema' ); ?>"
					placeholder="<?php esc_attr_e( 'Question', 'pano-faqs-schema' ); ?>"
					class="pano-faq-admin-question widefat"
				/>
				<textarea
					name="<?php echo esc_attr( "pano_faq_items[{$index}][answer]" ); ?>"
					aria-label="<?php esc_attr_e( 'Answer', 'pano-faqs-schema' ); ?>"
					placeholder="<?php esc_attr_e( 'Answer (HTML allowed)', 'pano-faqs-schema' ); ?>"
					class="pano-faq-admin-answer widefat"
					rows="3"
				><?php echo esc_textarea( $item['answer'] ); ?></textarea>
				<button type="button" class="pano-faq-admin-remove button-link-delete">
					<?php esc_html_e( 'Remove', 'pano-faqs-schema' ); ?>
				</button>
			</div>
			<?php endforeach; ?>
		</div>

		<button type="button" id="pano-faq-admin-add-btn" class="button">
			<?php esc_html_e( '+ Add FAQ item', 'pano-faqs-schema' ); ?>
		</button>

		<template id="pano-faq-admin-row-tpl">
			<div class="pano-faq-admin-row">
				<input
					type="text"
					data-field="question"
					aria-label="<?php esc_attr_e( 'Question', 'pano-faqs-schema' ); ?>"
					placeholder="<?php esc_attr_e( 'Question', 'pano-faqs-schema' ); ?>"
					class="pano-faq-admin-question widefat"
				/>
				<textarea
					data-field="answer"
					aria-label="<?php esc_attr_e( 'Answer', 'pano-faqs-schema' ); ?>"
					placeholder="<?php esc_attr_e( 'Answer (HTML allowed)', 'pano-faqs-schema' ); ?>"
					class="pano-faq-admin-answer widefat"
					rows="3"
				></textarea>
				<button type="button" class="pano-faq-admin-remove button-link-delete">
					<?php esc_html_e( 'Remove', 'pano-faqs-schema' ); ?>
				</button>
			</div>
		</template>
		<?php
	}
}
