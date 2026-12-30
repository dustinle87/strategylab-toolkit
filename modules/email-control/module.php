<?php
defined( 'ABSPATH' ) || exit;

return new class() extends StrategyLab\Toolkit\Module {

	public function title(): string {
		return 'Email control';
	}

	public function description(): string {
		return 'Choose which WordPress emails to stop. Password reset emails and failed update alerts are always sent.';
	}

	public function group(): string {
		return 'Email';
	}

	public function fields(): array {
		return array(
			'block' => array(
				'type'    => 'multi',
				'label'   => 'Stop these emails',
				'options' => array(
					'new_user'         => 'To user: welcome email with the link to set a password',
					'password_changed' => 'To user: password was changed',
					'email_changed'    => 'To user: email address was changed',
					'admin_new_user'   => 'To admin: new user registered',
					'admin_password'   => 'To admin: a user reset their password',
					'updates'          => 'To admin: successful automatic updates',
					'comments'         => 'To author and admin: new comments',
				),
			),
		);
	}

	public function boot(): void {
		$filters = array(
			'new_user'         => array( 'wp_send_new_user_notification_to_user' ),
			'password_changed' => array( 'send_password_change_email' ),
			'email_changed'    => array( 'send_email_change_email' ),
			'admin_new_user'   => array( 'wp_send_new_user_notification_to_admin' ),
			'comments'         => array( 'notify_post_author', 'notify_moderator' ),
		);
		foreach ( $this->get( 'block' ) as $type ) {
			foreach ( $filters[ $type ] ?? array() as $filter ) {
				add_filter( $filter, '__return_false', 99 );
			}
			if ( 'admin_password' === $type ) {
				remove_action( 'after_password_reset', 'wp_password_change_notification' );
			}
			if ( 'updates' === $type ) {
				add_filter( 'auto_core_update_send_email', array( $this, 'core_email' ), 99, 2 );
				add_filter( 'auto_plugin_update_send_email', array( $this, 'extension_email' ), 99, 2 );
				add_filter( 'auto_theme_update_send_email', array( $this, 'extension_email' ), 99, 2 );
			}
		}
	}

	public function core_email( $send, $type ) {
		return 'success' === $type ? false : $send;
	}

	public function extension_email( $send, $results ) {
		foreach ( (array) $results as $item ) {
			if ( true !== $item->result ) {
				return $send;
			}
		}
		return false;
	}
};
