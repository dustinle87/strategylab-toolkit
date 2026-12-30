<?php
defined( 'ABSPATH' ) || exit;

return new class() extends StrategyLab\Toolkit\Module {

	public function title(): string {
		return 'Clean admin for clients';
	}

	public function description(): string {
		return 'Hides clutter from everyone except verified Strategy Lab staff.';
	}

	public function group(): string {
		return 'Client experience';
	}

	public function fields(): array {
		return array(
			'notices' => array(
				'type'    => 'checkbox',
				'label'   => 'Hide plugin and update notices',
				'default' => true,
			),
			'widgets' => array(
				'type'    => 'checkbox',
				'label'   => 'Hide unneeded dashboard widgets',
				'default' => true,
			),
		);
	}

	public function boot(): void {
		if ( ! is_admin() ) {
			return;
		}
		if ( $this->get( 'notices' ) ) {
			add_action( 'in_admin_header', array( $this, 'notices' ), PHP_INT_MAX );
		}
		if ( $this->get( 'widgets' ) ) {
			add_action( 'wp_dashboard_setup', array( $this, 'widgets' ), PHP_INT_MAX );
		}
	}

	public function notices(): void {
		if ( ! current_user_can( 'slab_manage' ) ) {
			foreach ( array( 'admin_notices', 'all_admin_notices', 'user_admin_notices', 'network_admin_notices' ) as $hook ) {
				remove_all_actions( $hook );
			}
		}
	}

	public function widgets(): void {
		if ( current_user_can( 'slab_manage' ) ) {
			return;
		}
		remove_action( 'welcome_panel', 'wp_welcome_panel' );
		$widgets = array(
			'dashboard_primary',
			'dashboard_quick_press',
			'dashboard_site_health',
			'dashboard_activity',
			'dashboard_php_nag',
			'e-dashboard-overview',        // Elementor.
			'wpseo-dashboard-overview',    // Yoast SEO.
			'wpseo-wincher-dashboard-overview',
		);
		foreach ( $widgets as $widget ) {
			foreach ( array( 'normal', 'side', 'column3', 'column4' ) as $context ) {
				remove_meta_box( $widget, 'dashboard', $context );
			}
		}
	}
};
