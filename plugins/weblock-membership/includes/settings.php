<?php
/**
 * Settings: defaults, accessor and the admin settings screen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_membership_default_settings() {
	$fields = array();
	if ( isset( $input['mypage_fields'] ) && is_array( $input['mypage_fields'] ) ) {
		foreach ( $input['mypage_fields'] as $key => $conf ) {
			$key = sanitize_key( $key );
			if ( isset( wbm_mypage_field_defs()[ $key ] ) ) {
				$fields[ $key ] = array(
					'show'  => empty( $conf['show'] ) ? 0 : 1,
					'order' => isset( $conf['order'] ) ? (int) $conf['order'] : 99,
				);
			}
		}
	}

	return array(
		'registration_open'  => 1,
		'default_role'       => 'subscriber',
		'email_verification' => 0,
		'login_redirect'     => '/mypage/',
		'password_reset_url' => '/password-reset/',
		'accent'             => '#c80100',
		'restrict_admin'     => 1,
		'show_2fa'           => 1,
		'force_2fa'          => 0,
		'show_newsletter'    => 1,
		'newsletter_label'   => 'メルマガ',
		'mypage_fields'      => array(),
	);
}

function weblock_membership_settings() {
	$saved = (array) get_option( 'wbm_settings', array() );
	return array_merge( weblock_membership_default_settings(), $saved );
}

function weblock_membership_setting( $key ) {
	$settings = weblock_membership_settings();
	return $settings[ $key ] ?? null;
}

function weblock_membership_admin_menu() {
	add_menu_page(
		__( 'メンバーシップ', 'weblock-membership' ),
		__( 'メンバーシップ', 'weblock-membership' ),
		'manage_options',
		'weblock-membership',
		'weblock_membership_settings_screen',
		'dashicons-groups',
		58
	);
}
add_action( 'admin_menu', 'weblock_membership_admin_menu' );

function weblock_membership_register_settings() {
	register_setting( 'wbm_settings_group', 'wbm_settings', array(
		'type'              => 'array',
		'sanitize_callback' => 'weblock_membership_sanitize_settings',
	) );
}
add_action( 'admin_init', 'weblock_membership_register_settings' );

function weblock_membership_sanitize_settings( $input ) {
	$input   = (array) $input;
	$current = weblock_membership_settings();

	$role = sanitize_key( $input['default_role'] ?? 'subscriber' );
	if ( 'administrator' === $role || ! get_role( $role ) ) {
		$role = 'subscriber';
	}

	$accent = sanitize_hex_color( $input['accent'] ?? '' );

	$fields = array();
	if ( isset( $input['mypage_fields'] ) && is_array( $input['mypage_fields'] ) ) {
		foreach ( $input['mypage_fields'] as $key => $conf ) {
			$key = sanitize_key( $key );
			if ( isset( wbm_mypage_field_defs()[ $key ] ) ) {
				$fields[ $key ] = array(
					'show'  => empty( $conf['show'] ) ? 0 : 1,
					'order' => isset( $conf['order'] ) ? (int) $conf['order'] : 99,
				);
			}
		}
	}

	return array(
		'registration_open'  => empty( $input['registration_open'] ) ? 0 : 1,
		'default_role'       => $role,
		'email_verification' => empty( $input['email_verification'] ) ? 0 : 1,
		'login_redirect'     => sanitize_text_field( $input['login_redirect'] ?? '/mypage/' ),
		'password_reset_url' => sanitize_text_field( $input['password_reset_url'] ?? '/password-reset/' ) ?: '/password-reset/',
		'accent'             => $accent ? $accent : $current['accent'],
		'restrict_admin'     => empty( $input['restrict_admin'] ) ? 0 : 1,
		'show_2fa'           => empty( $input['show_2fa'] ) ? 0 : 1,
		'force_2fa'          => empty( $input['force_2fa'] ) ? 0 : 1,
		'show_newsletter'    => empty( $input['show_newsletter'] ) ? 0 : 1,
		'newsletter_label'   => sanitize_text_field( $input['newsletter_label'] ?? 'メルマガ' ) ?: 'メルマガ',
		'mypage_fields'      => $fields,
	);
}

/**
 * Shared admin header: brand bar + page title (WeBlock Admin UI).
 *
 * @param string $title       Page title (already translated).
 * @param string $description Optional description under the title (HTML allowed).
 */
