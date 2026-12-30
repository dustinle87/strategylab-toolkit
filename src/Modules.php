<?php
namespace StrategyLab\Toolkit;

defined( 'ABSPATH' ) || exit;

/** Finds, loads and boots modules, and switches off any that crash. */
final class Modules {

	const CRASH_OPTION = 'slab_crashed';

	/** @var array<string,Module> */
	private static $loaded = array();

	public static function boot_active(): void {
		if ( self::safe_mode() ) {
			return;
		}
		register_shutdown_function( array( self::class, 'catch_fatal' ) );

		foreach ( Settings::active_ids() as $id ) {
			if ( self::crash( $id ) ) {
				continue;
			}
			try {
				$module = self::load( $id );
				if ( $module ) {
					$module->boot();
				}
			} catch ( \Throwable $e ) {
				self::record_crash( $id, $e->getMessage() );
			}
		}
	}

	public static function safe_mode(): bool {
		return defined( 'SLAB_SAFE_MODE' ) && SLAB_SAFE_MODE;
	}

	public static function load( string $id ): ?Module {
		if ( isset( self::$loaded[ $id ] ) ) {
			return self::$loaded[ $id ];
		}
		$file = SLAB_DIR . '/modules/' . $id . '/module.php';
		if ( ! preg_match( '/^[a-z0-9-]+$/', $id ) || ! is_file( $file ) ) {
			return null;
		}
		$module = require $file;
		if ( ! $module instanceof Module ) {
			return null;
		}
		$module->id = $id;

		self::$loaded[ $id ] = $module;
		return $module;
	}

	/** Every module on disk. Only the settings screens and WP-CLI need this. */
	public static function all(): array {
		$modules = array();
		foreach ( glob( SLAB_DIR . '/modules/*/module.php' ) ?: array() as $file ) {
			$id = basename( dirname( $file ) );
			try {
				$module = self::load( $id );
				if ( $module ) {
					$modules[ $id ] = $module;
				}
			} catch ( \Throwable $e ) {
				self::record_crash( $id, $e->getMessage() );
			}
		}
		return $modules;
	}

	/** Crash details, ignored once a different plugin version is installed. */
	public static function crash( string $id ): ?array {
		$crashed = get_option( self::CRASH_OPTION, array() );
		$crash   = $crashed[ $id ] ?? null;
		return is_array( $crash ) && SLAB_VERSION === $crash['version'] ? $crash : null;
	}

	public static function clear_crashes(): void {
		delete_option( self::CRASH_OPTION );
	}

	public static function catch_fatal(): void {
		$error = error_get_last();
		$fatal = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR;
		if ( ! $error || ! ( $error['type'] & $fatal ) ) {
			return;
		}
		// Running out of memory or time is rarely the fault of the line it stops on.
		if ( preg_match( '/^(Allowed memory size|Maximum execution time)/', $error['message'] ) ) {
			return;
		}
		$root = wp_normalize_path( SLAB_DIR . '/modules/' );
		$file = wp_normalize_path( $error['file'] );
		if ( 0 === strpos( $file, $root ) ) {
			self::record_crash( strtok( substr( $file, strlen( $root ) ), '/' ), $error['message'] );
		}
	}

	private static function record_crash( string $id, string $message ): void {
		$crashed        = (array) get_option( self::CRASH_OPTION, array() );
		$crashed[ $id ] = array(
			'message' => substr( strtok( $message, "\n" ), 0, 300 ),
			'version' => SLAB_VERSION,
			'time'    => time(),
		);
		update_option( self::CRASH_OPTION, $crashed );
	}
}
