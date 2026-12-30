<?php
namespace StrategyLab\Toolkit;

defined( 'ABSPATH' ) || exit;

/** Staff settings, the verification screen, and the client settings screen. */
final class Admin {

	const PAGE        = 'strategylab-toolkit';
	const CLIENT_PAGE = 'strategylab-client';
	const CLIENT_CAP  = 'edit_others_posts';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		foreach ( array( 'save', 'save_client', 'import', 'export', 'send_code', 'check_code' ) as $action ) {
			add_action( 'admin_post_slab_' . $action, array( self::class, $action ) );
		}
	}

	public static function menu(): void {
		if ( current_user_can( Access::CAP ) ) {
			add_menu_page( 'Strategy Lab', 'Strategy Lab', Access::CAP, self::PAGE, array( self::class, 'settings_page' ), 'dashicons-admin-generic', 80 );
			return;
		}
		if ( Access::has_staff_email( wp_get_current_user() ) ) {
			add_menu_page( 'Strategy Lab', 'Strategy Lab', 'manage_options', self::PAGE, array( self::class, 'verify_page' ), 'dashicons-lock', 80 );
		}
		if ( current_user_can( self::CLIENT_CAP ) && self::client_modules() ) {
			add_menu_page( 'Site options', 'Site options', self::CLIENT_CAP, self::CLIENT_PAGE, array( self::class, 'client_page' ), 'dashicons-admin-settings', 81 );
		}
	}

	public static function assets( $hook ): void {
		if ( in_array( $hook, array( 'toplevel_page_' . self::PAGE, 'toplevel_page_' . self::CLIENT_PAGE ), true ) ) {
			wp_enqueue_style( 'slab-admin', plugins_url( 'assets/admin.css', SLAB_FILE ), array(), SLAB_VERSION );
		}
	}

	/** Active modules that have at least one field the client may edit. */
	private static function client_modules(): array {
		$modules = array();
		foreach ( Settings::active_ids() as $id ) {
			$module = Modules::crash( $id ) ? null : Modules::load( $id );
			if ( $module && array_filter( array_column( $module->fields(), 'client' ) ) ) {
				$modules[ $id ] = $module;
			}
		}
		return $modules;
	}

	/* ---------- Screens ---------- */

	public static function settings_page(): void {
		$groups = array();
		foreach ( Modules::all() as $id => $module ) {
			$groups[ $module->group() ][ $id ] = $module;
		}
		ksort( $groups );

		echo '<div class="wrap slab"><h1>Strategy Lab Toolkit <small>' . esc_html( SLAB_VERSION ) . '</small></h1>';
		self::notice();
		if ( Modules::safe_mode() ) {
			echo '<div class="notice notice-warning inline"><p>Safe mode is on in wp-config.php, so no modules are running.</p></div>';
		}
		self::open_form( 'save' );
		foreach ( $groups as $group => $modules ) {
			echo '<h2>' . esc_html( $group ) . '</h2>';
			foreach ( $modules as $id => $module ) {
				self::module_card( $module );
			}
		}
		submit_button( 'Save changes' );
		echo '</form><hr><h2>Copy settings between sites</h2>';

		self::open_form( 'export' );
		submit_button( 'Download settings', 'secondary', 'submit', false );
		echo '</form>';

		self::open_form( 'import' );
		echo '<p><label for="slab-import">Settings file</label><br><input type="file" id="slab-import" name="settings" accept=".json,application/json" required></p>';
		submit_button( 'Import settings', 'secondary', 'submit', false );
		echo '</form></div>';
	}

	private static function module_card( Module $module ): void {
		$name  = 'slab[' . $module->id . ']';
		$crash = Modules::crash( $module->id );

		echo '<div class="slab-card"><label class="slab-title"><input type="checkbox" name="' . esc_attr( $name ) . '[enabled]" value="1"' . checked( Settings::enabled( $module->id ), true, false ) . '> ' . esc_html( $module->title() ) . '</label>';
		echo '<p class="description">' . esc_html( $module->description() ) . '</p>';
		if ( $crash ) {
			echo '<div class="notice notice-error inline"><p>Stopped after an error: <code>' . esc_html( $crash['message'] ) . '</code> Saving this page tries it again.</p></div>';
		}
		if ( $module->fields() ) {
			echo '<details><summary>Settings</summary>';
			foreach ( $module->fields() as $key => $field ) {
				self::field( $module, $key, $field );
			}
			echo '</details>';
		}
		echo '</div>';
	}

	private static function field( Module $module, string $key, array $field ): void {
		$id    = 'slab-' . $module->id . '-' . $key;
		$name  = 'slab[' . $module->id . '][values][' . $key . ']';
		$value = Settings::value( $module, $key );
		$type  = $field['type'] ?? 'text';
		$label = $field['label'] ?? $key;

		echo '<div class="slab-field">';
		if ( 'multi' === $type ) {
			echo '<fieldset><legend>' . esc_html( $label ) . '</legend>';
			foreach ( $field['options'] as $option => $text ) {
				echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $option ) . '"' . checked( in_array( (string) $option, (array) $value, true ), true, false ) . '> ' . esc_html( $text ) . '</label>';
			}
			echo '</fieldset>';
		} elseif ( 'checkbox' === $type ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( (bool) $value, true, false ) . '> ' . esc_html( $label ) . '</label>';
		} else {
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
			if ( 'textarea' === $type ) {
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4" class="large-text">' . esc_textarea( $value ) . '</textarea>';
			} elseif ( 'select' === $type ) {
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $field['options'] as $option => $text ) {
					echo '<option value="' . esc_attr( $option ) . '"' . selected( (string) $option, (string) $value, false ) . '>' . esc_html( $text ) . '</option>';
				}
				echo '</select>';
			} else {
				$html_type = in_array( $type, array( 'url', 'email', 'number' ), true ) ? $type : 'text';
				echo '<input type="' . esc_attr( $html_type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="regular-text">';
			}
		}
		if ( ! empty( $field['help'] ) ) {
			echo '<p class="description">' . esc_html( $field['help'] ) . '</p>';
		}
		echo '</div>';
	}

	public static function client_page(): void {
		echo '<div class="wrap slab"><h1>Site options</h1>';
		self::notice();
		self::open_form( 'save_client' );
		foreach ( self::client_modules() as $module ) {
			echo '<div class="slab-card"><h2>' . esc_html( $module->title() ) . '</h2>';
			foreach ( $module->fields() as $key => $field ) {
				if ( ! empty( $field['client'] ) ) {
					self::field( $module, $key, $field );
				}
			}
			echo '</div>';
		}
		submit_button( 'Save changes' );
		echo '</form></div>';
	}

	public static function verify_page(): void {
		$user = wp_get_current_user();
		echo '<div class="wrap slab"><h1>Verify your Strategy Lab account</h1>';
		self::notice();
		echo '<p>We will send a 6-digit code to <strong>' . esc_html( $user->user_email ) . '</strong>. You only need to do this once on this site.</p>';

		if ( get_user_meta( $user->ID, Access::CODE_META, true ) ) {
			self::open_form( 'check_code' );
			echo '<p><label for="slab-code">Verification code</label><br><input type="text" id="slab-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required></p>';
			submit_button( 'Verify', 'primary', 'submit', false );
			echo '</form>';
		}
		self::open_form( 'send_code' );
		submit_button( 'Email me a code', 'secondary', 'submit', false );
		echo '</form></div>';
	}

	/* ---------- Actions ---------- */

	public static function save(): void {
		self::guard( 'save', Access::CAP );
		Modules::clear_crashes();
		Settings::save( self::posted() );
		self::back( 'Settings saved.' );
	}

	public static function save_client(): void {
		self::guard( 'save_client', self::CLIENT_CAP );
		Settings::save( self::posted(), true );
		self::back( 'Settings saved.', false, self::CLIENT_PAGE );
	}

	public static function export(): void {
		self::guard( 'export', Access::CAP );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="strategylab-toolkit-settings.json"' );
		echo wp_json_encode( Settings::export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	public static function import(): void {
		self::guard( 'import', Access::CAP );
		$file = $_FILES['settings']['tmp_name'] ?? '';
		$data = is_string( $file ) && is_uploaded_file( $file ) ? json_decode( file_get_contents( $file ), true ) : null;
		if ( ! is_array( $data ) ) {
			self::back( 'That file is not a valid settings file.', true );
		}
		Settings::import( $data );
		self::back( 'Settings imported.' );
	}

	public static function send_code(): void {
		self::guard( 'send_code', 'manage_options' );
		$result = Access::send_code( wp_get_current_user() );
		is_wp_error( $result ) ? self::back( $result->get_error_message(), true ) : self::back( 'Code sent. Check your inbox.' );
	}

	public static function check_code(): void {
		self::guard( 'check_code', 'manage_options' );
		$code   = isset( $_POST['code'] ) && is_string( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
		$result = Access::check_code( wp_get_current_user(), $code );
		is_wp_error( $result ) ? self::back( $result->get_error_message(), true ) : self::back( 'You are verified.' );
	}

	/* ---------- Helpers ---------- */

	private static function open_form( string $action ): void {
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="slab_' . esc_attr( $action ) . '">';
		wp_nonce_field( 'slab_' . $action );
	}

	private static function guard( string $action, string $cap ): void {
		if ( ! current_user_can( $cap ) ) {
			wp_die( 'You do not have access to this.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'slab_' . $action );
	}

	private static function posted(): array {
		// Settings::save() cleans every value according to its field type.
		return isset( $_POST['slab'] ) && is_array( $_POST['slab'] ) ? wp_unslash( $_POST['slab'] ) : array();
	}

	private static function back( string $message, bool $error = false, string $page = self::PAGE ): void {
		set_transient( 'slab_notice_' . get_current_user_id(), array( $message, $error ), MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'admin.php?page=' . $page ) );
		exit;
	}

	private static function notice(): void {
		$key    = 'slab_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( is_array( $notice ) ) {
			delete_transient( $key );
			echo '<div class="notice inline notice-' . ( $notice[1] ? 'error' : 'success' ) . '"><p>' . esc_html( $notice[0] ) . '</p></div>';
		}
	}
}
