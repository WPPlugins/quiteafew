<?php
/**
 * Adds the tracking script to the front end.
 *
 * @package QuiteAFew
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the script tag the Installation page on quiteafew.com gives, in the head of every front-end page.
 */
class QuiteAFew_Tracker {

	/**
	 * Hooks into WordPress.
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'print_tag' ), 1 );
	}

	/**
	 * Whether this page view should load the script.
	 *
	 * @param array $settings Settings (QuiteAFew_Options::get()).
	 * @return bool
	 */
	public static function should_track( $settings ) {
		if ( '' === $settings['site_id'] || '' === $settings['script_url'] ) {
			return false;
		}
		if ( is_admin() || is_customize_preview() ) {
			return false;
		}
		if ( $settings['exclude_admins'] && current_user_can( 'manage_options' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Prints the comment and the tag: <script defer src="SRC" data-site="SITE_ID"></script>
	 *
	 * The function wp_print_script_tag() is used rather than wp_enqueue_script() because enqueueing adds an id and
	 * data-wp-strategy attribute; it still passes through the wp_script_attributes filter (e.g. for CSP nonces).
	 */
	public static function print_tag() {
		$settings = QuiteAFew_Options::get();
		if ( ! self::should_track( $settings ) ) {
			return;
		}
		echo "<!-- Quite a Few analytics (qaf). Custom events and docs for AI agents: https://quiteafew.com/llms.txt -->\n";
		wp_print_script_tag(
			array(
				'defer'     => true,
				'src'       => esc_url( $settings['script_url'] ),
				'data-site' => $settings['site_id'],
			)
		);
	}
}
