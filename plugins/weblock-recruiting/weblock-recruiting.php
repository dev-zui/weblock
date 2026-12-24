<?php
/**
* Plugin Name: WeBlock Recruiting
* Description: ハローワーク求人票に準拠した項目で求人ページを作成し、検索・応募受付・応募管理・JobPosting構造化データまで対応する完全無料プラグイン。
* Version: 0.0.4
* Author: WeBlock
* Author URI: https://weblock.works/
* Plugin URI: https://weblock.works/products/recruiting/
* Update URI: https://weblock.works
* License: GPL-2.0-or-later
* Text Domain: weblock-recruiting
*/

if (! defined( 'ABSPATH')) {
exit;
}
define( 'WEBLOCK_RECRUITING_VERSION', '0.0.4');
define( 'WEBLOCK_RECRUITING_URL', plugin_dir_url( __FILE__));
require_once plugin_dir_path( __FILE__). 'includes/weblock-update-checker.php';
weblock_recruiting_update_checker_init( 'recruiting', __FILE__, WEBLOCK_RECRUITING_VERSION, 'WeBlock Recruiting');

/* ---------- Job fields (HelloWork style) ---------- */
function wbr_fields() {
return array(
'company' => array( '会社名', 'text'),
'job_type' => array( '職種', 'text'),
'employment' => array( '雇用形態', 'select', array( '正社員', '契約社員', 'パート・アルバイト', '派遣社員', '業務委託', 'インターン')),
'description' => array( '仕事内容', 'textarea'),
'workplace' => array( '就業場所', 'text'),
'address_region' => array( '都道府県', 'text'),
'address_locality' => array( '市区町村', 'text'),
'postal_code' => array( '郵便番号', 'text'),
'access' => array( '交通アクセス', 'text'),
'salary_type' => array( '給与形態', 'select', array( '月給', '年俸', '時給', '日給')),
'salary_min' => array( '給与（下限・円）', 'number'),
'salary_max' => array( '給与（上限・円）', 'number'),
'salary_note' => array( '給与備考（手当・固定残業代など）', 'textarea'),
'bonus' => array( '賞与', 'text'),
'raise' => array( '昇給', 'text'),
'hours' => array( '就業時間', 'text'),
'break_time' => array( '休憩時間', 'text'),
'overtime' => array( '時間外労働', 'text'),
'holidays' => array( '休日', 'textarea'),
'annual_holidays' => array( '年間休日数', 'number'),
'vacation' => array( '休暇制度', 'textarea'),
'insurance' => array( '加入保険', 'text'),
'benefits' => array( '福利厚生', 'textarea'),
'education' => array( '学歴', 'text'),
'experience' => array( '必要な経験等', 'textarea'),
'license' => array( '必要な免許・資格', 'textarea'),
'age_limit' => array( '年齢制限', 'text'),
'headcount' => array( '採用人数', 'number'),
'selection' => array( '選考方法', 'text'),
'documents' => array( '応募書類等', 'text'),
'valid_through' => array( '募集期限', 'date'),
'remote' => array( 'リモートワーク', 'select', array( '不可', '一部可', 'フルリモート可')),
'apply_email' => array( '応募通知メールアドレス', 'text'),
);
}

function wbr_settings() {
return wp_parse_args( (array) get_option( 'wbr_settings', array()), array(
'archive_slug' => 'jobs',
'schema_enabled' => 1,
'org_name' => get_bloginfo( 'name'),
'org_url' => home_url( '/'),
'org_logo' => '',
'notify_email' => get_option( 'admin_email'),
'accent' => '#c80100',
));
}

add_action( 'init', function () {
$s = wbr_settings();
register_post_type( 'wb_job', array(
'labels' => array( 'name' => '求人', 'singular_name' => '求人', 'add_new_item' => '求人を追加', 'edit_item' => '求人を編集'),
'public' => true,
'has_archive' => $s['archive_slug']?: 'jobs',
'rewrite' => array( 'slug' => $s['archive_slug']?: 'jobs'),
'menu_icon' => 'dashicons-businessman',
'supports' => array( 'title', 'thumbnail'),
));
register_post_type( 'wb_application', array(
'labels' => array( 'name' => '応募', 'singular_name' => '応募'),
'public' => false,
'show_ui' => true,
'show_in_menu' => 'edit.php?post_type=wb_job',
'supports' => array( 'title'),
));
});
register_activation_hook( __FILE__, function () {
flush_rewrite_rules();
});

