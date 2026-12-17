<?php
/**
 * Plugin Name:       Quite a Few Analytics
 * Plugin URI:        https://quiteafew.com/docs/install/wordpress
 * Description:       Cookie-free website analytics from Quite a Few, plus reporting of AI crawlers (GPTBot, ClaudeBot, PerplexityBot…) that never run JavaScript.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Quite a Few
 * Author URI:        https://quiteafew.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       quiteafew
 *
 * @package QuiteAFew
 */

/*
Copyright (C) 2026 Quite a Few

This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public
License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied
warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QUITEAFEW_VERSION', '1.0.0' );
define( 'QUITEAFEW_PLUGIN_FILE', __FILE__ );
define( 'QUITEAFEW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

if ( ! defined( 'QUITEAFEW_CRAWL_ENDPOINT' ) ) {
	/** Where crawler and AI-agent requests are reported (Quite a Few's collector). */
	define( 'QUITEAFEW_CRAWL_ENDPOINT', 'https://collect.quiteafew.com/api/crawl' );
}

require_once QUITEAFEW_PLUGIN_DIR . 'includes/class-quiteafew-options.php';
require_once QUITEAFEW_PLUGIN_DIR . 'includes/class-quiteafew-tracker.php';
require_once QUITEAFEW_PLUGIN_DIR . 'includes/class-quiteafew-crawlers.php';

QuiteAFew_Tracker::init();
QuiteAFew_Crawlers::init();

if ( is_admin() ) {
	require_once QUITEAFEW_PLUGIN_DIR . 'includes/class-quiteafew-settings.php';
	QuiteAFew_Settings::init();
}
