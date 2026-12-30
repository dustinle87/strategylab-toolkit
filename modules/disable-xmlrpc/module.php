<?php
defined( 'ABSPATH' ) || exit;

return new class() extends StrategyLab\Toolkit\Module {

	public function title(): string {
		return 'Disable XML-RPC';
	}

	public function description(): string {
		return 'Closes an old remote access route often used for password guessing. Leave this off if the site uses Jetpack or the WordPress mobile app.';
	}

	public function group(): string {
		return 'Security';
	}

	public function boot(): void {
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'xmlrpc_methods', '__return_empty_array', PHP_INT_MAX );
		add_filter( 'wp_headers', array( $this, 'headers' ) );
		remove_action( 'wp_head', 'rsd_link' );
	}

	public function headers( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}
};
