<?php
defined( 'ABSPATH' ) || exit;

return new class() extends StrategyLab\Toolkit\Module {

	public function title(): string {
		return 'Search engine warning';
	}

	public function description(): string {
		return 'Shows a red admin bar warning when a live site is asking search engines not to index it. Staging and local sites are skipped.';
	}

	public function group(): string {
		return 'Content';
	}

	public function boot(): void {
		add_action( 'admin_bar_menu', array( $this, 'warn' ), 100 );
	}

	public function warn( $bar ): void {
		if ( '0' !== (string) get_option( 'blog_public' ) || ! current_user_can( 'manage_options' ) || $this->is_test_site() ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'slab-noindex',
				'title' => '<span style="background:#b32d2e;color:#fff;padding:3px 8px;border-radius:3px">Hidden from Google</span>',
				'href'  => admin_url( 'options-reading.php' ),
			)
		);
	}

	private function is_test_site(): bool {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		return 'production' !== wp_get_environment_type()
			|| (bool) preg_match( '/(^|[.-])(staging|stage|dev|test|local|localhost)([.-]|\d*[.-]|$)/i', $host );
	}
};
