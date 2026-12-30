<?php
namespace StrategyLab\Toolkit;

defined( 'ABSPATH' ) || exit;

/**
 * One autoloaded option holds only what differs from the defaults:
 * array( module_id => array( 'enabled' => bool, 'values' => array() ) ).
 */
final class Settings {

	const OPTION = 'slab_settings';

	private static function stored(): array {
		$stored = get_option( self::OPTION, array() );
		return is_array( $stored ) ? $stored : array();
	}

	private static function defaults(): array {
		static $defaults = null;
		if ( null === $defaults ) {
			$defaults = (array) require SLAB_DIR . '/config/defaults.php';
		}
		return $defaults;
	}

	public static function enabled( string $id ): bool {
		return (bool) ( self::stored()[ $id ]['enabled'] ?? self::defaults()[ $id ]['enabled'] ?? false );
	}

	public static function active_ids(): array {
		$ids = array_keys( self::stored() + self::defaults() );
		return array_values( array_filter( array_map( 'strval', $ids ), array( self::class, 'enabled' ) ) );
	}

	/** @return mixed */
	public static function value( Module $module, string $key ) {
		return self::stored()[ $module->id ]['values'][ $key ] ?? self::default_value( $module, $key );
	}

	/** @return mixed */
	private static function default_value( Module $module, string $key ) {
		$field = $module->fields()[ $key ] ?? array();
		$empty = 'multi' === ( $field['type'] ?? '' ) ? array() : '';
		return self::defaults()[ $module->id ]['values'][ $key ] ?? $field['default'] ?? $empty;
	}

	/**
	 * Save submitted data after cleaning it.
	 *
	 * @param array $input       Same shape as the option. A missing checkbox means "off".
	 * @param bool  $client_only Limit the save to client fields of active modules.
	 */
	public static function save( array $input, bool $client_only = false ): void {
		$stored = self::stored();

		foreach ( Modules::all() as $id => $module ) {
			if ( $client_only && ( ! self::enabled( $id ) || Modules::crash( $id ) ) ) {
				continue;
			}
			$row = is_array( $input[ $id ] ?? null ) ? $input[ $id ] : array();

			if ( ! $client_only ) {
				$enabled = ! empty( $row['enabled'] );
				unset( $stored[ $id ]['enabled'] );
				if ( (bool) ( self::defaults()[ $id ]['enabled'] ?? false ) !== $enabled ) {
					$stored[ $id ]['enabled'] = $enabled;
				}
			}
			foreach ( $module->fields() as $key => $field ) {
				if ( $client_only && empty( $field['client'] ) ) {
					continue;
				}
				$value = self::sanitize( $field, $row['values'][ $key ] ?? null );
				unset( $stored[ $id ]['values'][ $key ] );
				if ( self::sanitize( $field, self::default_value( $module, $key ) ) !== $value ) {
					$stored[ $id ]['values'][ $key ] = $value;
				}
			}
			if ( empty( $stored[ $id ]['values'] ) ) {
				unset( $stored[ $id ]['values'] );
			}
			if ( empty( $stored[ $id ] ) ) {
				unset( $stored[ $id ] );
			}
		}
		update_option( self::OPTION, $stored, true );
	}

	/** Complete settings, suitable for import on another site. */
	public static function export(): array {
		$data = array();
		foreach ( Modules::all() as $id => $module ) {
			$data[ $id ] = array(
				'enabled' => self::enabled( $id ),
				'values'  => array(),
			);
			foreach ( array_keys( $module->fields() ) as $key ) {
				$data[ $id ]['values'][ $key ] = self::value( $module, $key );
			}
		}
		return $data;
	}

	/** Import a full or partial export. Anything the file omits stays as it is. */
	public static function import( array $data ): void {
		self::save( array_replace_recursive( self::without_lists( self::export(), $data ), $data ) );
	}

	/** Drop lists that are being replaced, so old entries are not merged back in. */
	private static function without_lists( array $current, array $data ): array {
		foreach ( $data as $id => $row ) {
			foreach ( is_array( $row['values'] ?? null ) ? $row['values'] : array() as $key => $value ) {
				if ( is_array( $value ) ) {
					unset( $current[ $id ]['values'][ $key ] );
				}
			}
		}
		return $current;
	}

	/**
	 * @param mixed $value
	 * @return mixed
	 */
	private static function sanitize( array $field, $value ) {
		$type    = $field['type'] ?? 'text';
		$options = array_map( 'strval', array_keys( $field['options'] ?? array() ) );

		if ( 'multi' === $type ) {
			$chosen = array_map( 'strval', array_filter( (array) $value, 'is_scalar' ) );
			return array_values( array_intersect( $options, $chosen ) );
		}
		$value = is_scalar( $value ) ? (string) $value : '';

		switch ( $type ) {
			case 'checkbox':
				return '' !== $value && '0' !== $value;
			case 'number':
				return (int) $value;
			case 'url':
				return esc_url_raw( trim( $value ), array( 'http', 'https' ) );
			case 'email':
				return sanitize_email( $value );
			case 'textarea':
				return sanitize_textarea_field( $value );
			case 'select':
				return in_array( $value, $options, true ) ? $value : (string) ( $field['default'] ?? '' );
			default:
				return sanitize_text_field( $value );
		}
	}
}
