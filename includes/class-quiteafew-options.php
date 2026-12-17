<?php
/**
 * The plugin's settings, stored in one option, and the rules for valid values.
 *
 * @package QuiteAFew
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the stored settings and validates values.
 */
class QuiteAFew_Options {

	const OPTION = 'quiteafew_settings';

	/**
	 * Settings with their defaults.
	 *
	 * @return array{site_id: string, script_url: string, exclude_admins: bool, server_token: string, behind_proxy: bool}
	 */
	public static function defaults() {
		return array(
			'site_id'        => '',
			'script_url'     => '',
			'exclude_admins' => true,
			'server_token'   => '',
			'behind_proxy'   => false,
		);
	}

	/**
	 * The stored settings merged over the defaults.
	 *
	 * @return array{site_id: string, script_url: string, exclude_admins: bool, server_token: string, behind_proxy: bool}
	 */
	public static function get() {
		$stored = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
	}

	/**
	 * A website ID from quiteafew.com (a UUID), lower-cased, or null if the value isn't one.
	 *
	 * @param string $value Input.
	 * @return string|null
	 */
	public static function valid_site_id( $value ) {
		$value = strtolower( trim( (string) $value ) );
		return preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $value ) ? $value : null;
	}

	/**
	 * The tracking script's address: an https URL (a tracking subdomain or hosted address) or, behind a reverse
	 * proxy, a path on this site, ending in /script.js, with no query string. Null if the value isn't one.
	 *
	 * @param string $value Input.
	 * @return string|null
	 */
	public static function valid_script_url( $value ) {
		$value = trim( (string) $value );
		if ( preg_match( '#^(/[A-Za-z0-9._~-]+)*/script\.js$#', $value ) ) {
			return $value;
		}
		if ( ! preg_match( '~^https://[^/?#\s]+(/[^?#\s]*)?/script\.js$~i', $value ) ) {
			return null;
		}
		$parts = wp_parse_url( $value );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return null;
		}
		$host = strtolower( $parts['host'] );
		if ( ! preg_match( '/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,61}[a-z0-9]$/', $host ) ) {
			return null;
		}
		$clean = esc_url_raw( $value, array( 'https' ) );
		return '' === $clean ? null : $clean;
	}

	/**
	 * A server token from the website's AI page on quiteafew.com (qafs_…), or null if the value isn't one. The page
	 * shows it as QAF_SERVER_TOKEN=qafs_…, so that prefix is accepted too.
	 *
	 * @param string $value Input.
	 * @return string|null
	 */
	public static function valid_server_token( $value ) {
		$value = preg_replace( '/^QAF_SERVER_TOKEN=/', '', trim( (string) $value ) );
		return preg_match( '/^qafs_[A-Za-z0-9_-]{16,200}$/', $value ) ? $value : null;
	}
}
