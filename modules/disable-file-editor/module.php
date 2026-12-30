<?php
defined( 'ABSPATH' ) || exit;

return new class() extends StrategyLab\Toolkit\Module {

	public function title(): string {
		return 'Disable the file editor';
	}

	public function description(): string {
		return 'Removes the theme and plugin code editors from wp-admin for everyone. Updates still work.';
	}

	public function group(): string {
		return 'Security';
	}

	public function boot(): void {
		add_filter( 'map_meta_cap', array( $this, 'deny' ), 10, 2 );
	}

	public function deny( $caps, $cap ) {
		return in_array( $cap, array( 'edit_files', 'edit_plugins', 'edit_themes' ), true ) ? array( 'do_not_allow' ) : $caps;
	}
};
