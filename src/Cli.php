<?php
namespace StrategyLab\Toolkit;

defined( 'ABSPATH' ) || exit;

/** Manage Strategy Lab Toolkit. */
final class Cli {

	/**
	 * Verify a staff account without an email code.
	 *
	 * ## OPTIONS
	 *
	 * <user>
	 * : User login, email or ID.
	 */
	public function verify( $args ) {
		$user = ( new \WP_CLI\Fetchers\User() )->get_check( $args[0] );
		if ( ! Access::has_staff_email( $user ) ) {
			\WP_CLI::error( 'That account does not use a ' . Access::DOMAIN . ' address.' );
		}
		Access::verify( $user );
		\WP_CLI::success( $user->user_login . ' is verified.' );
	}

	/** Print all settings as JSON. */
	public function export() {
		\WP_CLI::line( wp_json_encode( Settings::export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * Import settings from a JSON file.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to the file.
	 */
	public function import( $args ) {
		$data = is_readable( $args[0] ) ? json_decode( file_get_contents( $args[0] ), true ) : null;
		if ( ! is_array( $data ) ) {
			\WP_CLI::error( 'That file is not valid JSON.' );
		}
		Settings::import( $data );
		\WP_CLI::success( 'Settings imported.' );
	}
}
