<?php
/**
 * Removes all plugin data on uninstall.
 *
 * @package R3KMM
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wcmmq_settings' );
delete_post_meta_by_key( '_wcmmq_min_qty' );
delete_post_meta_by_key( '_wcmmq_max_qty' );
delete_metadata( 'term', 0, 'wcmmq_min_qty', '', true );
delete_metadata( 'term', 0, 'wcmmq_max_qty', '', true );
