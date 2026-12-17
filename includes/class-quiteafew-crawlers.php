<?php
/**
 * Reports AI crawler and agent requests to Quite a Few.
 *
 * Crawlers don't run JavaScript, so only the website's own server sees them. With a server token set, requests from a
 * known crawler or agent (by user agent or a Web Bot Auth Signature-Agent header), and requests for llms.txt or
 * Markdown files, are reported after the response has been sent. Ordinary visitors cost nothing extra.
 *
 * @package QuiteAFew
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Server-side crawler reporting (POST https://collect.quiteafew.com/api/crawl).
 */
class QuiteAFew_Crawlers {

	/** Requests for files written for AI: llms.txt, llms-full.txt and Markdown. */
	const AI_FILES = '~/llms(-full)?\.txt$|\.mdx?$~i';

	/**
	 * The generated bot pattern (includes/bot-pattern.php), loaded once.
	 *
	 * @var string|null
	 */
	private static $bot_pattern = null;

	/**
	 * Hooks into WordPress, only when reporting is set up.
	 */
	public static function init() {
		$settings = QuiteAFew_Options::get();
		if ( '' === $settings['server_token'] || '' === $settings['site_id'] ) {
			return;
		}
		// Late, after WordPress has flushed its output buffers (wp_ob_end_flush_all runs at priority 1).
		add_action( 'shutdown', array( __CLASS__, 'on_shutdown' ), 100 );
	}

	/**
	 * The case-insensitive PCRE pattern of known crawler and agent user agents.
	 *
	 * @return string
	 */
	public static function bot_pattern() {
		if ( null === self::$bot_pattern ) {
			self::$bot_pattern = require QUITEAFEW_PLUGIN_DIR . 'includes/bot-pattern.php';
		}
		return self::$bot_pattern;
	}

	/**
	 * Whether a request should be reported: a known bot's user agent, a Signature-Agent header, or an AI file.
	 *
	 * @param string $user_agent      User-Agent header.
	 * @param bool   $signature_agent Whether the request has a Signature-Agent header.
	 * @param string $path            The requested path, without the query string.
	 * @return bool
	 */
	public static function is_reportable( $user_agent, $signature_agent, $path ) {
		return ( '' !== $user_agent && 1 === preg_match( self::bot_pattern(), $user_agent ) )
			|| $signature_agent
			|| 1 === preg_match( self::AI_FILES, $path );
	}