function weblock_membership_admin_header( $title, $description = '' ) {
	?>
	<div class="wb-ui-header">
		<div class="wb-ui-topbar">
			<div class="wb-ui-brand">
				<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_MEMBERSHIP_URL . 'assets/weblock-logo.png' ); ?>" alt="WeBlock">
				<span class="wb-ui-brand__sep"></span>
				<span class="wb-ui-brand__name">WeBlock Membership</span>
				<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_MEMBERSHIP_VERSION ); ?></span>
			</div>
		</div>
		<div class="wb-ui-header__row">
			<div class="wb-ui-header__main">
				<h1><?php echo esc_html( $title ); ?></h1>
				<?php if ( $description ) : ?>
					<p class="wb-ui-header__desc"><?php echo wp_kses_post( $description ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}

function weblock_membership_settings_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = weblock_membership_settings();
	$roles    = get_editable_roles();
	unset( $roles['administrator'] );
	?>
	<div class="wrap wb-ui">
		<?php
		weblock_membership_admin_header(
			__( 'メンバーシップ設定', 'weblock-membership' ),
			esc_html__( 'ショートコード:', 'weblock-membership' )
			. ' <code>[weblock_login]</code> <code>[weblock_register]</code> <code>[weblock_mypage]</code> <code>[weblock_member_only]…[/weblock_member_only]</code>'
		);
		?>
		<nav class="wb-ui-tabs">
			<a href="#wbm-sec-basic"><?php esc_html_e( '基本設定', 'weblock-membership' ); ?></a>
			<a href="#wbm-sec-mypage"><?php esc_html_e( 'マイページ設定', 'weblock-membership' ); ?></a>
		</nav>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbm_settings_group' ); ?>
			<div class="wb-ui-card" id="wbm-sec-basic">
			<div class="wb-ui-card__head">
				<h2 class="wb-ui-card__title"><?php esc_html_e( '基本設定', 'weblock-membership' ); ?></h2>
			</div>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( '会員登録の受付', 'weblock-membership' ); ?></th>
					<td>
						<label class="wb-ui-toggle">
							<input type="checkbox" name="wbm_settings[registration_open]" value="1" <?php checked( $settings['registration_open'] ); ?>>
							<span><?php esc_html_e( '新規会員登録を受け付ける', 'weblock-membership' ); ?></span>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wbm-default-role"><?php esc_html_e( '新規会員の権限', 'weblock-membership' ); ?></label></th>
					<td>
						<select id="wbm-default-role" name="wbm_settings[default_role]">
							<?php foreach ( $roles as $slug => $role ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $settings['default_role'], $slug ); ?>>
									<?php echo esc_html( translate_user_role( $role['name'] ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'メール認証', 'weblock-membership' ); ?></th>
					<td>
						<label class="wb-ui-toggle">
							<input type="checkbox" name="wbm_settings[email_verification]" value="1" <?php checked( $settings['email_verification'] ); ?>>
							<span><?php esc_html_e( '登録時に認証メールを送り、リンクをクリックするまでログイン不可にする', 'weblock-membership' ); ?></span>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wbm-login-redirect"><?php esc_html_e( 'ログイン後の移動先', 'weblock-membership' ); ?></label></th>
					<td>
						<input type="text" id="wbm-login-redirect" class="regular-text"
							name="wbm_settings[login_redirect]"
							value="<?php echo esc_attr( $settings['login_redirect'] ); ?>"
							placeholder="/mypage/">
						<p class="description"><?php esc_html_e( 'サイト内のパス（例: /mypage/）を指定してください。', 'weblock-membership' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wbm-password-reset-url"><?php esc_html_e( 'パスワード再設定ページ', 'weblock-membership' ); ?></label></th>
					<td>
						<input type="text" id="wbm-password-reset-url" class="regular-text"
							name="wbm_settings[password_reset_url]"
							value="<?php echo esc_attr( $settings['password_reset_url'] ); ?>"
							placeholder="/password-reset/">
						<p class="description"><?php esc_html_e( 'ショートコード [weblock_password_reset] を貼った固定ページのパーマリンク（例: /password-reset/）を指定してください。ログイン画面の「パスワードをお忘れですか？」と再設定メール内のリンクがここを指します。', 'weblock-membership' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wbm-accent"><?php esc_html_e( 'アクセントカラー', 'weblock-membership' ); ?></label></th>
					<td>
						<input type="color" id="wbm-accent" name="wbm_settings[accent]"
							value="<?php echo esc_attr( $settings['accent'] ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( '管理画面の制限', 'weblock-membership' ); ?></th>
					<td>
						<label class="wb-ui-toggle">
							<input type="checkbox" name="wbm_settings[restrict_admin]" value="1" <?php checked( $settings['restrict_admin'] ); ?>>
							<span><?php esc_html_e( '購読者を管理画面に入れずマイページへ戻し、管理バーを非表示にする', 'weblock-membership' ); ?></span>
						</label>
					</td>
				</tr>
			</table>
			</div>
			<div class="wb-ui-card" id="wbm-sec-mypage">
			<div class="wb-ui-card__head">
				<h2 class="wb-ui-card__title">マイページ設定</h2>
			</div>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">2段階認証</th>
					<td class="wbm-toggle-stack">
						<label class="wb-ui-toggle"><input type="checkbox" name="wbm_settings[show_2fa]" value="1" <?php checked( $settings['show_2fa'] ); ?>> <span>マイページに2段階認証のオン/オフ項目を表示する</span></label>
						<label class="wb-ui-toggle"><input type="checkbox" name="wbm_settings[force_2fa]" value="1" <?php checked( $settings['force_2fa'] ); ?>> <span><strong>2段階認証を全会員に強制する</strong>（ログイン時にメール確認コードが必須になります）</span></label>
					</td>
				</tr>
				<tr>
					<th scope="row">メルマガ</th>
					<td class="wbm-toggle-stack">
						<label class="wb-ui-toggle"><input type="checkbox" name="wbm_settings[show_newsletter]" value="1" <?php checked( $settings['show_newsletter'] ); ?>> <span>マイページにメルマガのオン/オフ項目を表示する</span></label>
						<label class="wbm-inline-label">表示名 <input type="text" name="wbm_settings[newsletter_label]" value="<?php echo esc_attr( $settings['newsletter_label'] ); ?>" placeholder="例: WeBlockからのお知らせ"></label>
					</td>
				</tr>
				<tr>
					<th scope="row">表示項目と順番</th>
					<td>
						<table class="widefat striped wbm-sortable-fields">
							<thead><tr><th style="width:36px"></th><th>項目</th><th style="width:80px">表示</th></tr></thead>
							<tbody>
							<?php foreach ( wbm_mypage_fields() as $key => $conf ) : ?>
								<tr draggable="true">
									<td class="wbm-drag-handle" title="ドラッグで並び替え">⠿</td>
									<td><?php echo esc_html( wbm_mypage_field_defs()[ $key ] ); ?></td>
									<td><input type="checkbox" name="wbm_settings[mypage_fields][<?php echo esc_attr( $key ); ?>][show]" value="1" <?php checked( $conf['show'] ); ?>><input type="hidden" class="wbm-field-order" name="wbm_settings[mypage_fields][<?php echo esc_attr( $key ); ?>][order]" value="<?php echo esc_attr( $conf['order'] ); ?>"></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
						<p class="description">行をドラッグ＆ドロップで並び替えできます。上にある項目ほど先に表示されます。</p>
						<script>
						(function(){var t=document.querySelector('.wbm-sortable-fields tbody');if(!t)return;var drag=null;
						function renumber(){t.querySelectorAll('tr').forEach(function(r,i){var h=r.querySelector('.wbm-field-order');if(h)h.value=i+1;});}
						t.addEventListener('dragstart',function(e){drag=e.target.closest('tr');if(drag)drag.style.opacity='.4';});
						t.addEventListener('dragend',function(){if(drag)drag.style.opacity='';drag=null;renumber();});
						t.addEventListener('dragover',function(e){e.preventDefault();var row=e.target.closest('tr');if(!row||row===drag)return;var r=row.getBoundingClientRect();var after=(e.clientY-r.top)>r.height/2;t.insertBefore(drag,after?row.nextSibling:row);});
						renumber();})();
						</script>
					</td>
				</tr>
			</table>
			</div>
			<div class="wb-ui-footer-actions">
				<?php submit_button( null, 'primary', 'submit', false ); ?>
			</div>
		</form>
	</div>
	<?php
}
