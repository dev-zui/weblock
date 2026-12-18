<?php
/** Password reset: [weblock_password_reset] request form + emailed link. */

if (! defined( 'ABSPATH')) {
exit;
}

function weblock_membership_password_reset_url() {
$path = (string) weblock_membership_setting( 'password_reset_url');
if ( '' === $path) {
$path = '/password-reset/';
}
return 0 === strpos( $path, 'http')? $path: home_url( $path);
}

function weblock_membership_password_reset_shortcode() {
ob_start();
$token = isset( $_GET['wbm_reset'])? sanitize_text_field( wp_unslash( $_GET['wbm_reset'])): ''; // phpcs:ignore
$uid = isset( $_GET['uid'])? absint( $_GET['uid']): 0; // phpcs:ignore
?>
<div class="wbm-card">
<h2 class="wbm-card__title"><?php esc_html_e( 'パスワード再設定', 'weblock-membership');?></h2>
<?php echo weblock_membership_flash_html(); // phpcs:ignore?>
<?php if ( $token && $uid):?>
<p><?php esc_html_e( '新しいパスワードを入力してください。', 'weblock-membership');?></p>
<form method="post" class="wbm-form">
<?php wp_nonce_field( 'wbm_password_reset_confirm');?>
<input type="hidden" name="wbm_action" value="password_reset_confirm">
<input type="hidden" name="wbm_reset" value="<?php echo esc_attr( $token);?>">
<input type="hidden" name="uid" value="<?php echo esc_attr( $uid);?>">
<?php echo weblock_membership_password_field( 'wbm_new_pass', __( '新しいパスワード（8文字以上）', 'weblock-membership'), 'new-password', true); // phpcs:ignore?>
<?php echo weblock_membership_password_field( 'wbm_new_pass2', __( '新しいパスワード（確認）', 'weblock-membership'), 'new-password', true); // phpcs:ignore?>
<button type="submit" class="wbm-btn wbm-btn--primary wbm-btn--block"><?php esc_html_e( 'パスワードを変更する', 'weblock-membership');?></button>
</form>
<?php else:?>
<p><?php esc_html_e( '登録したメールアドレスを入力してください。パスワード再設定用のリンクをメールでお送りします。', 'weblock-membership');?></p>
<form method="post" class="wbm-form">
<?php wp_nonce_field( 'wbm_password_reset_request');?>
<input type="hidden" name="wbm_action" value="password_reset_request">
<label class="wbm-field">
<span><?php esc_html_e( 'メールアドレス', 'weblock-membership');?></span>
<input type="email" name="wbm_reset_email" required autocomplete="email" style="font-size:16px">
</label>
<button type="submit" class="wbm-btn wbm-btn--primary wbm-btn--block"><?php esc_html_e( '再設定リンクを送信する', 'weblock-membership');?></button>
</form>
<?php endif;?>
<p class="wbm-links"><a href="<?php echo esc_url( weblock_membership_page_url( 'login'));?>"><?php esc_html_e( 'ログインに戻る', 'weblock-membership');?></a></p>
</div>
<?php
return ob_get_clean();
}
add_shortcode( 'weblock_password_reset', 'weblock_membership_password_reset_shortcode');

function weblock_membership_handle_password_reset_request() {
$email = isset( $_POST['wbm_reset_email'])? sanitize_email( wp_unslash( $_POST['wbm_reset_email'])): '';
$user = $email? get_user_by( 'email', $email): false;
if ( $user) {
// Throttle: one mail per account per 5 minutes, 5 requests per IP per hour.
// Skipped requests get the same response, so nothing leaks and a valid
// link already sent is not invalidated by repeat submissions.
$last = (int) get_user_meta( $user->ID, '_wbm_reset_last_request', true);
$ip = isset( $_SERVER['REMOTE_ADDR'])? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'])): '';
$ip_key = 'wbm_reset_ip_'. hash( 'sha256', $ip);
$ip_count = (int) get_transient( $ip_key);
if ( time() - $last >= 5 * MINUTE_IN_SECONDS && $ip_count < 5) {
update_user_meta( $user->ID, '_wbm_reset_last_request', time());
set_transient( $ip_key, $ip_count + 1, HOUR_IN_SECONDS);
$token = wp_generate_password( 32, false);
update_user_meta( $user->ID, '_wbm_reset_hash', hash( 'sha256', $token));
update_user_meta( $user->ID, '_wbm_reset_expires', time() + HOUR_IN_SECONDS);
$url = add_query_arg(
array( 'wbm_reset' => $token, 'uid' => $user->ID),
weblock_membership_password_reset_url()
);
$site = get_bloginfo( 'name');
wp_mail(
$user->user_email,
sprintf( 'パスワード再設定のご案内', $site),
"パスワード再設定のリクエストを受け付けました。\n\n下記リンクを開いて、新しいパスワードを設定してください（有効期限: 1時間）。\n\n". $url. "\n\n心当たりがない場合は、このメールを破棄してください。\n\n". $site
);
}
}
// Same response whether or not the address exists.
weblock_membership_redirect( weblock_membership_current_url(), array( 'wbm_notice' => 'reset_sent'));
}

function weblock_membership_handle_password_reset_confirm() {
$token = isset( $_POST['wbm_reset'])? sanitize_text_field( wp_unslash( $_POST['wbm_reset'])): '';
$uid = isset( $_POST['uid'])? absint( $_POST['uid']): 0;
$pass = isset( $_POST['wbm_new_pass'])? (string) wp_unslash( $_POST['wbm_new_pass']): '';
$pass2 = isset( $_POST['wbm_new_pass2'])? (string) wp_unslash( $_POST['wbm_new_pass2']): '';
$back = add_query_arg( array( 'wbm_reset' => $token, 'uid' => $uid), weblock_membership_current_url());

$hash = (string) get_user_meta( $uid, '_wbm_reset_hash', true);
$expires = (int) get_user_meta( $uid, '_wbm_reset_expires', true);
if (! $uid ||! $hash ||! hash_equals( $hash, hash( 'sha256', $token)) || $expires < time()) {
weblock_membership_redirect( weblock_membership_password_reset_url(), array( 'wbm_error' => 'reset_failed'));
}
if ( strlen( $pass) < 8) {
weblock_membership_redirect( $back, array( 'wbm_error' => 'password'));
}
if ( $pass!== $pass2) {
weblock_membership_redirect( $back, array( 'wbm_error' => 'password_mismatch'));
}
wp_set_password( $pass, $uid);
delete_user_meta( $uid, '_wbm_reset_hash');
delete_user_meta( $uid, '_wbm_reset_expires');
weblock_membership_redirect( weblock_membership_page_url( 'login'), array( 'wbm_notice' => 'reset_done'));
}
