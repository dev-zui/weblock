<?php
/**
 * Plugin Name:       WeBlock Popup Banner
 * Description:       ポップアップバナーを複数作成し、遅延・スクロール・離脱意図などのトリガー、表示頻度、表示ページ条件を設定できる完全無料プラグイン。
 * Version:           1.0.0
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * Plugin URI:        https://weblock.works/products/popup-banner/
 * Update URI:        https://weblock.works
 * License:           GPL-2.0-or-later
 * Text Domain:       weblock-popup-banner
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
define( 'WEBLOCK_POPUP_VERSION', '1.0.0' );
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_popup_update_checker_init( 'popup-banner', __FILE__, WEBLOCK_POPUP_VERSION, 'WeBlock Popup Banner' );

add_action( 'init', function () {
	register_post_type( 'wb_popup', array(
		'labels'       => array(
			'name'          => 'ポップアップ',
			'singular_name' => 'ポップアップ',
			'add_new_item'  => 'ポップアップを追加',
			'edit_item'     => 'ポップアップを編集',
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => true,
		'menu_icon'    => 'dashicons-megaphone',
		'supports'     => array( 'title', 'editor', 'thumbnail' ),
	) );
} );

function wbpopup_meta( $post_id ) {
	return wp_parse_args( (array) get_post_meta( $post_id, '_wbpopup', true ), array(
		'trigger'        => 'delay',
		'delay_sec'      => 3,
		'scroll_percent' => 50,
		'frequency'      => 'once_day',
		'position'       => 'center',
		'button_label'   => '',
		'button_url'     => '',
		'show_on'        => 'all',
		'page_ids'       => '',
		'device'         => 'all',
		'logged_in'      => 'all',
		'accent'         => '#c80100',
		'close_on_bg'    => 1,
	) );
}

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'wbpopup_settings', 'ポップアップ設定', 'wbpopup_meta_box', 'wb_popup', 'normal', 'high' );
} );

function wbpopup_meta_box( $post ) {
	$m = wbpopup_meta( $post->ID );
	wp_nonce_field( 'wbpopup_save', 'wbpopup_nonce' );
	?>
	<table class="form-table">
		<tr><th>表示トリガー</th><td>
			<select name="wbpopup[trigger]" style="font-size:16px">
				<option value="delay" <?php selected( $m['trigger'], 'delay' ); ?>>時間経過後</option>
				<option value="scroll" <?php selected( $m['trigger'], 'scroll' ); ?>>スクロール率</option>
				<option value="exit" <?php selected( $m['trigger'], 'exit' ); ?>>離脱意図（マウスが画面上部へ）</option>
				<option value="immediate" <?php selected( $m['trigger'], 'immediate' ); ?>>すぐ表示</option>
			</select>
			遅延 <input type="number" style="width:70px;font-size:16px" name="wbpopup[delay_sec]" value="<?php echo esc_attr( $m['delay_sec'] ); ?>" min="0"> 秒 /
			スクロール <input type="number" style="width:70px;font-size:16px" name="wbpopup[scroll_percent]" value="<?php echo esc_attr( $m['scroll_percent'] ); ?>" min="1" max="100"> %
		</td></tr>
		<tr><th>表示頻度</th><td>
			<select name="wbpopup[frequency]" style="font-size:16px">
				<option value="always" <?php selected( $m['frequency'], 'always' ); ?>>毎回</option>
				<option value="once_session" <?php selected( $m['frequency'], 'once_session' ); ?>>セッションに1回</option>
				<option value="once_day" <?php selected( $m['frequency'], 'once_day' ); ?>>1日に1回</option>
				<option value="once_week" <?php selected( $m['frequency'], 'once_week' ); ?>>1週間に1回</option>
				<option value="once" <?php selected( $m['frequency'], 'once' ); ?>>一度だけ</option>
			</select>
		</td></tr>
		<tr><th>表示位置</th><td>
			<select name="wbpopup[position]" style="font-size:16px">
				<option value="center" <?php selected( $m['position'], 'center' ); ?>>中央モーダル</option>
				<option value="bottom" <?php selected( $m['position'], 'bottom' ); ?>>下部バー</option>
				<option value="bottom-right" <?php selected( $m['position'], 'bottom-right' ); ?>>右下ボックス</option>
				<option value="bottom-left" <?php selected( $m['position'], 'bottom-left' ); ?>>左下ボックス</option>
			</select>
		</td></tr>
		<tr><th>ボタン</th><td>
			文言 <input type="text" style="font-size:16px" name="wbpopup[button_label]" value="<?php echo esc_attr( $m['button_label'] ); ?>">
			URL <input type="text" class="regular-text" style="font-size:16px" name="wbpopup[button_url]" value="<?php echo esc_attr( $m['button_url'] ); ?>">
		</td></tr>
		<tr><th>表示ページ</th><td>
			<select name="wbpopup[show_on]" style="font-size:16px">
				<option value="all" <?php selected( $m['show_on'], 'all' ); ?>>すべてのページ</option>
				<option value="front" <?php selected( $m['show_on'], 'front' ); ?>>トップページのみ</option>
				<option value="pages" <?php selected( $m['show_on'], 'pages' ); ?>>指定ページのみ</option>
				<option value="exclude" <?php selected( $m['show_on'], 'exclude' ); ?>>指定ページを除外</option>
			</select>
			ページID（カンマ区切り） <input type="text" style="font-size:16px" name="wbpopup[page_ids]" value="<?php echo esc_attr( $m['page_ids'] ); ?>">
		</td></tr>
		<tr><th>対象</th><td>
			デバイス
			<select name="wbpopup[device]" style="font-size:16px">
				<option value="all" <?php selected( $m['device'], 'all' ); ?>>すべて</option>
				<option value="pc" <?php selected( $m['device'], 'pc' ); ?>>PCのみ</option>
				<option value="mobile" <?php selected( $m['device'], 'mobile' ); ?>>スマホのみ</option>
			</select>
			ログイン状態
			<select name="wbpopup[logged_in]" style="font-size:16px">
				<option value="all" <?php selected( $m['logged_in'], 'all' ); ?>>すべて</option>
				<option value="in" <?php selected( $m['logged_in'], 'in' ); ?>>ログイン中のみ</option>
				<option value="out" <?php selected( $m['logged_in'], 'out' ); ?>>未ログインのみ</option>
			</select>
		</td></tr>
		<tr><th>その他</th><td>
			アクセントカラー <input type="color" name="wbpopup[accent]" value="<?php echo esc_attr( $m['accent'] ); ?>">
			<label><input type="checkbox" name="wbpopup[close_on_bg]" value="1" <?php checked( $m['close_on_bg'] ); ?>> 背景クリックで閉じる</label>
		</td></tr>
	</table>
	<p class="description">本文はポップアップの中身、アイキャッチ画像は上部画像として表示されます。公開状態のポップアップだけが表示されます。</p>
	<?php
}

add_action( 'save_post_wb_popup', function ( $post_id ) {
	if ( ! isset( $_POST['wbpopup_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wbpopup_nonce'] ) ), 'wbpopup_save' ) ) { // phpcs:ignore
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	$in = isset( $_POST['wbpopup'] ) ? (array) wp_unslash( $_POST['wbpopup'] ) : array(); // phpcs:ignore
	update_post_meta( $post_id, '_wbpopup', array(
		'trigger'        => in_array( $in['trigger'] ?? '', array( 'delay', 'scroll', 'exit', 'immediate' ), true ) ? $in['trigger'] : 'delay',
		'delay_sec'      => max( 0, (int) ( $in['delay_sec'] ?? 3 ) ),
		'scroll_percent' => min( 100, max( 1, (int) ( $in['scroll_percent'] ?? 50 ) ) ),
		'frequency'      => in_array( $in['frequency'] ?? '', array( 'always', 'once_session', 'once_day', 'once_week', 'once' ), true ) ? $in['frequency'] : 'once_day',
		'position'       => in_array( $in['position'] ?? '', array( 'center', 'bottom', 'bottom-right', 'bottom-left' ), true ) ? $in['position'] : 'center',
		'button_label'   => sanitize_text_field( $in['button_label'] ?? '' ),
		'button_url'     => sanitize_text_field( $in['button_url'] ?? '' ),
		'show_on'        => in_array( $in['show_on'] ?? '', array( 'all', 'front', 'pages', 'exclude' ), true ) ? $in['show_on'] : 'all',
		'page_ids'       => sanitize_text_field( $in['page_ids'] ?? '' ),
		'device'         => in_array( $in['device'] ?? '', array( 'all', 'pc', 'mobile' ), true ) ? $in['device'] : 'all',
		'logged_in'      => in_array( $in['logged_in'] ?? '', array( 'all', 'in', 'out' ), true ) ? $in['logged_in'] : 'all',
		'accent'         => sanitize_hex_color( $in['accent'] ?? '' ) ?: '#c80100',
		'close_on_bg'    => empty( $in['close_on_bg'] ) ? 0 : 1,
	) );
} );

add_action( 'wp_footer', function () {
	if ( is_admin() ) {
		return;
	}
	$popups = get_posts( array( 'post_type' => 'wb_popup', 'post_status' => 'publish', 'posts_per_page' => 10 ) );
	if ( ! $popups ) {
		return;
	}
	$current_id = get_queried_object_id();
	foreach ( $popups as $popup ) {
		$m = wbpopup_meta( $popup->ID );
		if ( 'in' === $m['logged_in'] && ! is_user_logged_in() ) {
			continue;
		}
		if ( 'out' === $m['logged_in'] && is_user_logged_in() ) {
			continue;
		}
		if ( 'front' === $m['show_on'] && ! is_front_page() ) {
			continue;
		}
		$ids = array_filter( array_map( 'intval', explode( ',', $m['page_ids'] ) ) );
		if ( 'pages' === $m['show_on'] && ! in_array( $current_id, $ids, true ) ) {
			continue;
		}
		if ( 'exclude' === $m['show_on'] && in_array( $current_id, $ids, true ) ) {
			continue;
		}
		$config = array(
			'id'        => $popup->ID,
			'trigger'   => $m['trigger'],
			'delay'     => (int) $m['delay_sec'] * 1000,
			'scroll'    => (int) $m['scroll_percent'],
			'frequency' => $m['frequency'],
			'device'    => $m['device'],
			'closeBg'   => ! empty( $m['close_on_bg'] ),
		);
		?>
		<div class="wbpopup wbpopup--<?php echo esc_attr( $m['position'] ); ?>" id="wbpopup-<?php echo esc_attr( $popup->ID ); ?>" hidden role="dialog" aria-label="<?php echo esc_attr( $popup->post_title ); ?>" style="--wbpopup-accent:<?php echo esc_attr( $m['accent'] ); ?>">
			<?php if ( 'center' === $m['position'] ) : ?><div class="wbpopup__bg" data-wbpopup-close></div><?php endif; ?>
			<div class="wbpopup__box">
				<button type="button" class="wbpopup__close" data-wbpopup-close aria-label="閉じる">×</button>
				<?php if ( has_post_thumbnail( $popup ) ) : ?>
					<div class="wbpopup__img"><?php echo get_the_post_thumbnail( $popup, 'large' ); ?></div>
				<?php endif; ?>
				<p class="wbpopup__title"><?php echo esc_html( $popup->post_title ); ?></p>
				<div class="wbpopup__body"><?php echo apply_filters( 'the_content', $popup->post_content ); // phpcs:ignore ?></div>
				<?php if ( $m['button_label'] && $m['button_url'] ) : ?>
					<p><a class="wbpopup__btn" href="<?php echo esc_url( $m['button_url'] ); ?>"><?php echo esc_html( $m['button_label'] ); ?></a></p>
				<?php endif; ?>
			</div>
		</div>
		<script>
		(function(){
			var cfg = <?php echo wp_json_encode( $config ); ?>;
			var el = document.getElementById('wbpopup-' + cfg.id);
			if (!el) return;
			var isMobile = window.matchMedia('(max-width: 767px)').matches;
			if (cfg.device === 'pc' && isMobile) return;
			if (cfg.device === 'mobile' && !isMobile) return;
			var key = 'wbpopup_seen_' + cfg.id;
			var seen = null;
			try { seen = localStorage.getItem(key); } catch(e){}
			if (cfg.frequency === 'once' && seen) return;
			if (cfg.frequency === 'once_day' && seen && (Date.now() - seen) < 86400000) return;
			if (cfg.frequency === 'once_week' && seen && (Date.now() - seen) < 604800000) return;
			if (cfg.frequency === 'once_session' && sessionStorage.getItem(key)) return;
			var shown = false;
			function show(){
				if (shown) return; shown = true;
				el.hidden = false;
				try {
					localStorage.setItem(key, Date.now());
					sessionStorage.setItem(key, '1');
				} catch(e){}
				document.dispatchEvent(new CustomEvent('wbpopup:show', { detail: cfg }));
			}
			function close(){ el.hidden = true; }
			el.querySelectorAll('[data-wbpopup-close]').forEach(function(b){
				b.addEventListener('click', function(){
					if (b.classList.contains('wbpopup__bg') && !cfg.closeBg) return;
					close();
				});
			});
			document.addEventListener('keydown', function(e){ if (e.key === 'Escape') close(); });
			if (cfg.trigger === 'immediate') { show(); }
			else if (cfg.trigger === 'delay') { setTimeout(show, cfg.delay); }
			else if (cfg.trigger === 'scroll') {
				window.addEventListener('scroll', function onScroll(){
					var h = document.documentElement;
					var pct = (h.scrollTop + window.innerHeight) / h.scrollHeight * 100;
					if (pct >= cfg.scroll) { window.removeEventListener('scroll', onScroll); show(); }
				}, { passive: true });
			} else if (cfg.trigger === 'exit') {
				document.addEventListener('mouseleave', function(e){
					if (e.clientY <= 0) show();
				});
				setTimeout(show, 60000);
			}
		})();
		</script>
		<?php
	}
	?>
	<style>
	.wbpopup{position:fixed;z-index:99990}
	.wbpopup--center{inset:0;display:flex;align-items:center;justify-content:center}
	.wbpopup--center[hidden]{display:none}
	.wbpopup__bg{position:absolute;inset:0;background:rgba(10,12,16,.55)}
	.wbpopup__box{position:relative;background:#fff;color:#16181d;border-radius:18px;padding:28px;max-width:480px;width:calc(100% - 32px);max-height:88vh;overflow:auto;box-shadow:0 24px 60px rgba(0,0,0,.3);line-height:1.7}
	.wbpopup--bottom{left:0;right:0;bottom:0}
	.wbpopup--bottom .wbpopup__box{max-width:none;width:100%;border-radius:18px 18px 0 0}
	.wbpopup--bottom-right{right:16px;bottom:16px}
	.wbpopup--bottom-left{left:16px;bottom:16px}
	.wbpopup--bottom-right .wbpopup__box,.wbpopup--bottom-left .wbpopup__box{width:min(380px,calc(100vw - 32px))}
	.wbpopup__close{position:absolute;top:10px;right:12px;width:36px;height:36px;border:none;background:transparent;font-size:26px;line-height:1;cursor:pointer;color:#5b6472}
	.wbpopup__img img{width:100%;height:auto;border-radius:12px;display:block;margin-bottom:16px}
	.wbpopup__title{font-size:20px;font-weight:800;margin:0 36px 10px 0;line-height:1.4}
	.wbpopup__body{margin:0 0 6px}
	.wbpopup__btn{display:inline-block;background:var(--wbpopup-accent);color:#fff!important;font-weight:800;text-decoration:none!important;border-radius:999px;padding:12px 28px;font-size:16px}
	</style>
	<?php
} );
