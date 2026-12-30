<?php
namespace StrategyLab\Toolkit;

defined( 'ABSPATH' ) || exit;

/**
 * Tells Strategy Lab staff apart from clients by the email address of the account.
 * Check with current_user_can( 'slab_manage' ).
 */
final class Access {

	const CAP    = 'slab_manage';
	const DOMAIN = '@strategylab.ca';

	public static function map_meta_cap( $caps, $cap, $user_id ) {
		if ( self::CAP !== $cap ) {
			return $caps;
		}
		return self::is_staff( (int) $user_id ) ? array( 'manage_options' ) : array( 'do_not_allow' );
	}

	public static function is_staff( int $user_id ): bool {
		$user = get_userdata( $user_id );
		return $user && self::DOMAIN === substr( strtolower( $user->user_email ), -strlen( self::DOMAIN ) );
	}
}