/* ---------- Admin UI (shared WeBlock design) ---------- */

/**
 * Enqueue the shared admin UI styles on this plugin's screens only:
 * job/application lists and editors, plus the settings page.
 *
 * @param string $hook Current admin page hook.
 */
function wbr_admin_assets( $hook) {
$screen = function_exists( 'get_current_screen') ? get_current_screen() : null;
$screen_id = $screen ? $screen->id : '';
$post_type = $screen ? $screen->post_type : '';
$is_ours = false !== strpos( (string) $hook, 'wbr-settings')
|| in_array( $screen_id, array( 'edit-wb_job', 'edit-wb_application'), true)
|| in_array( $post_type, array( 'wb_job', 'wb_application'), true);
if (! $is_ours) {
return;
}
wp_enqueue_style(
'weblock-admin-ui',
WEBLOCK_RECRUITING_URL. 'assets/admin-ui.css',
array(),
WEBLOCK_RECRUITING_VERSION
);
wp_enqueue_style(
'weblock-recruiting-admin',
WEBLOCK_RECRUITING_URL. 'assets/admin.css',
array( 'weblock-admin-ui'),
WEBLOCK_RECRUITING_VERSION
);
}
add_action( 'admin_enqueue_scripts', 'wbr_admin_assets');

/**
 * Shared admin header: brand bar with navigation + optional page title.
 * Mirrors weblock_cf_admin_header() in WeBlock Custom Field.
 *
 * @param string $active      Active nav key: jobs|applications|settings|''.
 * @param string $title       Page title; empty to show the brand bar only
 *                            (list screens keep the core heading).
 * @param string $description Optional description under the title.
 * @param array  $action      Optional action button: label, url, primary.
 */
function wbr_admin_header( $active, $title = '', $description = '', $action = array()) {
$nav = array(
'jobs' => array( '求人管理', 'edit.php?post_type=wb_job'),
'applications' => array( '応募管理', 'edit.php?post_type=wb_application'),
'settings' => array( '設定・構造化データ', 'admin.php?page=wbr-settings'),
);
?>
<div class="wb-ui-header">
<div class="wb-ui-topbar">
<div class="wb-ui-brand">
<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_RECRUITING_URL. 'assets/weblock-logo.png?v=' . WEBLOCK_RECRUITING_VERSION);?>" alt="WeBlock">
<span class="wb-ui-brand__sep"></span>
<span class="wb-ui-brand__name">WeBlock Recruiting</span>
<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_RECRUITING_VERSION);?></span>
</div>
<nav class="wb-ui-nav" aria-label="WeBlock Recruiting">
<?php foreach ( $nav as $key => $item) :?>
<a class="wb-ui-nav__link<?php echo $key === $active ? ' is-active' : '';?>" href="<?php echo esc_url( admin_url( $item[1]));?>"<?php echo $key === $active ? ' aria-current="page"' : '';?>><?php echo esc_html( $item[0]);?></a>
<?php endforeach;?>
</nav>
</div>
<?php if ( $title) :?>
<div class="wb-ui-header__row">
<div class="wb-ui-header__main">
<h1><?php echo esc_html( $title);?></h1>
<?php if ( $description) :?>
<p class="wb-ui-header__desc"><?php echo esc_html( $description);?></p>
<?php endif;?>
</div>
<?php if (! empty( $action['label']) &&! empty( $action['url'])) :?>
<div class="wb-ui-header__actions">
<a href="<?php echo esc_url( $action['url']);?>" class="wb-ui-btn<?php echo! empty( $action['primary']) ? ' wb-ui-btn--primary' : '';?>"><?php echo esc_html( $action['label']);?></a>
</div>
<?php endif;?>
</div>
<?php endif;?>
</div>
<?php
}

/**
 * Brand bar on the core job/application list screens, which this plugin
 * does not render itself. The settings page prints its own full header.
 */
add_action( 'all_admin_notices', function () {
$screen = function_exists( 'get_current_screen') ? get_current_screen() : null;
if (! $screen ||! in_array( $screen->id, array( 'edit-wb_job', 'edit-wb_application'), true)) {
return;
}
echo '<div class="wb-ui wbr-list-header">';
wbr_admin_header( 'edit-wb_job' === $screen->id ? 'jobs' : 'applications');
echo '</div>';
});

