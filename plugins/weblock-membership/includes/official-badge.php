<?php
/**
 * Official badge (公式マーク).
 *
 * Only administrators can grant or revoke the badge, from the user
 * edit screen in wp-admin. Members cannot set it themselves.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a user has the official badge.
 *
 * @param int $user_id User ID.
 * @return bool
 */
function weblock_membership_is_official( $user_id ) {
	return $user_id && '1' === (string) get_user_meta( (int) $user_id, '_wbm_official', true );
}

/**
 * Official badge HTML for a user (empty string when not official).
 *
 * Other plugins (e.g. WeBlock Forum) can call this to show
 * the badge next to author names.
 *
 * @param int $user_id User ID.
 * @return string
 */
function weblock_membership_official_badge( $user_id ) {
	if ( ! weblock_membership_is_official( $user_id ) ) {
		return '';
	}
	$label = __( '公式アカウント', 'weblock-membership' );
	return '<span class="wbm-official-badge" title="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $label ) . '">'
		. '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">'
		. '<path fill="currentColor" d="M12 1.7 14.5 4l3.3-.5 1 3.2 3 1.6-1.4 3 1.4 3-3 1.6-1 3.2-3.3-.5L12 21.3 9.5 19l-3.3.5-1-3.2-3-1.6 1.4-3L2.2 8.7l3-1.6 1-3.2 3.3.5Z"/>'
		. '<path fill="#fff" d="m10.6 15.6-3-3 1.4-1.4 1.6 1.6 4.4-4.4 1.4 1.4Z"/>'
		. '</svg></span>';
}

/**
 * Admin-only checkbox on the user edit screen.
 *
 * @param WP_User $user User being edited.
 */
function weblock_membership_official_field( $user ) {
	if ( ! current_user_can( 'edit_users' ) ) {
		return;
	}
	?>
	<h2><?php esc_html_e( 'WeBlock Membership', 'weblock-membership' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th><?php esc_html_e( '公式マーク', 'weblock-membership' ); ?></th>
			<td>
				<label class="wb-ui-toggle">
					<input type="checkbox" name="wbm_official" value="1" <?php checked( weblock_membership_is_official( $user->ID ) ); ?>>
					<span><?php esc_html_e( '公式マークを付与する（管理者のみ設定できます）', 'weblock-membership' ); ?></span>
				</label>
				<p class="description"><?php esc_html_e( 'フォーラムの投稿者名やマイページに公式マークが表示されます。', 'weblock-membership' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'weblock_membership_official_field' );
add_action( 'edit_user_profile', 'weblock_membership_official_field' );

/**
 * Save the badge setting. Administrators only.
 *
 * @param int $user_id User ID being saved.
 */
function weblock_membership_official_save( $user_id ) {
	if ( ! current_user_can( 'edit_users' ) ) {
		return;
	}
	if ( isset( $_POST['wbm_official'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- core user edit nonce already verified.
		update_user_meta( $user_id, '_wbm_official', '1' );
	} else {
		delete_user_meta( $user_id, '_wbm_official' );
	}
}
add_action( 'personal_options_update', 'weblock_membership_official_save' );
add_action( 'edit_user_profile_update', 'weblock_membership_official_save' );

/**
 * Users list column.
 *
 * @param array $columns Columns.
 * @return array
 */
function weblock_membership_official_column( $columns ) {
	$columns['wbm_official'] = __( '公式マーク', 'weblock-membership' );
	return $columns;
}
add_filter( 'manage_users_columns', 'weblock_membership_official_column' );

/**
 * Users list column content.
 *
 * @param string $value       Column value.
 * @param string $column_name Column name.
 * @param int    $user_id     User ID.
 * @return string
 */
function weblock_membership_official_column_content( $value, $column_name, $user_id ) {
	if ( 'wbm_official' === $column_name ) {
		return weblock_membership_is_official( $user_id )
			? weblock_membership_official_badge( $user_id )
			: '—';
	}
	return $value;
}
add_filter( 'manage_users_custom_column', 'weblock_membership_official_column_content', 10, 3 );
