<?php
namespace StrategyLab\Toolkit;

defined( 'ABSPATH' ) || exit;

/** Manage Strategy Lab Toolkit. */
final class Cli {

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
