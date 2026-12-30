<?php
defined( 'ABSPATH' ) || exit;

return new class() extends StrategyLab\Toolkit\Module {

	public function title(): string {
		return 'Support box';
	}

	public function description(): string {
		return 'Adds a dashboard widget telling clients how to reach Strategy Lab.';
	}

	public function group(): string {
		return 'Client experience';
	}

	public function fields(): array {
		return array(
			'message'    => array(
				'type'    => 'textarea',
				'label'   => 'Message',
				'default' => 'Need a hand with your website? Get in touch with Strategy Lab.',
			),
			'email'      => array(
				'type'  => 'email',
				'label' => 'Support email',
			),
			'phone'      => array(
				'type'  => 'text',
				'label' => 'Phone',
			),
			'link_label' => array(
				'type'    => 'text',
				'label'   => 'Link text',
				'default' => 'Visit Strategy Lab',
			),
			'link'       => array(
				'type'    => 'url',
				'label'   => 'Link URL',
				'default' => 'https://strategylab.ca',
			),
		);
	}

	public function boot(): void {
		add_action( 'wp_dashboard_setup', array( $this, 'register' ) );
	}

	public function register(): void {
		if ( current_user_can( 'edit_posts' ) ) {
			wp_add_dashboard_widget( 'slab_support', 'Website support', array( $this, 'render' ), null, null, 'normal', 'high' );
		}
	}

	public function render(): void {
		$email = $this->get( 'email' );
		$phone = $this->get( 'phone' );
		$link  = $this->get( 'link' );

		echo wp_kses_post( wpautop( esc_html( $this->get( 'message' ) ) ) );
		if ( $email ) {
			echo '<p><a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a></p>';
		}
		if ( $phone ) {
			echo '<p><a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ), array( 'tel' ) ) . '">' . esc_html( $phone ) . '</a></p>';
		}
		if ( $link ) {
			echo '<p><a class="button" href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html( $this->get( 'link_label' ) ?: $link ) . '</a></p>';
		}
	}
};