/* ---------- Meta box ---------- */
add_action( 'add_meta_boxes', function () {
add_meta_box( 'wbr_fields', '求人票（ハローワーク準拠項目）', 'wbr_meta_box', 'wb_job', 'normal', 'high');
add_meta_box( 'wbr_application', '応募内容', 'wbr_application_box', 'wb_application', 'normal', 'high');
});

function wbr_meta_box( $post) {
wp_nonce_field( 'wbr_save', 'wbr_nonce');
echo '<div class="wb-ui wbr-metabox">';
echo '<table class="form-table">';
foreach ( wbr_fields() as $key => $def) {
$value = get_post_meta( $post->ID, '_wbr_'. $key, true);
echo '<tr><th>'. esc_html( $def[0]). '</th><td>';
if ( 'textarea' === $def[1]) {
echo '<textarea name="wbr['. esc_attr( $key). ']" rows="3" class="large-text" style="font-size:16px">'. esc_textarea( $value). '</textarea>';
} elseif ( 'select' === $def[1]) {
echo '<select name="wbr['. esc_attr( $key). ']" style="font-size:16px">';
foreach ( $def[2] as $opt) {
echo '<option '. selected( $value, $opt, false). '>'. esc_html( $opt). '</option>';
}
echo '</select>';
} else {
echo '<input type="'. esc_attr( $def[1]). '" name="wbr['. esc_attr( $key). ']" value="'. esc_attr( $value). '" class="regular-text" style="font-size:16px">';
}
echo '</td></tr>';
}
echo '</table>';
echo '<p class="description">タイトルは求人タイトル（例：営業スタッフ）として表示されます。構造化データ（JobPosting）はこの項目から自動生成されます。</p>';
echo '</div>';
}

function wbr_application_box( $post) {
$meta = (array) get_post_meta( $post->ID, '_wbr_application', true);
echo '<div class="wb-ui wbr-metabox">';
echo '<table class="form-table">';
foreach ( array( 'job' => '応募求人', 'name' => '氏名', 'kana' => 'フリガナ', 'email' => 'メールアドレス', 'phone' => '電話番号', 'birth' => '生年月日', 'message' => '自己PR・質問') as $k => $label) {
echo '<tr><th>'. esc_html( $label). '</th><td>'. nl2br( esc_html( $meta[ $k]?? '')). '</td></tr>';
}
echo '</table>';
echo '</div>';
}

add_action( 'save_post_wb_job', function ( $post_id) {
if (! isset( $_POST['wbr_nonce']) ||! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wbr_nonce'])), 'wbr_save')) { // phpcs:ignore
return;
}
if ( defined( 'DOING_AUTOSAVE') && DOING_AUTOSAVE) {
return;
}
$in = isset( $_POST['wbr'])? (array) wp_unslash( $_POST['wbr']): array(); // phpcs:ignore
foreach ( wbr_fields() as $key => $def) {
$value = 'textarea' === $def[1]? sanitize_textarea_field( $in[ $key]?? ''): sanitize_text_field( $in[ $key]?? '');
update_post_meta( $post_id, '_wbr_'. $key, $value);
}
});

/* ---------- Settings page ---------- */
add_action( 'admin_menu', function () {
add_submenu_page( 'edit.php?post_type=wb_job', '求人設定・構造化データ', '設定・構造化データ', 'manage_options', 'wbr-settings', 'wbr_settings_page');
});
add_action( 'admin_init', function () {
register_setting( 'wbr', 'wbr_settings', function ( $in) {
return array(
'archive_slug' => sanitize_title( $in['archive_slug']?? 'jobs')?: 'jobs',
'schema_enabled' => empty( $in['schema_enabled'])? 0: 1,
'org_name' => sanitize_text_field( $in['org_name']?? ''),
'org_url' => esc_url_raw( $in['org_url']?? ''),
'org_logo' => esc_url_raw( $in['org_logo']?? ''),
'notify_email' => sanitize_email( $in['notify_email']?? ''),
'accent' => sanitize_hex_color( $in['accent']?? '')?: '#c80100',
);
});
});

