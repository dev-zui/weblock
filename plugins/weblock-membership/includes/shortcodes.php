<?php
/**
 * Shortcodes: [weblock_login] [weblock_register] [weblock_mypage]
 * [weblock_member_only]…[/weblock_member_only]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_membership_messages() {
	return array(
		'errors'  => array(
			'nonce'             => __( '送信の有効期限が切れました。もう一度お試しください。', 'weblock-membership' ),
			'empty'             => __( 'すべての項目を入力してください。', 'weblock-membership' ),
			'username'          => __( 'そのユーザー名は使用できません。別の名前をお試しください。', 'weblock-membership' ),
			'email'             => __( 'そのメールアドレスは既に登録されています。', 'weblock-membership' ),
			'password'          => __( 'パスワードは8文字以上で入力してください。', 'weblock-membership' ),
			'password_mismatch' => __( '新しいパスワードが一致しません。', 'weblock-membership' ),
			'current_password'  => __( '現在のパスワードが正しくありません。', 'weblock-membership' ),
			'login_failed'      => __( 'ユーザー名またはパスワードが正しくありません。', 'weblock-membership' ),
			'pending'           => __( 'メール認証が完了していません。認証メールのリンクをクリックしてください。', 'weblock-membership' ),
			'verify_failed'     => __( '認証リンクが無効です。もう一度登録するか、お問い合わせください。', 'weblock-membership' ),
			'reset_failed'      => __( '再設定リンクが無効か、有効期限（1時間）が切れています。もう一度お試しください。', 'weblock-membership' ),
			'closed'            => __( '現在、会員登録を受け付けていません。', 'weblock-membership' ),
			'update_failed'     => __( '保存に失敗しました。入力内容を確認してください。', 'weblock-membership' ),
			'avatar_empty'      => __( '画像ファイルを選択してください。', 'weblock-membership' ),
			'avatar_size'       => __( '画像は2MB以下にしてください。', 'weblock-membership' ),
			'avatar_type'       => __( '画像ファイル（JPEG / PNG / GIF）を選択してください。', 'weblock-membership' ),
		),
		'notices' => array(
			'registered'    => __( '会員登録が完了しました。', 'weblock-membership' ),
			'verify_sent'   => __( '認証メールを送信しました。メール内のリンクをクリックして登録を完了してください。', 'weblock-membership' ),
			'verified'      => __( 'メール認証が完了しました。ログインしてください。', 'weblock-membership' ),
			'profile_saved' => __( 'プロフィールを保存しました。', 'weblock-membership' ),
			'reset_sent'    => __( 'パスワード再設定用のリンクをメールで送信しました。メールをご確認ください。', 'weblock-membership' ),
			'reset_done'    => __( 'パスワードを変更しました。新しいパスワードでログインしてください。', 'weblock-membership' ),
			'avatar_saved'  => __( 'アバターを変更しました。', 'weblock-membership' ),
		),
	);
}

function weblock_membership_flash_html() {
	$messages = weblock_membership_messages();
	$html     = '';
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display-only status codes.
	if ( isset( $_GET['wbm_error'] ) ) {
		$code = sanitize_key( wp_unslash( $_GET['wbm_error'] ) );
		if ( isset( $messages['errors'][ $code ] ) ) {
			$html .= '<p class="wbm-alert wbm-alert--error">' . esc_html( $messages['errors'][ $code ] ) . '</p>';
		}
	}
	if ( isset( $_GET['wbm_notice'] ) ) {
		$code = sanitize_key( wp_unslash( $_GET['wbm_notice'] ) );
		if ( isset( $messages['notices'][ $code ] ) ) {
			$html .= '<p class="wbm-alert wbm-alert--success">' . esc_html( $messages['notices'][ $code ] ) . '</p>';
		}
	}
	// phpcs:enable
	return $html;
}

function weblock_membership_password_field( $name, $label, $autocomplete, $minlength = false, $required = true ) {
	$id = 'wbm-' . $name;
	ob_start();
	?>
	<label class="wbm-field">
		<span><?php echo esc_html( $label ); ?></span>
		<span class="wbm-password">
			<input type="password" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"
				<?php echo $required ? 'required' : ''; ?> autocomplete="<?php echo esc_attr( $autocomplete ); ?>"
				<?php echo $minlength ? 'minlength="8"' : ''; ?>>
			<button type="button" class="wbm-password__toggle" data-wbm-toggle="<?php echo esc_attr( $id ); ?>"
				aria-label="<?php esc_attr_e( 'パスワードを表示', 'weblock-membership' ); ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></button>
		</span>
	</label>
	<?php
	return ob_get_clean();
}

/* -------------------------------------------------------------------------
 * [weblock_login]
 * ---------------------------------------------------------------------- */
