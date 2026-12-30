<?php
namespace StrategyLab\Toolkit;

defined( 'ABSPATH' ) || exit;

/** Wires the framework together. New features belong in /modules, not here. */
final class Plugin {

	public static function init(): void {
		add_filter( 'map_meta_cap', array( Access::class, 'map_meta_cap' ), 10, 3 );
		add_action( 'plugins_loaded', array( Modules::class, 'boot_active' ) );

		// Registered on every request because MainWP runs updates outside wp-admin.
		// Naming the class as a callback does not load its file until it is used.
		add_filter( 'update_plugins_strategylab.ca', array( Updater::class, 'check' ), 10, 3 );
		add_filter( 'upgrader_pre_download', array( Updater::class, 'download' ), 10, 4 );
		add_filter( 'plugins_api', array( Updater::class, 'details' ), 10, 3 );

		if ( is_admin() ) {
			Admin::init();
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'slab', Cli::class );
		}
	}
}
