<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'slab_settings' );
delete_option( 'slab_crashed' );