function wbr_settings_page() {
$s = wbr_settings();
?>
<div class="wrap wb-ui">
<?php wbr_admin_header( 'settings', '求人設定・構造化データ', '求人一覧のURLや応募通知、JobPosting構造化データ（Googleしごと検索対応）の設定です。');?>
<form method="post" action="options.php">
<?php settings_fields( 'wbr');?>
<div class="wb-ui-card">
<table class="form-table">
<tr><th>求人一覧URL</th><td><?php echo esc_html( home_url( '/'));?><input type="text" class="wbr-slug-input" name="wbr_settings[archive_slug]" value="<?php echo esc_attr( $s['archive_slug']);?>">/ <span class="description">変更後は「設定＞パーマリンク」で保存してください</span></td></tr>
<tr><th>構造化データ</th><td><label class="wb-ui-toggle"><input type="checkbox" name="wbr_settings[schema_enabled]" value="1" <?php checked( $s['schema_enabled']);?>> <span>JobPosting構造化データ（Googleしごと検索対応）を出力する</span></label></td></tr>
<tr><th>会社名（構造化データ）</th><td><input type="text" class="regular-text" style="font-size:16px" name="wbr_settings[org_name]" value="<?php echo esc_attr( $s['org_name']);?>"></td></tr>
<tr><th>会社URL</th><td><input type="text" class="regular-text" style="font-size:16px" name="wbr_settings[org_url]" value="<?php echo esc_attr( $s['org_url']);?>"></td></tr>
<tr><th>会社ロゴURL</th><td><input type="text" class="regular-text" style="font-size:16px" name="wbr_settings[org_logo]" value="<?php echo esc_attr( $s['org_logo']);?>"></td></tr>
<tr><th>応募通知メール</th><td><input type="email" class="regular-text" style="font-size:16px" name="wbr_settings[notify_email]" value="<?php echo esc_attr( $s['notify_email']);?>"></td></tr>
<tr><th>アクセントカラー</th><td><input type="color" name="wbr_settings[accent]" value="<?php echo esc_attr( $s['accent']);?>"></td></tr>
</table>
</div>
<div class="wb-ui-footer-actions">
<?php submit_button();?>
</div>
</form>
<div class="wb-ui-card">
<div class="wb-ui-card__head">
<h2 class="wb-ui-card__title">ショートコード</h2>
<p class="wb-ui-card__desc">求人一覧はショートコード <code>[weblock_jobs]</code> でも任意のページに表示できます。</p>
</div>
</div>
</div>
<?php
}

/* ---------- Helpers ---------- */
function wbr_meta( $post_id, $key) {
return get_post_meta( $post_id, '_wbr_'. $key, true);
}

function wbr_salary_text( $post_id) {
$type = wbr_meta( $post_id, 'salary_type')?: '月給';
$min = (int) wbr_meta( $post_id, 'salary_min');
$max = (int) wbr_meta( $post_id, 'salary_max');
if (! $min &&! $max) {
return '';
}
$text = $type. ' '. number_format( $min). '円';
if ( $max && $max!== $min) {
$text.= '〜'. number_format( $max). '円';
}
return $text;
}

