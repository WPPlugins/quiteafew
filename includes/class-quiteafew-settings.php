<?php
/**
 * Settings › Quite a Few.
 *
 * @package QuiteAFew
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings page. Saving goes through options.php (the Settings API), which checks the nonce from
 * settings_fields() and the manage_options capability.
 */
class QuiteAFew_Settings {

	const PAGE  = 'quiteafew';
	const GROUP = 'quiteafew';

	/**
	 * Hooks into WordPress.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( QUITEAFEW_PLUGIN_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Adds Settings › Quite a Few.
	 */
	public static function add_page() {
		add_options_page(
			__( 'Quite a Few', 'quiteafew' ),
			__( 'Quite a Few', 'quiteafew' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * A "Settings" link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'quiteafew' ) . '</a>' );
		return $links;
	}

	/**
	 * Registers the option, sections and fields.
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			QuiteAFew_Options::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => QuiteAFew_Options::defaults(),
				'show_in_rest'      => false,
			)
		);

		add_settings_section(
			'quiteafew_analytics',
			__( 'Analytics', 'quiteafew' ),
			array( __CLASS__, 'render_analytics_intro' ),
			self::PAGE
		);
		add_settings_field( 'quiteafew_site_id', __( 'Site ID', 'quiteafew' ), array( __CLASS__, 'render_site_id' ), self::PAGE, 'quiteafew_analytics', array( 'label_for' => 'quiteafew_site_id' ) );
		add_settings_field( 'quiteafew_script_url', __( 'Script URL', 'quiteafew' ), array( __CLASS__, 'render_script_url' ), self::PAGE, 'quiteafew_analytics', array( 'label_for' => 'quiteafew_script_url' ) );
		add_settings_field( 'quiteafew_exclude_admins', __( 'Administrators', 'quiteafew' ), array( __CLASS__, 'render_exclude_admins' ), self::PAGE, 'quiteafew_analytics' );

		add_settings_section(
			'quiteafew_crawlers',
			__( 'AI crawlers', 'quiteafew' ),
			array( __CLASS__, 'render_crawlers_intro' ),
			self::PAGE
		);
		add_settings_field( 'quiteafew_server_token', __( 'Server token', 'quiteafew' ), array( __CLASS__, 'render_server_token' ), self::PAGE, 'quiteafew_crawlers', array( 'label_for' => 'quiteafew_server_token' ) );
		add_settings_field( 'quiteafew_behind_proxy', __( 'Proxy or CDN', 'quiteafew' ), array( __CLASS__, 'render_behind_proxy' ), self::PAGE, 'quiteafew_crawlers' );
	}

	/**
	 * Validates submitted settings. An invalid value is reported and the saved one kept.
	 *
	 * @param mixed $input Submitted values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$old   = QuiteAFew_Options::get();
		$input = is_array( $input ) ? $input : array();
		$out   = $old;

		$site_id = isset( $input['site_id'] ) ? sanitize_text_field( (string) $input['site_id'] ) : '';
		if ( '' === $site_id ) {
			$out['site_id'] = '';
		} elseif ( null !== QuiteAFew_Options::valid_site_id( $site_id ) ) {
			$out['site_id'] = QuiteAFew_Options::valid_site_id( $site_id );
		} else {
			add_settings_error( QuiteAFew_Options::OPTION, 'quiteafew_site_id', __( 'The Site ID should look like 3f2c8a1e-9b7d-4c6e-8a5f-1d2e3c4b5a69. Copy it from your website’s Installation page on quiteafew.com.', 'quiteafew' ) );
		}

		$script_url = isset( $input['script_url'] ) ? sanitize_text_field( (string) $input['script_url'] ) : '';
		if ( '' === $script_url ) {
			$out['script_url'] = '';
		} elseif ( null !== QuiteAFew_Options::valid_script_url( $script_url ) ) {
			$out['script_url'] = QuiteAFew_Options::valid_script_url( $script_url );
		} else {
			add_settings_error( QuiteAFew_Options::OPTION, 'quiteafew_script_url', __( 'The Script URL should be the src from your Installation page, an https address ending in /script.js, such as https://stats.example.com/script.js.', 'quiteafew' ) );
		}

		$out['exclude_admins'] = ! empty( $input['exclude_admins'] );
		$out['behind_proxy']   = ! empty( $input['behind_proxy'] );

		// The token is never sent back to the browser, so an empty field means "keep the saved one".
		$token = isset( $input['server_token'] ) ? sanitize_text_field( (string) $input['server_token'] ) : '';
		if ( ! empty( $input['remove_server_token'] ) ) {
			$out['server_token'] = '';
		} elseif ( '' !== $token ) {
			$valid = QuiteAFew_Options::valid_server_token( $token );
			if ( null !== $valid ) {
				$out['server_token'] = $valid;
			} else {
				add_settings_error( QuiteAFew_Options::OPTION, 'quiteafew_server_token', __( 'The server token should start with qafs_. Copy it from your website’s AI page on quiteafew.com.', 'quiteafew' ) );
			}
		}

		return array(
			'site_id'        => (string) $out['site_id'],
			'script_url'     => (string) $out['script_url'],
			'exclude_admins' => (bool) $out['exclude_admins'],
			'server_token'   => (string) $out['server_token'],
			'behind_proxy'   => (bool) $out['behind_proxy'],
		);
	}

	/**
	 * The page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = QuiteAFew_Options::get();
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php if ( '' !== $settings['server_token'] && '' === $settings['site_id'] ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Crawler reporting needs the Site ID as well as the server token.', 'quiteafew' ); ?></p></div>
			<?php endif; ?>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::GROUP );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>

			<h2><?php esc_html_e( 'How to verify', 'quiteafew' ); ?></h2>
			<ul class="ul-disc">
				<li><?php esc_html_e( 'Analytics: open your site in a private window (administrators aren’t counted unless you untick the option above), then look for your visit in the Realtime view of your dashboard on quiteafew.com.', 'quiteafew' ); ?></li>
				<li><?php esc_html_e( 'AI crawlers: on your website’s AI page on quiteafew.com, use “Check my site” in the crawler setup. Quite a Few requests your home page as a test crawler and this plugin reports it.', 'quiteafew' ); ?></li>
			</ul>
		</div>
		<?php
	}

	/**
	 * Intro of the Analytics section.
	 */
	public static function render_analytics_intro() {
		echo '<p>' . esc_html__( 'On quiteafew.com, open your website’s Installation page and copy the two values from the tracking snippet: data-site is the Site ID and src is the Script URL.', 'quiteafew' ) . '</p>';
	}