function weblock_membership_login_shortcode() {
	if ( isset( $_GET['wbm_2fa'] ) && ! is_user_logged_in() ) { // phpcs:ignore
		$token = sanitize_text_field( wp_unslash( $_GET['wbm_2fa'] ) ); // phpcs:ignore
		ob_start();
		?>
		<div class="wbm-card">
			<h2 class="wbm-card__title"><?php esc_html_e( '確認コードの入力', 'weblock-membership' ); ?></h2>
			<?php echo weblock_membership_flash_html(); // phpcs:ignore ?>
			<p><?php esc_html_e( 'メールアドレス宛てに6桁の確認コードを送信しました。10分以内に入力してください。', 'weblock-membership' ); ?></p>
			<form method="post" class="wbm-form">
				<?php wp_nonce_field( 'wbm_login_2fa' ); ?>
				<input type="hidden" name="wbm_action" value="login_2fa">
				<input type="hidden" name="wbm_2fa_token" value="<?php echo esc_attr( $token ); ?>">
				<label class="wbm-field">
					<span><?php esc_html_e( '確認コード', 'weblock-membership' ); ?></span>
					<input type="text" name="wbm_2fa_code" required inputmode="numeric" autocomplete="one-time-code" maxlength="6" style="font-size:16px">
				</label>
				<button type="submit" class="wbm-btn wbm-btn--primary wbm-btn--block"><?php esc_html_e( 'ログインする', 'weblock-membership' ); ?></button>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}
	if ( is_user_logged_in() ) {
		return '<div class="wbm-card"><p>' . esc_html__( 'ログイン済みです。', 'weblock-membership' ) . '</p>'
			. '<p><a class="wbm-btn wbm-btn--primary" href="' . esc_url( weblock_membership_page_url( 'mypage' ) ) . '">'
			. esc_html__( 'マイページへ', 'weblock-membership' ) . '</a></p></div>';
	}
	ob_start();
	?>
	<div class="wbm-card">
		<h2 class="wbm-card__title"><?php esc_html_e( 'ログイン', 'weblock-membership' ); ?></h2>
		<?php echo weblock_membership_flash_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in builder. ?>
		<form method="post" class="wbm-form">
			<?php wp_nonce_field( 'wbm_login' ); ?>
			<input type="hidden" name="wbm_action" value="login">
			<?php if ( ! empty( $_GET['redirect_to'] ) ) : // phpcs:ignore ?><input type="hidden" name="redirect_to" value="<?php echo esc_url( wp_unslash( $_GET['redirect_to'] ) ); // phpcs:ignore ?>"><?php endif; ?>
			<label class="wbm-field">
				<span><?php esc_html_e( 'ユーザー名またはメールアドレス', 'weblock-membership' ); ?></span>
				<input type="text" name="wbm_login_id" required autocomplete="username">
			</label>
			<?php echo weblock_membership_password_field( 'wbm_login_pass', __( 'パスワード', 'weblock-membership' ), 'current-password' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<label class="wbm-check">
				<input type="checkbox" name="wbm_remember" value="1">
				<?php esc_html_e( 'ログイン状態を保持する', 'weblock-membership' ); ?>
			</label>
			<button type="submit" class="wbm-btn wbm-btn--primary wbm-btn--block"><?php esc_html_e( 'ログイン', 'weblock-membership' ); ?></button>
		</form>
		<p class="wbm-links">
			<a href="<?php echo esc_url( weblock_membership_password_reset_url() ); ?>"><?php esc_html_e( 'パスワードをお忘れですか？', 'weblock-membership' ); ?></a><br>
			<?php esc_html_e( 'アカウントをお持ちでない方は', 'weblock-membership' ); ?>
			<a href="<?php echo esc_url( weblock_membership_page_url( 'register' ) ); ?>"><?php esc_html_e( '会員登録（無料）', 'weblock-membership' ); ?></a>
		</p>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'weblock_login', 'weblock_membership_login_shortcode' );

/* -------------------------------------------------------------------------
 * [weblock_register]
 * ---------------------------------------------------------------------- */
function weblock_membership_register_shortcode() {
	if ( is_user_logged_in() ) {
		return '<div class="wbm-card"><p>' . esc_html__( 'ログイン済みです。', 'weblock-membership' ) . '</p>'
			. '<p><a class="wbm-btn wbm-btn--primary" href="' . esc_url( weblock_membership_page_url( 'mypage' ) ) . '">'
			. esc_html__( 'マイページへ', 'weblock-membership' ) . '</a></p></div>';
	}
	ob_start();
	?>
	<div class="wbm-card">
		<h2 class="wbm-card__title"><?php esc_html_e( '会員登録', 'weblock-membership' ); ?></h2>
		<?php echo weblock_membership_flash_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( ! weblock_membership_setting( 'registration_open' ) ) : ?>
			<p class="wbm-alert wbm-alert--error"><?php esc_html_e( '現在、会員登録を受け付けていません。', 'weblock-membership' ); ?></p>
		<?php else : ?>
			<p class="wbm-card__lead"><?php esc_html_e( '登録は無料です。', 'weblock-membership' ); ?></p>
			<form method="post" class="wbm-form">
				<?php wp_nonce_field( 'wbm_register' ); ?>
				<input type="hidden" name="wbm_action" value="register">
				<label class="wbm-field">
					<span><?php esc_html_e( 'ユーザー名', 'weblock-membership' ); ?></span>
					<input type="text" name="wbm_username" required autocomplete="username">
				</label>
				<label class="wbm-field">
					<span><?php esc_html_e( 'メールアドレス', 'weblock-membership' ); ?></span>
					<input type="email" name="wbm_email" required autocomplete="email">
				</label>
				<?php echo weblock_membership_password_field( 'wbm_password', __( 'パスワード（8文字以上）', 'weblock-membership' ), 'new-password', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<button type="submit" class="wbm-btn wbm-btn--primary wbm-btn--block"><?php esc_html_e( '登録する', 'weblock-membership' ); ?></button>
			</form>
		<?php endif; ?>
		<p class="wbm-links">
			<?php esc_html_e( '既にアカウントをお持ちの方は', 'weblock-membership' ); ?>
			<a href="<?php echo esc_url( weblock_membership_page_url( 'login' ) ); ?>"><?php esc_html_e( 'ログイン', 'weblock-membership' ); ?></a>
		</p>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'weblock_register', 'weblock_membership_register_shortcode' );

/* -------------------------------------------------------------------------
 * [weblock_mypage]
 * ---------------------------------------------------------------------- */
function weblock_membership_forum_active() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	return is_plugin_active( 'weblock-forum/weblock-forum.php' );
}

function weblock_membership_mypage_shortcode() {
	if ( ! is_user_logged_in() ) {
		ob_start();
		?>
		<div class="wbm-card">
			<h2 class="wbm-card__title"><?php esc_html_e( 'マイページ', 'weblock-membership' ); ?></h2>
			<p><?php esc_html_e( 'マイページを見るにはログインが必要です。', 'weblock-membership' ); ?></p>
			<p><a class="wbm-btn wbm-btn--primary" href="<?php echo esc_url( weblock_membership_page_url( 'login' ) ); ?>"><?php esc_html_e( 'ログイン', 'weblock-membership' ); ?></a></p>
		</div>
		<?php
		return ob_get_clean();
	}

	$user   = wp_get_current_user();
	$fields = function_exists( 'wbm_mypage_fields' ) ? wbm_mypage_fields() : array();
	$show   = function ( $key ) use ( $fields ) {
		return ! isset( $fields[ $key ] ) || ! empty( $fields[ $key ]['show'] );
	};
	$order = function ( $key ) use ( $fields ) {
		return isset( $fields[ $key ] ) ? (int) $fields[ $key ]['order'] : 99;
	};
	ob_start();
	?>
	<div class="wbm-mypage" style="display:flex;flex-direction:column">
		<?php echo weblock_membership_flash_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( $show( 'profile_header' ) ) : ?><div class="wbm-profile" style="order:<?php echo esc_attr( $order( 'profile_header' ) ); ?>">
			<?php echo get_avatar( $user->ID, 96, '', '', array( 'class' => 'wbm-profile__avatar' ) ); ?>
			<div>
				<p class="wbm-profile__name"><?php echo esc_html( $user->display_name ); ?><?php echo weblock_membership_official_badge( $user->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<p class="wbm-profile__meta">
					<?php echo esc_html( $user->user_email ); ?><br>
					<?php
					printf(
						/* translators: %s: registration date */
						esc_html__( '登録日: %s', 'weblock-membership' ),
						esc_html( date_i18n( get_option( 'date_format' ), strtotime( $user->user_registered ) ) )
					);
					?>
				</p>
			</div>
		</div>

		<?php endif; ?>
		<?php if ( $show( 'forum' ) && weblock_membership_forum_active() ) : ?>
			<div class="wbm-menu" style="order:<?php echo esc_attr( $order( 'forum' ) ); ?>">
				<a class="wbm-menu__item" href="<?php echo esc_url( home_url( '/forum/' ) ); ?>">
					<strong><?php esc_html_e( 'フォーラム', 'weblock-membership' ); ?></strong>
					<span><?php esc_html_e( '不具合の報告、使い方の質問、要望を投稿できます。', 'weblock-membership' ); ?></span>
				</a>
				<a class="wbm-menu__item" href="<?php echo esc_url( home_url( '/forum/my/' ) ); ?>">
					<strong><?php esc_html_e( '自分の投稿', 'weblock-membership' ); ?></strong>
					<span><?php esc_html_e( 'フォーラムへ投稿したトピックと返信の一覧です。', 'weblock-membership' ); ?></span>
				</a>
			</div>
		<?php endif; ?>

		<div class="wbm-card wbm-card--wide" style="order:<?php echo esc_attr( min( $order( 'avatar' ), $order( 'display_name' ), $order( 'email' ), $order( 'password' ), $order( 'registered' ), $order( 'two_factor' ), $order( 'newsletter' ) ) ); ?>">
			<h3 class="wbm-card__title wbm-card__title--left"><?php esc_html_e( 'プロフィール', 'weblock-membership' ); ?></h3>
			<div class="wbm-rows" style="display:flex;flex-direction:column">
				<?php if ( $show( 'avatar' ) ) : ?>
				<div class="wbm-row" style="order:<?php echo esc_attr( $order( 'avatar' ) ); ?>">
					<span class="wbm-row__label"><?php esc_html_e( 'アイコン', 'weblock-membership' ); ?></span>
					<span class="wbm-row__value"><?php echo get_avatar( $user->ID, 48, '', '', array( 'class' => 'wbm-row__avatar' ) ); ?></span>
					<button type="button" class="wbm-edit-btn" data-wbm-edit="wbm-edit-avatar" aria-label="<?php esc_attr_e( 'アイコンを変更', 'weblock-membership' ); ?>" aria-expanded="false"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.8 2.8 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg></button>
				</div>
				<div class="wbm-edit-panel" id="wbm-edit-avatar" hidden style="order:<?php echo esc_attr( $order( 'avatar' ) ); ?>">
					<form method="post" enctype="multipart/form-data" class="wbm-form">
						<?php wp_nonce_field( 'wbm_avatar' ); ?>
						<input type="hidden" name="wbm_action" value="avatar">
						<label class="wbm-field">
							<span><?php esc_html_e( '画像ファイル（JPEG / PNG / GIF、2MB以下）', 'weblock-membership' ); ?></span>
							<input type="file" name="wbm_avatar" accept="image/jpeg,image/png,image/gif" required>
						</label>
						<div class="wbm-edit-actions">
							<button type="submit" class="wbm-btn wbm-btn--primary"><?php esc_html_e( '保存する', 'weblock-membership' ); ?></button>
							<button type="button" class="wbm-btn wbm-btn--ghost" data-wbm-cancel><?php esc_html_e( 'キャンセル', 'weblock-membership' ); ?></button>
						</div>
					</form>
				</div>
				<?php endif; ?>
				<?php if ( $show( 'display_name' ) ) : ?>
				<div class="wbm-row" style="order:<?php echo esc_attr( $order( 'display_name' ) ); ?>">
					<span class="wbm-row__label"><?php esc_html_e( '表示名', 'weblock-membership' ); ?></span>
					<span class="wbm-row__value"><?php echo esc_html( $user->display_name ); ?><?php echo weblock_membership_official_badge( $user->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<button type="button" class="wbm-edit-btn" data-wbm-edit="wbm-edit-name" aria-label="<?php esc_attr_e( '表示名を変更', 'weblock-membership' ); ?>" aria-expanded="false"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.8 2.8 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg></button>
				</div>
				<div class="wbm-edit-panel" id="wbm-edit-name" hidden style="order:<?php echo esc_attr( $order( 'display_name' ) ); ?>">
					<form method="post" class="wbm-form">
						<?php wp_nonce_field( 'wbm_profile' ); ?>
						<input type="hidden" name="wbm_action" value="profile">
						<label class="wbm-field">
							<span><?php esc_html_e( '表示名', 'weblock-membership' ); ?></span>
							<input type="text" name="wbm_display_name" value="<?php echo esc_attr( $user->display_name ); ?>" autocomplete="nickname" required>
						</label>
						<div class="wbm-edit-actions">
							<button type="submit" class="wbm-btn wbm-btn--primary"><?php esc_html_e( '保存する', 'weblock-membership' ); ?></button>
							<button type="button" class="wbm-btn wbm-btn--ghost" data-wbm-cancel><?php esc_html_e( 'キャンセル', 'weblock-membership' ); ?></button>
						</div>
					</form>
				</div>
				<?php endif; ?>
				<?php if ( $show( 'email' ) ) : ?>
				<div class="wbm-row" style="order:<?php echo esc_attr( $order( 'email' ) ); ?>">
					<span class="wbm-row__label"><?php esc_html_e( 'メールアドレス', 'weblock-membership' ); ?></span>
					<span class="wbm-row__value"><?php echo esc_html( $user->user_email ); ?></span>
					<button type="button" class="wbm-edit-btn" data-wbm-edit="wbm-edit-email" aria-label="<?php esc_attr_e( 'メールアドレスを変更', 'weblock-membership' ); ?>" aria-expanded="false"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.8 2.8 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg></button>
				</div>
				<div class="wbm-edit-panel" id="wbm-edit-email" hidden style="order:<?php echo esc_attr( $order( 'email' ) ); ?>">
					<form method="post" class="wbm-form">
						<?php wp_nonce_field( 'wbm_profile' ); ?>
						<input type="hidden" name="wbm_action" value="profile">
						<label class="wbm-field">
							<span><?php esc_html_e( 'メールアドレス', 'weblock-membership' ); ?></span>
							<input type="email" name="wbm_email" value="<?php echo esc_attr( $user->user_email ); ?>" autocomplete="email" required>
						</label>
						<?php echo weblock_membership_password_field( 'wbm_current_pass', __( '現在のパスワード（必須）', 'weblock-membership' ), 'current-password', true, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<div class="wbm-edit-actions">
							<button type="submit" class="wbm-btn wbm-btn--primary"><?php esc_html_e( '保存する', 'weblock-membership' ); ?></button>
							<button type="button" class="wbm-btn wbm-btn--ghost" data-wbm-cancel><?php esc_html_e( 'キャンセル', 'weblock-membership' ); ?></button>
						</div>
					</form>
				</div>
				<?php endif; ?>
				<?php if ( $show( 'password' ) ) : ?>
				<div class="wbm-row" style="order:<?php echo esc_attr( $order( 'password' ) ); ?>">
					<span class="wbm-row__label"><?php esc_html_e( 'パスワード', 'weblock-membership' ); ?></span>
					<span class="wbm-row__value">••••••••</span>
					<button type="button" class="wbm-edit-btn" data-wbm-edit="wbm-edit-password" aria-label="<?php esc_attr_e( 'パスワードを変更', 'weblock-membership' ); ?>" aria-expanded="false"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.8 2.8 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg></button>
				</div>
				<div class="wbm-edit-panel" id="wbm-edit-password" hidden style="order:<?php echo esc_attr( $order( 'password' ) ); ?>">
					<form method="post" class="wbm-form">
						<?php wp_nonce_field( 'wbm_profile' ); ?>
						<input type="hidden" name="wbm_action" value="profile">
						<?php echo weblock_membership_password_field( 'wbm_current_pass', __( '現在のパスワード（必須）', 'weblock-membership' ), 'current-password', true, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php echo weblock_membership_password_field( 'wbm_new_pass', __( '新しいパスワード（8文字以上）', 'weblock-membership' ), 'new-password', true, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php echo weblock_membership_password_field( 'wbm_new_pass2', __( '新しいパスワード（確認）', 'weblock-membership' ), 'new-password', true, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<div class="wbm-edit-actions">
							<button type="submit" class="wbm-btn wbm-btn--primary"><?php esc_html_e( '保存する', 'weblock-membership' ); ?></button>
							<button type="button" class="wbm-btn wbm-btn--ghost" data-wbm-cancel><?php esc_html_e( 'キャンセル', 'weblock-membership' ); ?></button>
						</div>
					</form>
				</div>
				<?php endif; ?>
				<?php if ( $show( 'registered' ) ) : ?>
				<div class="wbm-row" style="order:<?php echo esc_attr( $order( 'registered' ) ); ?>">
					<span class="wbm-row__label"><?php esc_html_e( '登録日', 'weblock-membership' ); ?></span>
					<span class="wbm-row__value"><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $user->user_registered ) ) ); ?></span>
					<span class="wbm-edit-btn wbm-edit-btn--none" aria-hidden="true"></span>
				</div>
				<?php endif; ?>
				<?php if ( $show( 'two_factor' ) ) : ?>
				<div class="wbm-row" style="order:<?php echo esc_attr( $order( 'two_factor' ) ); ?>">
					<span class="wbm-row__label"><?php esc_html_e( '2段階認証', 'weblock-membership' ); ?></span>
					<span class="wbm-row__value"><?php echo weblock_membership_setting( 'force_2fa' ) ? esc_html__( '必須', 'weblock-membership' ) : ''; ?></span>
					<form method="post" style="margin:0">
						<?php wp_nonce_field( 'wbm_two_factor' ); ?>
						<input type="hidden" name="wbm_action" value="two_factor">
						<input type="hidden" name="wbm_2fa_enabled" value="<?php echo get_user_meta( $user->ID, '_wbm_2fa_enabled', true ) ? '0' : '1'; ?>">
						<button type="submit" class="wbm-switch<?php echo wbm_2fa_required( $user->ID ) ? ' is-on' : ''; ?>" role="switch" aria-checked="<?php echo wbm_2fa_required( $user->ID ) ? 'true' : 'false'; ?>" aria-label="2段階認証" <?php disabled( (bool) weblock_membership_setting( 'force_2fa' ) ); ?>><span class="wbm-switch__knob"></span></button>
					</form>
				</div>
				<?php endif; ?>
				<?php if ( $show( 'newsletter' ) ) : ?>
				<div class="wbm-row" style="order:<?php echo esc_attr( $order( 'newsletter' ) ); ?>">
					<span class="wbm-row__label"><?php echo esc_html( weblock_membership_setting( 'newsletter_label' ) ?: 'メルマガ' ); ?></span>
					<span class="wbm-row__value"></span>
					<form method="post" style="margin:0">
						<?php wp_nonce_field( 'wbm_newsletter' ); ?>
						<input type="hidden" name="wbm_action" value="newsletter">
						<input type="hidden" name="wbm_newsletter" value="<?php echo '0' === (string) get_user_meta( $user->ID, '_wbm_newsletter', true ) ? '1' : '0'; ?>">
						<button type="submit" class="wbm-switch<?php echo '0' === (string) get_user_meta( $user->ID, '_wbm_newsletter', true ) ? '' : ' is-on'; ?>" role="switch" aria-checked="<?php echo '0' === (string) get_user_meta( $user->ID, '_wbm_newsletter', true ) ? 'false' : 'true'; ?>" aria-label="<?php echo esc_attr( weblock_membership_setting( 'newsletter_label' ) ?: 'メルマガ' ); ?>"><span class="wbm-switch__knob"></span></button>
					</form>
				</div>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( $show( 'logout' ) ) : ?>
		<p class="wbm-logout" style="order:<?php echo esc_attr( $order( 'logout' ) ); ?>">
			<a class="wbm-btn wbm-btn--ghost" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'ログアウト', 'weblock-membership' ); ?></a>
		</p>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'weblock_mypage', 'weblock_membership_mypage_shortcode' );

/* -------------------------------------------------------------------------
 * [weblock_member_only]…[/weblock_member_only]
 * ---------------------------------------------------------------------- */
function weblock_membership_member_only_shortcode( $atts, $content = '' ) {
	if ( is_user_logged_in() ) {
		return do_shortcode( $content );
	}
	ob_start();
	?>
	<div class="wbm-card wbm-member-only">
		<p><?php esc_html_e( 'このコンテンツは会員限定です。ログインすると表示されます。', 'weblock-membership' ); ?></p>
		<p>
			<a class="wbm-btn wbm-btn--primary" href="<?php echo esc_url( weblock_membership_page_url( 'login' ) ); ?>"><?php esc_html_e( 'ログイン', 'weblock-membership' ); ?></a>
			<a class="wbm-btn wbm-btn--ghost" href="<?php echo esc_url( weblock_membership_page_url( 'register' ) ); ?>"><?php esc_html_e( '会員登録（無料）', 'weblock-membership' ); ?></a>
		</p>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'weblock_member_only', 'weblock_membership_member_only_shortcode' );