	/**
	 * Requests that are never reported: the dashboard, admin-ajax, cron, the login page, XML-RPC, WP-CLI, and REST
	 * calls made by a signed-in user (the block editor).
	 *
	 * @return bool
	 */
	public static function is_excluded_request() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return true;
		}
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
			return true;
		}
		if ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) {
			return true;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST && is_user_logged_in() ) {
			return true;
		}
		return false;
	}

	/**
	 * A request header from $_SERVER, sanitized, or '' if absent.
	 *
	 * @param string $key $_SERVER key, e.g. HTTP_USER_AGENT.
	 * @return string
	 */
	private static function server_value( $key ) {
		if ( ! isset( $_SERVER[ $key ] ) || ! is_string( $_SERVER[ $key ] ) ) {
			return '';
		}
		return sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
	}

	/**
	 * Shortens a string to at most $max bytes without leaving a broken UTF-8 character at the end. (The collector's
	 * limits count characters, so a byte limit always fits.)
	 *
	 * @param string $value Value.
	 * @param int    $max   Maximum length in bytes.
	 * @return string
	 */
	public static function truncate( $value, $max ) {
		if ( strlen( $value ) <= $max ) {
			return $value;
		}
		return (string) preg_replace( '/[\xC0-\xFF][\x80-\xBF]*$/', '', substr( $value, 0, $max ) );
	}

	/**
	 * The client's IP address: REMOTE_ADDR, or behind a proxy/CDN, CF-Connecting-IP or the first X-Forwarded-For entry.
	 *
	 * @param bool $behind_proxy The "behind a proxy/CDN" setting.
	 * @return string|null
	 */
	public static function client_ip( $behind_proxy ) {
		$candidates = array();
		if ( $behind_proxy ) {
			$candidates[] = self::server_value( 'HTTP_CF_CONNECTING_IP' );
			$forwarded    = explode( ',', self::server_value( 'HTTP_X_FORWARDED_FOR' ) );
			$candidates[] = trim( $forwarded[0] );
		}
		$candidates[] = self::server_value( 'REMOTE_ADDR' );
		foreach ( $candidates as $ip ) {
			if ( '' !== $ip && false !== filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}
		return null;
	}

	/**
	 * The requested URL: this site's scheme and host (from the Site Address setting) and the request URI.
	 *
	 * @return string
	 */
	public static function request_url() {
		$home = wp_parse_url( home_url() );
		$base = ( isset( $home['scheme'] ) ? $home['scheme'] : 'https' ) . '://' . ( isset( $home['host'] ) ? $home['host'] : '' );
		if ( isset( $home['port'] ) ) {
			$base .= ':' . (int) $home['port'];
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized as part of the whole URL below.
		if ( '/' !== substr( $uri, 0, 1 ) ) {
			// An absolute-form request target (http://host/path): keep its path and query.
			$parts = wp_parse_url( $uri );
			$uri   = ( isset( $parts['path'] ) ? $parts['path'] : '/' ) . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' );
		}
		return esc_url_raw( $base . $uri, array( 'http', 'https' ) );
	}

	/**
	 * The report for this request, in the shape POST /api/crawl accepts (crawlHitSchema), or null if it isn't one
	 * to report.
	 *
	 * @param array    $settings Settings (QuiteAFew_Options::get()).
	 * @param int|bool $status   The response's status code (http_response_code()).
	 * @return array|null
	 */
	public static function build_hit( $settings, $status ) {
		if ( self::is_excluded_request() ) {
			return null;
		}
		$user_agent      = self::server_value( 'HTTP_USER_AGENT' );
		$signature_agent = self::server_value( 'HTTP_SIGNATURE_AGENT' );
		$url             = self::request_url();
		$path            = (string) wp_parse_url( $url, PHP_URL_PATH );
		if ( '' === $url || ! self::is_reportable( $user_agent, '' !== $signature_agent, $path ) ) {
			return null;
		}

		$method = strtoupper( self::server_value( 'REQUEST_METHOD' ) );
		$hit    = array(
			'site'   => $settings['site_id'],
			'url'    => self::truncate( $url, 4096 ),
			'ua'     => self::truncate( $user_agent, 1000 ),
			'ip'     => self::client_ip( (bool) $settings['behind_proxy'] ),
			'method' => '' === $method ? 'GET' : substr( $method, 0, 16 ),
			'status' => is_int( $status ) && $status >= 100 && $status <= 599 ? $status : null,
		);

		// Web Bot Auth headers, passed on unchanged so the collector can verify the signature. Over-long values
		// would be rejected (and a truncated signature can't verify), so they are left out.
		$headers = array();
		$limits  = array(
			'signature'       => array( 'HTTP_SIGNATURE', 2000 ),
			'signature-input' => array( 'HTTP_SIGNATURE_INPUT', 2000 ),
			'signature-agent' => array( 'HTTP_SIGNATURE_AGENT', 300 ),
		);
		foreach ( $limits as $name => $spec ) {
			$value = self::server_value( $spec[0] );
			if ( '' !== $value && strlen( $value ) <= $spec[1] ) {
				$headers[ $name ] = $value;
			}
		}
		if ( $headers ) {
			$hit['headers'] = $headers;
		}
		return $hit;
	}

	/**
	 * Sends the report after the response, without waiting for an answer.
	 */
	public static function on_shutdown() {
		$settings = QuiteAFew_Options::get();
		if ( '' === $settings['server_token'] || '' === $settings['site_id'] ) {
			return;
		}
		$hit = self::build_hit( $settings, http_response_code() );
		if ( null === $hit ) {
			return;
		}

		// Finish the visitor's response first, so the report never delays it.
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		} elseif ( function_exists( 'litespeed_finish_request' ) ) {
			litespeed_finish_request();
		}

		$body = wp_json_encode( $hit );
		if ( false === $body ) {
			return;
		}
		wp_remote_post(
			QUITEAFEW_CRAWL_ENDPOINT,
			array(
				'blocking' => false,
				'timeout'  => 2,
				'headers'  => array(
					'Authorization' => 'Bearer ' . $settings['server_token'],
					'Content-Type'  => 'application/json',
				),
				'body'     => $body,
			)
		);
	}
}