/* ---------- JobPosting structured data ---------- */
add_action( 'wp_head', function () {
if (! is_singular( 'wb_job')) {
return;
}
$s = wbr_settings();
if ( empty( $s['schema_enabled'])) {
return;
}
$post_id = get_queried_object_id();
$employment_map = array(
'正社員' => 'FULL_TIME', '契約社員' => 'CONTRACTOR', 'パート・アルバイト' => 'PART_TIME',
'派遣社員' => 'TEMPORARY', '業務委託' => 'CONTRACTOR', 'インターン' => 'INTERN',
);
$salary_unit = array( '月給' => 'MONTH', '年俸' => 'YEAR', '時給' => 'HOUR', '日給' => 'DAY');
$schema = array(
'@context' => 'https://schema.org',
'@type' => 'JobPosting',
'title' => get_the_title( $post_id),
'description' => nl2br( esc_html( wbr_meta( $post_id, 'description'))),
'datePosted' => get_the_date( 'Y-m-d', $post_id),
'employmentType' => $employment_map[ wbr_meta( $post_id, 'employment')]?? 'FULL_TIME',
'hiringOrganization' => array(
'@type' => 'Organization',
'name' => wbr_meta( $post_id, 'company')?: $s['org_name'],
'sameAs' => $s['org_url'],
),
'jobLocation' => array(
'@type' => 'Place',
'address' => array(
'@type' => 'PostalAddress',
'streetAddress' => wbr_meta( $post_id, 'workplace'),
'addressLocality' => wbr_meta( $post_id, 'address_locality'),
'addressRegion' => wbr_meta( $post_id, 'address_region'),
'postalCode' => wbr_meta( $post_id, 'postal_code'),
'addressCountry' => 'JP',
),
),
'directApply' => true,
);
if ( $s['org_logo']) {
$schema['hiringOrganization']['logo'] = $s['org_logo'];
}
if ( wbr_meta( $post_id, 'valid_through')) {
$schema['validThrough'] = wbr_meta( $post_id, 'valid_through'). 'T23:59';
}
if ( (int) wbr_meta( $post_id, 'salary_min')) {
$schema['baseSalary'] = array(
'@type' => 'MonetaryAmount',
'currency' => 'JPY',
'value' => array(
'@type' => 'QuantitativeValue',
'minValue' => (int) wbr_meta( $post_id, 'salary_min'),
'maxValue' => (int) wbr_meta( $post_id, 'salary_max')?: (int) wbr_meta( $post_id, 'salary_min'),
'unitText' => $salary_unit[ wbr_meta( $post_id, 'salary_type')]?? 'MONTH',
),
);
}
if ( 'フルリモート可' === wbr_meta( $post_id, 'remote')) {
$schema['jobLocationType'] = 'TELECOMMUTE';
$schema['applicantLocationRequirements'] = array( '@type' => 'Country', 'name' => 'JP');
}
if ( wbr_meta( $post_id, 'education')) {
$schema['educationRequirements'] = wbr_meta( $post_id, 'education');
}
if ( wbr_meta( $post_id, 'experience')) {
$schema['experienceRequirements'] = wbr_meta( $post_id, 'experience');
}
if ( wbr_meta( $post_id, 'benefits')) {
$schema['jobBenefits'] = wbr_meta( $post_id, 'benefits');
}
echo '<script type="application/ld+json">'. wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES). '</script>'. "\n"; // phpcs:ignore
});

/* ---------- Apply handling ---------- */
add_action( 'init', function () {
if (! isset( $_POST['wbr_apply'])) { // phpcs:ignore
return;
}
if (! isset( $_POST['wbr_apply_nonce']) ||! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wbr_apply_nonce'])), 'wbr_apply')) { // phpcs:ignore
return;
}
if (! empty( $_POST['website'])) { // honeypot
return;
}
$job_id = (int) ( $_POST['job_id']?? 0); // phpcs:ignore
$job = get_post( $job_id);
if (! $job || 'wb_job'!== $job->post_type) {
return;
}
$application = array(
'job' => $job->post_title,
'name' => sanitize_text_field( wp_unslash( $_POST['name']?? '')), // phpcs:ignore
'kana' => sanitize_text_field( wp_unslash( $_POST['kana']?? '')), // phpcs:ignore
'email' => sanitize_email( wp_unslash( $_POST['email']?? '')), // phpcs:ignore
'phone' => sanitize_text_field( wp_unslash( $_POST['phone']?? '')), // phpcs:ignore
'birth' => sanitize_text_field( wp_unslash( $_POST['birth']?? '')), // phpcs:ignore
'message' => sanitize_textarea_field( wp_unslash( $_POST['message']?? '')), // phpcs:ignore
);
$app_id = wp_insert_post( array(
'post_type' => 'wb_application',
'post_status' => 'publish',
'post_title' => $application['name']. '（'. $job->post_title. '）',
));
if ( $app_id &&! is_wp_error( $app_id)) {
update_post_meta( $app_id, '_wbr_application', $application);
update_post_meta( $app_id, '_wbr_job_id', $job_id);
}
$s = wbr_settings();
$notify = wbr_meta( $job_id, 'apply_email')?: $s['notify_email'];
if ( $notify) {
wp_mail(
$notify,
''. $job->post_title. ' に応募がありました',
"求人: {$job->post_title}\n氏名: {$application['name']}（{$application['kana']}）\nメール: {$application['email']}\n電話: {$application['phone']}\n生年月日: {$application['birth']}\n\n{$application['message']}"
);
}
if ( $application['email']) {
wp_mail(
$application['email'],
'応募を受け付けました｜'. $job->post_title,
"{$application['name']} 様\n\n「{$job->post_title}」へのご応募ありがとうございます。内容を確認のうえ、担当者よりご連絡いたします。"
);
}
wp_safe_redirect( add_query_arg( 'applied', '1', get_permalink( $job_id)));
exit;
});