	/**
	 * Intro of the AI crawlers section.
	 */
	public static function render_crawlers_intro() {
		echo '<p>' . esc_html__( 'Crawlers such as GPTBot, ClaudeBot and PerplexityBot don’t run JavaScript, so only your server sees them. With a server token, this plugin reports requests from known crawlers and AI agents, and requests for llms.txt or Markdown files, to Quite a Few after each response. Ordinary visitors aren’t reported. Create the token on your website’s AI page on quiteafew.com.', 'quiteafew' ) . '</p>';
	}

	/**
	 * Site ID field.
	 */
	public static function render_site_id() {
		$settings = QuiteAFew_Options::get();
		printf(
			'<input type="text" id="quiteafew_site_id" name="%1$s[site_id]" value="%2$s" class="regular-text code" placeholder="3f2c8a1e-9b7d-4c6e-8a5f-1d2e3c4b5a69" autocomplete="off" spellcheck="false" />',
			esc_attr( QuiteAFew_Options::OPTION ),
			esc_attr( $settings['site_id'] )
		);
	}

	/**
	 * Script URL field.
	 */
	public static function render_script_url() {
		$settings = QuiteAFew_Options::get();
		printf(
			'<input type="text" id="quiteafew_script_url" name="%1$s[script_url]" value="%2$s" class="regular-text code" placeholder="https://stats.example.com/script.js" autocomplete="off" spellcheck="false" />',
			esc_attr( QuiteAFew_Options::OPTION ),
			esc_attr( $settings['script_url'] )
		);
		echo '<p class="description">' . esc_html__( 'Your tracking subdomain (https://stats.example.com/script.js) or hosted address (https://example-k3x9q2.qaf.systems/script.js).', 'quiteafew' ) . '</p>';
	}

	/**
	 * Exclude administrators checkbox.
	 */
	public static function render_exclude_admins() {
		$settings = QuiteAFew_Options::get();
		printf(
			'<label><input type="checkbox" name="%1$s[exclude_admins]" value="1" %2$s /> %3$s</label>',
			esc_attr( QuiteAFew_Options::OPTION ),
			checked( $settings['exclude_admins'], true, false ),
			esc_html__( 'Don’t count logged-in administrators', 'quiteafew' )
		);
	}

	/**
	 * Server token field. The saved token is never printed, only its last four characters.
	 */
	public static function render_server_token() {
		$settings = QuiteAFew_Options::get();
		$saved    = '' !== $settings['server_token'];
		printf(
			'<input type="password" id="quiteafew_server_token" name="%1$s[server_token]" value="" class="regular-text code" placeholder="%2$s" autocomplete="new-password" spellcheck="false" />',
			esc_attr( QuiteAFew_Options::OPTION ),
			esc_attr( $saved ? __( 'Saved. Paste a new token to replace it.', 'quiteafew' ) : 'qafs_…' )
		);
		if ( $saved ) {
			echo '<p class="description">' . esc_html(
				sprintf(
					/* translators: %s: last four characters of the saved token */
					__( 'A token ending in …%s is saved and crawler reporting is on. Leave the field empty to keep it.', 'quiteafew' ),
					substr( $settings['server_token'], -4 )
				)
			) . '</p>';
			printf(
				'<p><label><input type="checkbox" name="%1$s[remove_server_token]" value="1" /> %2$s</label></p>',
				esc_attr( QuiteAFew_Options::OPTION ),
				esc_html__( 'Remove the saved token (turns crawler reporting off)', 'quiteafew' )
			);
		} else {
			echo '<p class="description">' . esc_html__( 'Optional. Leave empty to turn crawler reporting off.', 'quiteafew' ) . '</p>';
		}
	}

	/**
	 * Behind a proxy/CDN checkbox.
	 */
	public static function render_behind_proxy() {
		$settings = QuiteAFew_Options::get();
		printf(
			'<label><input type="checkbox" name="%1$s[behind_proxy]" value="1" %2$s /> %3$s</label>',
			esc_attr( QuiteAFew_Options::OPTION ),
			checked( $settings['behind_proxy'], true, false ),
			esc_html__( 'My site is behind a proxy or CDN (such as Cloudflare)', 'quiteafew' )
		);
		echo '<p class="description">' . esc_html__( 'Uses the visitor address from the CF-Connecting-IP or X-Forwarded-For header instead of the connection’s, so crawlers can be checked against their operators’ published IP ranges. Only turn this on if your site is behind one, as those headers can otherwise be forged.', 'quiteafew' ) . '</p>';
	}
}
