<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'slab_settings' );
delete_option( 'slab_crashed' );
delete_metadata( 'user', 0, '_slab_verified_email', '', true );
delete_metadata( 'user', 0, '_slab_code', '', true );
