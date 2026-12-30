<?php
defined( 'ABSPATH' ) || exit;

return new class() extends StrategyLab\Toolkit\Module {

	public function title(): string {
		return 'Disable comments';
	}

	public function description(): string {
		return 'Closes and hides comments across the site. Nothing is deleted.';
	}

	public function group(): string {
		return 'Content';
	}

	public function fields(): array {
		return array(
			'keep_reviews' => array(
				'type'    => 'checkbox',
				'label'   => 'Keep WooCommerce product reviews',
				'default' => true,
			),
		);
	}

	public function boot(): void {
		add_filter( 'comments_open', array( $this, 'open' ), 99, 2 );
		add_filter( 'pings_open', '__return_false', 99 );
		add_filter( 'comments_array', array( $this, 'comments' ), 99, 2 );
		add_filter( 'get_comments_number', array( $this, 'count' ), 99, 2 );
		add_filter( 'feed_links_show_comments_feed', '__return_false' );
		add_action( 'init', array( $this, 'remove_support' ), 999 );
		add_action( 'admin_menu', array( $this, 'menu' ), 999 );
		add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 999 );
	}

	private function keeps( $post_id ): bool {
		return $this->get( 'keep_reviews' ) && 'product' === get_post_type( $post_id );
	}

	public function open( $open, $post_id ) {
		return $this->keeps( $post_id ) ? $open : false;
	}

	public function comments( $comments, $post_id ) {
		return $this->keeps( $post_id ) ? $comments : array();
	}

	public function count( $count, $post_id ) {
		return $this->keeps( $post_id ) ? $count : 0;
	}

	public function remove_support(): void {
		foreach ( get_post_types() as $type ) {
			if ( 'product' === $type && $this->get( 'keep_reviews' ) ) {
				continue;
			}
			remove_post_type_support( $type, 'comments' );
			remove_post_type_support( $type, 'trackbacks' );
		}
	}

	public function menu(): void {
		remove_menu_page( 'edit-comments.php' );
		remove_submenu_page( 'options-general.php', 'options-discussion.php' );
	}

	public function admin_bar( $bar ): void {
		$bar->remove_node( 'comments' );
	}
};