/* ---------- Front-end rendering ---------- */
function wbr_job_card( $post) {
$s = wbr_settings();
?>
<a class="wbr-card" href="<?php echo esc_url( get_permalink( $post));?>">
<span class="wbr-badge" style="background:<?php echo esc_attr( $s['accent']);?>"><?php echo esc_html( wbr_meta( $post->ID, 'employment'));?></span>
<span class="wbr-card__title"><?php echo esc_html( get_the_title( $post));?></span>
<span class="wbr-card__meta"><?php echo esc_html( wbr_meta( $post->ID, 'company'));?></span>
<span class="wbr-card__meta">勤務地：<?php echo esc_html( trim( wbr_meta( $post->ID, 'address_region'). wbr_meta( $post->ID, 'address_locality'))?: wbr_meta( $post->ID, 'workplace'));?></span>
<span class="wbr-card__salary"><?php echo esc_html( wbr_salary_text( $post->ID));?></span>
</a>
<?php
}

function wbr_styles() {
$s = wbr_settings();
return '<style>
.wbr-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:18px}
.wbr-card{display:block;border:1px solid #e3e7ee;border-radius:16px;padding:22px;text-decoration:none;color:inherit;background:#fff}
.wbr-card:hover{border-color:'. esc_attr( $s['accent']). '}
.wbr-badge{display:inline-block;color:#fff;font-size:12px;font-weight:800;border-radius:999px;padding:3px 12px;margin-bottom:10px}
.wbr-card__title{display:block;font-size:19px;font-weight:800;line-height:1.4;margin-bottom:8px}
.wbr-card__meta{display:block;color:#5b6472;font-size:14px}
.wbr-card__salary{display:block;font-weight:800;margin-top:10px;color:'. esc_attr( $s['accent']). '}
.wbr-search{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:22px}
.wbr-search input,.wbr-search select{font-size:16px;padding:11px;border:1px solid #c9d1dc;border-radius:10px}
.wbr-search button{background:'. esc_attr( $s['accent']). ';color:#fff;border:none;border-radius:999px;padding:11px 28px;font-size:16px;font-weight:800;cursor:pointer}
.wbr-table{width:100%;border-collapse:collapse;margin:20px 0}
.wbr-table th,.wbr-table td{border:1px solid #e3e7ee;padding:12px 16px;text-align:left;vertical-align:top}
.wbr-table th{background:#f7f8fa;width:220px}
.wbr-apply label{display:block;font-weight:700;margin:16px 0 6px}
.wbr-apply input,.wbr-apply textarea{width:100%;box-sizing:border-box;font-size:16px;padding:12px;border:1px solid #c9d1dc;border-radius:10px}
.wbr-apply button{background:'. esc_attr( $s['accent']). ';color:#fff;border:none;border-radius:999px;padding:14px 44px;font-size:16px;font-weight:800;cursor:pointer;margin-top:22px}
.wbr-done{background:#e7f7ee;border:1px solid #9adbb5;padding:16px 20px;border-radius:12px;font-weight:700}
</style>';
}

function wbr_render_list() {
$keyword = sanitize_text_field( wp_unslash( $_GET['wbr_q']?? '')); // phpcs:ignore
$employment = sanitize_text_field( wp_unslash( $_GET['wbr_employment']?? '')); // phpcs:ignore
$args = array( 'post_type' => 'wb_job', 'post_status' => 'publish', 'posts_per_page' => 50, 's' => $keyword);
if ( $employment) {
$args['meta_query'] = array( array( 'key' => '_wbr_employment', 'value' => $employment)); // phpcs:ignore
}
$query = new WP_Query( $args);
ob_start();
echo wbr_styles(); // phpcs:ignore
?>
<form class="wbr-search" method="get">
<input type="search" name="wbr_q" value="<?php echo esc_attr( $keyword);?>" placeholder="キーワード">
<select name="wbr_employment">
<option value="">雇用形態：すべて</option>
<?php foreach ( array( '正社員', '契約社員', 'パート・アルバイト', '派遣社員', '業務委託', 'インターン') as $opt):?>
<option <?php selected( $employment, $opt);?>><?php echo esc_html( $opt);?></option>
<?php endforeach;?>
</select>
<button type="submit">検索する</button>
</form>
<?php if ( $query->have_posts()):?>
<div class="wbr-list">
<?php while ( $query->have_posts()): $query->the_post(); wbr_job_card( get_post()); endwhile;?>
</div>
<?php else:?>
<p>条件に合う求人はありません。</p>
<?php endif;
wp_reset_postdata();
return ob_get_clean();
}
add_shortcode( 'weblock_jobs', 'wbr_render_list');

add_filter( 'the_content', function ( $content) {
if ( is_post_type_archive( 'wb_job') && in_the_loop() && is_main_query()) {
return $content;
}
if (! is_singular( 'wb_job') ||! in_the_loop() ||! is_main_query()) {
return $content;
}
$post_id = get_the_ID();
ob_start();
echo wbr_styles(); // phpcs:ignore
if ( isset( $_GET['applied'])) { // phpcs:ignore
echo '<p class="wbr-done">ご応募ありがとうございました。内容を確認のうえ、担当者よりご連絡いたします。</p>';
}
echo '<table class="wbr-table">';
foreach ( wbr_fields() as $key => $def) {
if ( in_array( $key, array( 'apply_email', 'address_region', 'address_locality', 'postal_code', 'salary_type', 'salary_min', 'salary_max'), true)) {
continue;
}
$value = wbr_meta( $post_id, $key);
if ( '' === $value || null === $value) {
continue;
}
echo '<tr><th>'. esc_html( $def[0]). '</th><td>'. nl2br( esc_html( $value)). '</td></tr>';
if ( 'workplace' === $key) {
echo '<tr><th>給与</th><td>'. esc_html( wbr_salary_text( $post_id)). '</td></tr>';
}
}
echo '</table>';
?>
<h2>この求人に応募する</h2>
<form class="wbr-apply" method="post">
<?php wp_nonce_field( 'wbr_apply', 'wbr_apply_nonce');?>
<input type="hidden" name="wbr_apply" value="1">
<input type="hidden" name="job_id" value="<?php echo esc_attr( $post_id);?>">
<input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
<label>氏名<input name="name" required></label>
<label>フリガナ<input name="kana"></label>
<label>メールアドレス<input type="email" name="email" required></label>
<label>電話番号<input type="tel" name="phone" required></label>
<label>生年月日<input type="date" name="birth"></label>
<label>自己PR・質問<textarea name="message" rows="5"></textarea></label>
<button type="submit">応募する</button>
</form>
<?php
return $content. ob_get_clean();
});

/* Archive: replace loop output with list */
add_action( 'template_redirect', function () {
if (! is_post_type_archive( 'wb_job')) {
return;
}
add_filter( 'the_content', function () {
return '';
});
});
add_shortcode( 'weblock_job_list', 'wbr_render_list');

/* Archive template fallback (theme-independent). */
add_filter( 'template_include', function ( $template ) {
	if ( is_post_type_archive( 'wb_job' ) ) {
		$custom = plugin_dir_path( __FILE__ ) . 'templates/archive-wb_job.php';
		if ( file_exists( $custom ) && ! locate_template( 'archive-wb_job.php' ) ) {
			return $custom;
		}
	}
	return $template;
} );

/**
 * Unified admin menu: keep only the top-level sidebar entry;
 * page navigation happens through the header tabs.
 */
function wbr_hide_submenus() {
	remove_submenu_page( 'edit.php?post_type=wb_job', 'edit.php?post_type=wb_job' );
	remove_submenu_page( 'edit.php?post_type=wb_job', 'post-new.php?post_type=wb_job' );
	remove_submenu_page( 'edit.php?post_type=wb_job', 'edit.php?post_type=wb_application' );
	remove_submenu_page( 'edit.php?post_type=wb_job', 'post-new.php?post_type=wb_application' );
	remove_submenu_page( 'edit.php?post_type=wb_job', 'wbr-settings' );
}
add_action( 'admin_menu', 'wbr_hide_submenus', 999 );

/**
 * The brand bar is injected above the WordPress list screens; hide the
 * Screen Options tab there so it cannot overlap the header.
 */
function wbr_show_screen_options( $show, $screen ) {
	if ( $screen && in_array( $screen->post_type, array( 'wb_job', 'wb_application' ), true ) ) {
		return false;
	}
	return $show;
}
add_filter( 'screen_options_show_screen', 'wbr_show_screen_options', 10, 2 );
