<?php
/**
 * Deletes the plugin's settings when it is deleted from the Plugins screen.
 *
 * @package QuiteAFew
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'quiteafew_settings' );

if ( is_multisite() ) {
	$quiteafew_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $quiteafew_site_ids as $quiteafew_site_id ) {
		switch_to_blog( $quiteafew_site_id );
		delete_option( 'quiteafew_settings' );
		restore_current_blog();
	}
}
