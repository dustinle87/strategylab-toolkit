<?php
namespace StrategyLab\Toolkit;

defined( 'ABSPATH' ) || exit;

/**
 * Updates from GitHub Releases. update.json is a static file, so sites do not use
 * up GitHub's API limit. Releases without a valid signature are never offered.
 */
final class Updater {

	public static function check( $update, $plugin_data, $plugin_file ) {
		if ( plugin_basename( SLAB_FILE ) !== $plugin_file ) {
			return $update;
		}
		$release = self::release();
		if ( is_wp_error( $release ) ) {
			return $update;
		}
		return array(
			'slug'         => 'strategylab-toolkit',
			'version'      => $release['version'],
			'url'          => 'https://strategylab.ca',
			'package'      => $release['package'],
			'tested'       => $release['tested'] ?? '',
			'requires'     => $release['requires'] ?? '',
			'requires_php' => $release['requires_php'] ?? '',
		);
	}

	/** Download our own update ourselves, so the file is checked before it is unpacked. */
	public static function download( $reply, $package, $upgrader, $hook_extra = array() ) {
		if ( false !== $reply || plugin_basename( SLAB_FILE ) !== ( $hook_extra['plugin'] ?? '' ) ) {
			return $reply;
		}
		$release = self::release();
		if ( is_wp_error( $release ) ) {
			return $release;
		}
		if ( $package !== $release['package'] || version_compare( $release['version'], SLAB_VERSION, '<=' ) ) {
			return new \WP_Error( 'slab_stale', 'The update information is out of date. Check for updates again.' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$file = download_url( $package );
		if ( is_wp_error( $file ) ) {
			return $file;
		}
		if ( ! hash_equals( $release['sha256'], (string) hash_file( 'sha256', $file ) ) ) {
			wp_delete_file( $file );
			return new \WP_Error( 'slab_checksum', 'The downloaded update does not match its signature, so it was not installed.' );
		}
		return $file;
	}

	public static function details( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || 'strategylab-toolkit' !== ( $args->slug ?? '' ) ) {
			return $result;
		}
		$release = self::release();
		return (object) array(
			'name'     => 'Strategy Lab Toolkit',
			'slug'     => 'strategylab-toolkit',
			'version'  => is_wp_error( $release ) ? SLAB_VERSION : $release['version'],
			'author'   => 'Strategy Lab',
			'homepage' => 'https://strategylab.ca',
			'sections' => array(
				'changelog' => is_wp_error( $release ) ? '' : wpautop( esc_html( $release['notes'] ?? '' ) ),
			),
		);
	}

	/** @return array|\WP_Error Release details whose signature has been checked. */
	public static function release() {
		$config = require SLAB_DIR . '/config/update.php';
		if ( ! $config['repo'] || ! $config['public_key'] ) {
			return new \WP_Error( 'slab_config', 'Updates are not configured.' );
		}
		$response = wp_safe_remote_get( 'https://raw.githubusercontent.com/' . $config['repo'] . '/main/update.json', array( 'timeout' => 10 ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		foreach ( array( 'version', 'package', 'sha256', 'signature' ) as $key ) {
			if ( ! is_array( $data ) || ! is_string( $data[ $key ] ?? null ) ) {
				return new \WP_Error( 'slab_manifest', 'The update information could not be read.' );
			}
		}
		if ( 0 !== strpos( $data['package'], 'https://github.com/' . $config['repo'] . '/releases/download/' ) ) {
			return new \WP_Error( 'slab_package', 'The update points to an unexpected address.' );
		}
		$message = 'strategylab-toolkit|' . $data['version'] . '|' . $data['sha256'];
		try {
			$valid = sodium_crypto_sign_verify_detached(
				(string) base64_decode( $data['signature'], true ),
				$message,
				(string) base64_decode( $config['public_key'], true )
			);
		} catch ( \Throwable $e ) {
			$valid = false;
		}
		return $valid ? $data : new \WP_Error( 'slab_signature', 'The update is not signed by Strategy Lab.' );
	}
}
