<?php
defined( 'ABSPATH' ) || exit;

return new class() extends StrategyLab\Toolkit\Module {

	public function title(): string {
		return 'Login and admin branding';
	}

	public function description(): string {
		return 'Replaces the WordPress logo on the login page and the footer text in wp-admin.';
	}

	public function group(): string {
		return 'Client experience';
	}

	public function fields(): array {
		return array(
			'logo'   => array(
				'type'  => 'url',
				'label' => 'Logo image URL',
				'help'  => 'Leave empty to show the site name instead of a logo.',
			),
			'link'   => array(
				'type'  => 'url',
				'label' => 'Logo link',
				'help'  => 'Leave empty to link to the site home page.',
			),
			'footer' => array(
				'type'    => 'text',
				'label'   => 'Admin footer text',
				'default' => 'Website by Strategy Lab',
			),
		);
	}

	public function boot(): void {
		add_action( 'login_enqueue_scripts', array( $this, 'css' ) );
		add_filter( 'login_headerurl', array( $this, 'link' ) );
		add_filter( 'login_headertext', array( $this, 'text' ) );
		add_filter( 'admin_footer_text', array( $this, 'footer' ), 99 );
	}

	public function css(): void {
		$logo = $this->get( 'logo' );
		$css  = $logo
			? 'background-image:url("' . esc_url( $logo ) . '");background-size:contain;background-position:center;width:100%;height:90px'
			: 'background:none;text-indent:0;width:auto;height:auto;font-size:24px;line-height:1.3';
		echo '<style>.login h1 a{' . $css . '}</style>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public function link(): string {
		return $this->get( 'link' ) ?: home_url( '/' );
	}

	public function text(): string {
		return esc_html( get_bloginfo( 'name', 'raw' ) );
	}

	public function footer( $text ) {
		$footer = $this->get( 'footer' );
		return $footer ? esc_html( $footer ) : $text;
	}
};
