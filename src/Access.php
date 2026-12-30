<?php
namespace StrategyLab\Toolkit;

defined( 'ABSPATH' ) || exit;

/**
 * Tells Strategy Lab staff apart from clients: a company email address plus a
 * one-time code sent to it. Check with current_user_can( 'slab_manage' ).
 */
final class Access {

	const CAP           = 'slab_manage';
	const DOMAIN        = '@strategylab.ca';
	const VERIFIED_META = '_slab_verified_email';
	const CODE_META     = '_slab_code';

	const CODE_LIFETIME  = 10 * MINUTE_IN_SECONDS;
	const MAX_ATTEMPTS   = 5;
	const CODES_PER_HOUR = 5;

	public static function map_meta_cap( $caps, $cap, $user_id ) {
		if ( self::CAP !== $cap ) {
			return $caps;
		}
		return self::is_staff( (int) $user_id ) ? array( 'manage_options' ) : array( 'do_not_allow' );
	}

	public static function is_staff( int $user_id = 0 ): bool {
		$user = $user_id ? get_userdata( $user_id ) : wp_get_current_user();
		if ( ! $user || ! self::has_staff_email( $user ) ) {
			return false;
		}
		// Storing the address means a changed email has to be verified again.
		return get_user_meta( $user->ID, self::VERIFIED_META, true ) === strtolower( $user->user_email );
	}

	public static function has_staff_email( \WP_User $user ): bool {
		return self::DOMAIN === substr( strtolower( $user->user_email ), -strlen( self::DOMAIN ) );
	}

	/** @return true|\WP_Error */
	public static function send_code( \WP_User $user ) {
		if ( ! self::has_staff_email( $user ) ) {
			return new \WP_Error( 'slab_email', 'This account does not use a Strategy Lab email address.' );
		}
		$counter = 'slab_codes_' . $user->ID;
		$sent    = (int) get_transient( $counter );
		if ( $sent >= self::CODES_PER_HOUR ) {
			return new \WP_Error( 'slab_limit', 'Too many codes requested. Please try again in an hour.' );
		}
		set_transient( $counter, $sent + 1, HOUR_IN_SECONDS );

		$code = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
		update_user_meta(
			$user->ID,
			self::CODE_META,
			array(
				'hash'     => self::hash( $user, $code ),
				'expires'  => time() + self::CODE_LIFETIME,
				'attempts' => 0,
			)
		);

		$site = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
		$ok   = wp_mail(
			$user->user_email,
			sprintf( '[%s] Strategy Lab verification code', $site ),
			sprintf( "Your verification code for %s is: %s\n\nIt expires in 10 minutes. If you did not request it, ignore this email.", home_url(), $code )
		);
		return $ok ? true : new \WP_Error( 'slab_mail', 'This site could not send the email. Check its mail setup, or run: wp slab verify ' . $user->user_login );
	}

	/** @return true|\WP_Error */
	public static function check_code( \WP_User $user, string $code ) {
		$saved = get_user_meta( $user->ID, self::CODE_META, true );
		if ( ! is_array( $saved ) || time() > $saved['expires'] || $saved['attempts'] >= self::MAX_ATTEMPTS ) {
			delete_user_meta( $user->ID, self::CODE_META );
			return new \WP_Error( 'slab_expired', 'That code is no longer valid. Please request a new one.' );
		}
		++$saved['attempts'];
		update_user_meta( $user->ID, self::CODE_META, $saved );

		if ( ! hash_equals( $saved['hash'], self::hash( $user, trim( $code ) ) ) ) {
			return new \WP_Error( 'slab_code', 'That code is not correct.' );
		}
		self::verify( $user );
		return true;
	}

	public static function verify( \WP_User $user ): void {
		delete_user_meta( $user->ID, self::CODE_META );
		update_user_meta( $user->ID, self::VERIFIED_META, strtolower( $user->user_email ) );
	}

	/** Includes the address, so a code only proves the inbox it was sent to. */
	private static function hash( \WP_User $user, string $code ): string {
		return wp_hash( $user->ID . '|' . strtolower( $user->user_email ) . '|' . $code );
	}
}
