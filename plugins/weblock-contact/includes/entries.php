<?php
/**
 * Entries: list / detail / CSV export / delete.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_contact_save_entry( $form, $fields, $values, $file_names ) {
	$entry_id = wp_insert_post(
		array(
			'post_type'   => 'wbc_entry',
			'post_status' => 'private',
			'post_title'  => $form->post_title . ' - ' . date_i18n( 'Y-m-d H:i:s' ),
		)
	);
	if ( $entry_id && ! is_wp_error( $entry_id ) ) {
		update_post_meta( $entry_id, '_wbc_form_id', $form->ID );
		update_post_meta( $entry_id, '_wbc_data', $values );
		update_post_meta( $entry_id, '_wbc_files', $file_names );
		update_post_meta( $entry_id, '_wbc_ip', weblock_contact_client_ip() );
		update_post_meta( $entry_id, '_wbc_user_agent', isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '' );
	}
	return $entry_id;
}

function weblock_contact_entries_query( $form_id = 0, $per_page = 50, $paged = 1 ) {
	$args = array(
		'post_type'      => 'wbc_entry',
		'post_status'    => 'private',
		'posts_per_page' => $per_page,
		'paged'          => $paged,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( $form_id ) {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array( 'key' => '_wbc_form_id', 'value' => $form_id ),
		);
	}
	return new WP_Query( $args );
}

function weblock_contact_entries_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	// Detail view.
	$entry_id = isset( $_GET['entry'] ) ? absint( $_GET['entry'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $entry_id ) {
		weblock_contact_entry_detail( $entry_id );
		return;
	}
	$form_id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$paged   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$query   = weblock_contact_entries_query( $form_id, 50, $paged );
	$forms   = get_posts( array( 'post_type' => 'wbc_form', 'post_status' => 'any', 'posts_per_page' => -1 ) );
	?>
	<div class="wrap wb-ui wbc-admin">
		<?php
		weblock_contact_admin_header(
			'entries',
			__( '送信履歴', 'weblock-contact' ),
			__( 'フォームから送信された内容を確認・CSVエクスポートできます。', 'weblock-contact' )
		);
		?>
		<?php if ( isset( $_GET['deleted'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( '削除しました。', 'weblock-contact' ); ?></p></div>
		<?php endif; ?>
		<div class="wb-ui-card">
		<form method="get" class="wb-ui-inline-form wbc-entries-filter">
			<input type="hidden" name="post_type" value="wbc_form">
			<input type="hidden" name="page" value="weblock-contact-entries">
			<select name="form_id">
				<option value="0"><?php esc_html_e( 'すべてのフォーム', 'weblock-contact' ); ?></option>
				<?php foreach ( $forms as $form ) : ?>
					<option value="<?php echo esc_attr( $form->ID ); ?>" <?php selected( $form_id, $form->ID ); ?>><?php echo esc_html( $form->post_title ); ?></option>
				<?php endforeach; ?>
			</select>
			<button class="wb-ui-btn"><?php esc_html_e( '絞り込む', 'weblock-contact' ); ?></button>
			<a class="wb-ui-btn" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbc_export_csv&form_id=' . $form_id ), 'wbc_export_csv' ) ); ?>"><?php esc_html_e( 'CSVエクスポート', 'weblock-contact' ); ?></a>
		</form>
		<table class="wb-ui-table">
			<thead><tr>
				<th><?php esc_html_e( '日時', 'weblock-contact' ); ?></th>
				<th><?php esc_html_e( 'フォーム', 'weblock-contact' ); ?></th>
				<th><?php esc_html_e( '内容（抜粋）', 'weblock-contact' ); ?></th>
				<th></th>
			</tr></thead>
			<tbody>
			<?php if ( $query->have_posts() ) : ?>
				<?php while ( $query->have_posts() ) : $query->the_post(); ?>
					<?php
					$data    = get_post_meta( get_the_ID(), '_wbc_data', true );
					$summary = array();
					if ( is_array( $data ) ) {
						foreach ( array_slice( $data, 0, 3, true ) as $v ) {
							$summary[] = is_array( $v ) ? implode( '、', $v ) : $v;
						}
					}
					$form_post = get_post( (int) get_post_meta( get_the_ID(), '_wbc_form_id', true ) );
					?>
					<tr>
						<td><?php echo esc_html( get_the_date( 'Y-m-d H:i' ) ); ?></td>
						<td><?php echo esc_html( $form_post ? $form_post->post_title : '—' ); ?></td>
						<td><?php echo esc_html( wp_trim_words( implode( ' / ', $summary ), 20, '…' ) ); ?></td>
						<td>
							<span class="wb-ui-actions">
							<a class="wb-ui-btn wb-ui-btn--sm" href="<?php echo esc_url( admin_url( 'edit.php?post_type=wbc_form&page=weblock-contact-entries&entry=' . get_the_ID() ) ); ?>"><?php esc_html_e( '詳細', 'weblock-contact' ); ?></a>
							<a class="wb-ui-btn wb-ui-btn--sm wb-ui-btn--danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbc_delete_entry&entry=' . get_the_ID() ), 'wbc_delete_entry' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'この送信履歴を削除しますか？', 'weblock-contact' ) ); ?>');"><?php esc_html_e( '削除', 'weblock-contact' ); ?></a>
							</span>
						</td>
					</tr>
				<?php endwhile; wp_reset_postdata(); ?>
			<?php else : ?>
				<tr><td colspan="4" class="wb-ui-empty"><?php esc_html_e( '送信履歴はまだありません。', 'weblock-contact' ); ?></td></tr>
			<?php endif; ?>
			</tbody>
		</table>
		<?php
		$pagination = paginate_links(
			array(
				'total'   => $query->max_num_pages,
				'current' => $paged,
				'format'  => '&paged=%#%',
			)
		);
		if ( $pagination ) {
			echo '<nav class="wbc-pagination">' . wp_kses_post( $pagination ) . '</nav>';
		}
		?>
		</div>
	</div>
	<?php
}

function weblock_contact_entry_detail( $entry_id ) {
	$entry = get_post( $entry_id );
	if ( ! $entry || 'wbc_entry' !== $entry->post_type ) {
		echo '<div class="wrap wb-ui wbc-admin">';
		weblock_contact_admin_header( 'entries', __( '送信履歴の詳細', 'weblock-contact' ) );
		echo '<div class="wb-ui-empty">' . esc_html__( '見つかりませんでした。', 'weblock-contact' ) . '</div></div>';
		return;
	}
	$form_id = (int) get_post_meta( $entry_id, '_wbc_form_id', true );
	$form    = get_post( $form_id );
	$fields  = $form ? weblock_contact_form_fields( $form_id ) : array();
	$data    = get_post_meta( $entry_id, '_wbc_data', true );
	$files   = get_post_meta( $entry_id, '_wbc_files', true );
	?>
	<div class="wrap wb-ui wbc-admin">
		<?php
		weblock_contact_admin_header(
			'entries',
			__( '送信履歴の詳細', 'weblock-contact' ),
			'',
			array(
				'label' => __( '← 一覧に戻る', 'weblock-contact' ),
				'url'   => admin_url( 'edit.php?post_type=wbc_form&page=weblock-contact-entries' ),
			)
		);
		?>
		<div class="wb-ui-card">
		<table class="wb-ui-table wbc-entry-detail">
			<tr><th style="width:220px;"><?php esc_html_e( '日時', 'weblock-contact' ); ?></th><td><?php echo esc_html( get_the_date( 'Y-m-d H:i:s', $entry ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'フォーム', 'weblock-contact' ); ?></th><td><?php echo esc_html( $form ? $form->post_title : '—' ); ?></td></tr>
			<?php foreach ( $fields as $field ) : ?>
				<?php $v = is_array( $data ) && isset( $data[ $field['name'] ] ) ? $data[ $field['name'] ] : ''; ?>
				<tr>
					<th><?php echo esc_html( $field['label'] ); ?></th>
					<td><?php echo nl2br( esc_html( is_array( $v ) ? implode( '、', $v ) : (string) $v ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( is_array( $files ) && $files ) : ?>
				<tr><th><?php esc_html_e( '添付ファイル名', 'weblock-contact' ); ?></th><td><?php echo esc_html( implode( '、', $files ) ); ?></td></tr>
			<?php endif; ?>
			<tr><th>IP</th><td><?php echo esc_html( get_post_meta( $entry_id, '_wbc_ip', true ) ); ?></td></tr>
		</table>
		</div>
		<div class="wb-ui-footer-actions">
			<a class="wb-ui-btn wb-ui-btn--danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbc_delete_entry&entry=' . $entry_id ), 'wbc_delete_entry' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'この送信履歴を削除しますか？', 'weblock-contact' ) ); ?>');"><?php esc_html_e( 'この履歴を削除', 'weblock-contact' ); ?></a>
		</div>
	</div>
	<?php
}

function weblock_contact_delete_entry() {
	if ( ! current_user_can( 'edit_posts' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wbc_delete_entry' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-contact' ) );
	}
	$entry_id = isset( $_GET['entry'] ) ? absint( $_GET['entry'] ) : 0;
	$entry    = get_post( $entry_id );
	if ( $entry && 'wbc_entry' === $entry->post_type ) {
		wp_delete_post( $entry_id, true );
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=wbc_form&page=weblock-contact-entries&deleted=1' ) );
	exit;
}
add_action( 'admin_post_wbc_delete_entry', 'weblock_contact_delete_entry' );

function weblock_contact_export_csv() {
	if ( ! current_user_can( 'edit_posts' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wbc_export_csv' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-contact' ) );
	}
	$form_id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0;
	$query   = weblock_contact_entries_query( $form_id, -1, 1 );

	// Collect columns: union of field labels across entries (or the chosen form).
	$columns = array();
	if ( $form_id ) {
		foreach ( weblock_contact_form_fields( $form_id ) as $field ) {
			$columns[ $field['name'] ] = $field['label'];
		}
	}
	$rows = array();
	while ( $query->have_posts() ) {
		$query->the_post();
		$data = get_post_meta( get_the_ID(), '_wbc_data', true );
		$data = is_array( $data ) ? $data : array();
		foreach ( array_keys( $data ) as $key ) {
			if ( ! isset( $columns[ $key ] ) ) {
				$columns[ $key ] = $key;
			}
		}
		$form_post = get_post( (int) get_post_meta( get_the_ID(), '_wbc_form_id', true ) );
		$rows[]    = array(
			'date' => get_the_date( 'Y-m-d H:i:s' ),
			'form' => $form_post ? $form_post->post_title : '',
			'data' => $data,
			'ip'   => get_post_meta( get_the_ID(), '_wbc_ip', true ),
		);
	}
	wp_reset_postdata();

	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="weblock-contact-entries-' . date_i18n( 'Ymd-His' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM for Excel.
	fputcsv( $out, array_merge( array( __( '日時', 'weblock-contact' ), __( 'フォーム', 'weblock-contact' ) ), array_values( $columns ), array( 'IP' ) ) );
	foreach ( $rows as $row ) {
		$line = array( $row['date'], $row['form'] );
		foreach ( array_keys( $columns ) as $key ) {
			$v      = $row['data'][ $key ] ?? '';
			$line[] = is_array( $v ) ? implode( '、', $v ) : $v;
		}
		$line[] = $row['ip'];
		fputcsv( $out, $line );
	}
	fclose( $out );
	exit;
}
add_action( 'admin_post_wbc_export_csv', 'weblock_contact_export_csv' );
