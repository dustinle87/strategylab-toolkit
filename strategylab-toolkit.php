<?php
/**
 * Plugin Name:       Strategy Lab Toolkit
 * Description:       Small, modular site features maintained by Strategy Lab.
 * Version:           1.0.1
 * Requires at least: 6.1
 * Requires PHP:      7.4
 * Author:            Strategy Lab
 * Author URI:        https://strategylab.ca
 * Update URI:        https://strategylab.ca/strategylab-toolkit
 * License:           GPL-2.0-or-later
 * Text Domain:       strategylab-toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'SLAB_VERSION', '1.0.1' );
define( 'SLAB_FILE', __FILE__ );
define( 'SLAB_DIR', __DIR__ );

spl_autoload_register(
	static function ( $class ) {
		$prefix = 'StrategyLab\\Toolkit\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$file = SLAB_DIR . '/src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
		if ( is_file( $file ) ) {
			require $file;
		}
	}
);

StrategyLab\Toolkit\Plugin::init();
