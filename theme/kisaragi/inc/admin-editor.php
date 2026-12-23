<?php
/**
 * KISARAGI admin: エディタータブ（GUI）。
 *
 * 保存形式は従来のパイプ区切り文字列（ksg_settings の editor_colors 等）のまま。
 * GUI行は既存パーサー（kisaragi_editor_color_set 等）で描画し、
 * assets/js/admin-settings.js が編集時に同じ形式へシリアライズして
 * 隠しテキストエリア（name=ksg_settings[...]）へ書き戻す。
 * GUIを触らなければ元の文字列がそのまま送信される。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** カラーピッカー＋カラーコード入力。$name を渡すとピッカー側が送信対象になる。 */
function kisaragi_admin_editor_color_field( $value, $name = '' ) {
	$value = sanitize_hex_color( (string) $value );
	$value = $value ? $value : '#000000';
	?>
	<span class="ksg-color-field">
		<input type="color" data-ksg-color-picker value="<?php echo esc_attr( $value ); ?>"<?php echo $name ? ' name="' . esc_attr( $name ) . '"' : ''; ?> aria-label="<?php esc_attr_e( 'カラーピッカー', 'kisaragi' ); ?>">
		<input type="text" data-ksg-color-code value="<?php echo esc_attr( $value ); ?>" maxlength="7" spellcheck="false" aria-label="<?php esc_attr_e( 'カラーコード', 'kisaragi' ); ?>">
	</span>
	<?php
}

/** 行の並び替え・削除ツール。 */
function kisaragi_admin_editor_row_tools() {
	?>
	<div class="ksg-ed-row__tools">
		<span class="ksg-ed-handle" data-ksg-drag-handle title="<?php esc_attr_e( 'ドラッグで並び替え', 'kisaragi' ); ?>" aria-hidden="true">⠿</span>
		<button type="button" class="ksg-ed-tool" data-ksg-move="up" title="<?php esc_attr_e( '上へ移動', 'kisaragi' ); ?>" aria-label="<?php esc_attr_e( '上へ移動', 'kisaragi' ); ?>">↑</button>
		<button type="button" class="ksg-ed-tool" data-ksg-move="down" title="<?php esc_attr_e( '下へ移動', 'kisaragi' ); ?>" aria-label="<?php esc_attr_e( '下へ移動', 'kisaragi' ); ?>">↓</button>
		<button type="button" class="ksg-ed-tool ksg-ed-tool--delete" data-ksg-delete title="<?php esc_attr_e( '削除', 'kisaragi' ); ?>" aria-label="<?php esc_attr_e( '削除', 'kisaragi' ); ?>">×</button>
	</div>
	<?php
}

/**
 * 繰り返しセクションの開始。$key は ksg_settings のキー。
 * 隠しテキストエリアが送信対象で、GUI編集時にJSが書き換える。
 */
function kisaragi_admin_editor_section_open( $key, $title, $description, $max, $count ) {
	?>
	<section class="ksg-ed-card wb-ui-card" data-ksg-section="<?php echo esc_attr( $key ); ?>" data-ksg-max="<?php echo esc_attr( $max ); ?>">
		<div class="ksg-ed-card__head">
			<h3><?php echo esc_html( $title ); ?></h3>
			<span class="ksg-ed-count"><span data-ksg-count><?php echo esc_html( $count ); ?></span> / <?php echo esc_html( $max ); ?><?php esc_html_e( '件', 'kisaragi' ); ?></span>
		</div>
		<p class="ksg-ed-desc"><?php echo esc_html( $description ); ?></p>
		<textarea name="ksg_settings[<?php echo esc_attr( $key ); ?>]" data-ksg-serialized hidden><?php echo esc_textarea( kisaragi_setting( $key ) ); ?></textarea>
	<?php
}

function kisaragi_admin_editor_section_close( $add_label, $empty_text ) {
	?>
		<p class="ksg-ed-empty" data-ksg-empty hidden><?php echo esc_html( $empty_text ); ?></p>
		<div class="ksg-ed-add">
			<button type="button" class="button" data-ksg-add><?php echo esc_html( $add_label ); ?></button>
		</div>
	</section>
	<?php
}

/** カラーセットの行。 */
function kisaragi_admin_editor_color_row( $item ) {
	$name  = isset( $item['name'] ) ? $item['name'] : '';
	$color = isset( $item['color'] ) ? $item['color'] : '#c80100';
	if ( $name === $color ) {
		$name = '';
	}
	?>
	<div class="ksg-ed-row" data-ksg-row>
		<div class="ksg-ed-row__main">
			<div class="ksg-ed-row__fields">
				<label class="ksg-ed-field"><span><?php esc_html_e( '色', 'kisaragi' ); ?></span><?php kisaragi_admin_editor_color_field( $color ); ?></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( '名前', 'kisaragi' ); ?></span><input type="text" class="ksg-w-name" data-field="name" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php esc_attr_e( '例: ブランドレッド', 'kisaragi' ); ?>"></label>
			</div>
		</div>
		<?php kisaragi_admin_editor_row_tools(); ?>
	</div>
	<?php
}

/** ボーダーボックス／アイコンボックスのプレビュー用style。 */
function kisaragi_admin_editor_box_preview_style( $kind, $color, $extra ) {
	$color = sanitize_hex_color( (string) $color );
	$color = $color ? $color : '#c80100';
	if ( 'icon' === $kind ) {
		return 'border:1px solid ' . $color;
	}
	if ( 'shadow' === $extra ) {
		return 'border:1px solid ' . $color . ';box-shadow:0 8px 24px ' . $color . '33';
	}
	if ( 'double' === $extra ) {
		return 'border:4px double ' . $color;
	}
	$style = in_array( $extra, array( 'solid', 'dashed' ), true ) ? $extra : 'solid';
	return 'border:2px ' . $style . ' ' . $color;
}

/** ボーダーボックス／アイコンボックスの行。 */
function kisaragi_admin_editor_box_row( $kind, $item ) {
	$name  = isset( $item['name'] ) ? $item['name'] : '';
	$color = isset( $item['color'] ) ? $item['color'] : '#c80100';
	$extra = isset( $item['extra'] ) ? $item['extra'] : ( 'icon' === $kind ? '!' : 'solid' );
	?>
	<div class="ksg-ed-row" data-ksg-row>
		<div class="ksg-ed-row__main">
			<div class="ksg-ed-row__fields">
				<label class="ksg-ed-field"><span><?php esc_html_e( '名前', 'kisaragi' ); ?></span><input type="text" class="ksg-w-name" data-field="name" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php echo 'icon' === $kind ? esc_attr__( '例: 注意', 'kisaragi' ) : esc_attr__( '例: レッド枠', 'kisaragi' ); ?>"></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( '色', 'kisaragi' ); ?></span><?php kisaragi_admin_editor_color_field( $color ); ?></label>
				<?php if ( 'icon' === $kind ) : ?>
					<label class="ksg-ed-field"><span><?php esc_html_e( 'アイコン文字', 'kisaragi' ); ?></span><input type="text" class="ksg-w-icon" data-field="extra" value="<?php echo esc_attr( $extra ); ?>" maxlength="2"></label>
					<span class="ksg-icon-choices" data-ksg-icon-choices>
						<?php foreach ( array( '!', '✓', '★', '?', 'i', '♥', '▶', '※' ) as $icon ) : ?>
							<button type="button" data-ksg-icon="<?php echo esc_attr( $icon ); ?>"><?php echo esc_html( $icon ); ?></button>
						<?php endforeach; ?>
					</span>
				<?php else : ?>
					<label class="ksg-ed-field"><span><?php esc_html_e( '枠のスタイル', 'kisaragi' ); ?></span>
						<select data-field="extra">
							<?php
							$styles = array(
								'solid'  => __( '実線', 'kisaragi' ),
								'dashed' => __( '破線', 'kisaragi' ),
								'double' => __( '二重線', 'kisaragi' ),
								'shadow' => __( '影付き', 'kisaragi' ),
							);
							foreach ( $styles as $style_value => $style_label ) :
								?>
								<option value="<?php echo esc_attr( $style_value ); ?>"<?php selected( $extra, $style_value ); ?>><?php echo esc_html( $style_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endif; ?>
			</div>
			<div class="ksg-box-preview<?php echo 'icon' === $kind ? ' ksg-box-preview--icon' : ''; ?>" data-ksg-box-preview style="<?php echo esc_attr( kisaragi_admin_editor_box_preview_style( $kind, $color, $extra ) ); ?>;--ksg-pv-color:<?php echo esc_attr( $color ); ?>">
				<div class="ksg-box-preview__title" data-ksg-box-preview-title data-icon="<?php echo 'icon' === $kind ? esc_attr( $extra ) : ''; ?>"><?php echo esc_html( $name ? $name : __( 'ボックスのタイトル', 'kisaragi' ) ); ?></div>
				<p><?php esc_html_e( 'このような見た目のボックスになります。', 'kisaragi' ); ?></p>
			</div>
		</div>
		<?php kisaragi_admin_editor_row_tools(); ?>
	</div>
	<?php
}

/** ふきだしセットの行。 */
function kisaragi_admin_editor_balloon_row( $item ) {
	$name  = isset( $item['name'] ) ? $item['name'] : '';
	$image = isset( $item['image'] ) ? $item['image'] : '';
	$color = isset( $item['color'] ) && $item['color'] ? $item['color'] : '#111111';
	$side  = isset( $item['side'] ) && 'right' === $item['side'] ? 'right' : 'left';
	?>
	<div class="ksg-ed-row" data-ksg-row>
		<div class="ksg-ed-row__main">
			<div class="ksg-ed-row__fields">
				<label class="ksg-ed-field"><span><?php esc_html_e( '名前', 'kisaragi' ); ?></span><input type="text" class="ksg-w-name" data-field="name" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php esc_attr_e( '例: 編集部', 'kisaragi' ); ?>"></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( '色', 'kisaragi' ); ?></span><?php kisaragi_admin_editor_color_field( $color ); ?></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( '向き', 'kisaragi' ); ?></span>
					<select data-field="side">
						<option value="left"<?php selected( $side, 'left' ); ?>><?php esc_html_e( '左（アイコン左）', 'kisaragi' ); ?></option>
						<option value="right"<?php selected( $side, 'right' ); ?>><?php esc_html_e( '右（アイコン右）', 'kisaragi' ); ?></option>
					</select>
				</label>
			</div>
			<div class="ksg-ed-row__fields">
				<?php if ( $image ) : ?>
					<img class="ksg-balloon-preview__thumb" data-ksg-balloon-thumb src="<?php echo esc_url( $image ); ?>" alt="">
				<?php else : ?>
					<span class="ksg-balloon-preview__thumb is-empty" data-ksg-balloon-thumb><?php esc_html_e( '画像なし', 'kisaragi' ); ?></span>
				<?php endif; ?>
				<label class="ksg-ed-field"><span><?php esc_html_e( 'アイコン画像URL', 'kisaragi' ); ?></span><input type="url" class="ksg-w-url" data-field="image" value="<?php echo esc_url( $image ); ?>" placeholder="https://"></label>
				<button type="button" class="button" data-ksg-media-row><?php esc_html_e( 'メディアから選択', 'kisaragi' ); ?></button>
				<button type="button" class="button" data-ksg-media-clear><?php esc_html_e( '解除', 'kisaragi' ); ?></button>
			</div>
			<div class="ksg-ed-preview">
				<div class="ksg-ed-preview__label"><?php esc_html_e( 'プレビュー', 'kisaragi' ); ?></div>
				<div class="ksg-balloon-preview<?php echo 'right' === $side ? ' is-right' : ''; ?>" data-ksg-balloon-preview>
					<div class="ksg-balloon-preview__avatar" data-ksg-balloon-avatar style="background:<?php echo esc_attr( $color ); ?>"><?php
						if ( $image ) {
							echo '<img src="' . esc_url( $image ) . '" alt="">';
						} else {
							echo esc_html( $name ? mb_substr( $name, 0, 1 ) : '?' );
						}
					?></div>
					<div>
						<div class="ksg-balloon-preview__name" data-ksg-balloon-preview-name><?php echo esc_html( $name ? $name : __( '名前', 'kisaragi' ) ); ?></div>
						<div class="ksg-balloon-preview__body"><?php esc_html_e( 'こんにちは！このような吹き出しになります。', 'kisaragi' ); ?></div>
					</div>
				</div>
			</div>
		</div>
		<?php kisaragi_admin_editor_row_tools(); ?>
	</div>
	<?php
}

/** フォントサイズ追加の行。 */
function kisaragi_admin_editor_font_size_row( $item ) {
	$name = isset( $item['name'] ) ? $item['name'] : '';
	$size = isset( $item['size'] ) ? (int) $item['size'] : 20;
	?>
	<div class="ksg-ed-row" data-ksg-row>
		<div class="ksg-ed-row__main">
			<div class="ksg-ed-row__fields">
				<label class="ksg-ed-field"><span><?php esc_html_e( '名前', 'kisaragi' ); ?></span><input type="text" class="ksg-w-name" data-field="name" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php esc_attr_e( '例: 特大見出し', 'kisaragi' ); ?>"></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( 'サイズ（px）', 'kisaragi' ); ?></span><input type="number" class="ksg-w-num" data-field="size" value="<?php echo esc_attr( $size ); ?>" min="8" max="96" step="1"></label>
			</div>
			<div class="ksg-ed-preview">
				<span data-ksg-font-size-preview style="font-size:<?php echo esc_attr( $size ); ?>px"><?php esc_html_e( 'このサイズで表示されます', 'kisaragi' ); ?></span>
			</div>
		</div>
		<?php kisaragi_admin_editor_row_tools(); ?>
	</div>
	<?php
}

/** カスタム書式の行。 */
function kisaragi_admin_editor_format_row( $item ) {
	$label = isset( $item['label'] ) ? $item['label'] : '';
	$class = isset( $item['class'] ) ? $item['class'] : '';
	$css   = isset( $item['css'] ) ? $item['css'] : '';
	if ( $label === $class ) {
		$label = '';
	}
	$helpers = array(
		__( '太字', 'kisaragi' )     => 'font-weight:700;',
		__( '文字色', 'kisaragi' )   => 'color:#c80100;',
		__( '下線', 'kisaragi' )     => 'border-bottom:2px solid #111111;',
		__( '背景色', 'kisaragi' )   => 'background:#fff3f3;padding:2px 6px;',
		__( '大きく', 'kisaragi' )   => 'font-size:1.15em;',
		__( '小さく', 'kisaragi' )   => 'font-size:.85em;',
	);
	?>
	<div class="ksg-ed-row" data-ksg-row>
		<div class="ksg-ed-row__main">
			<div class="ksg-ed-row__fields">
				<label class="ksg-ed-field"><span><?php esc_html_e( '表示名', 'kisaragi' ); ?></span><input type="text" class="ksg-w-name" data-field="label" value="<?php echo esc_attr( $label ); ?>" placeholder="<?php esc_attr_e( '例: 赤太字', 'kisaragi' ); ?>"></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( 'クラス名', 'kisaragi' ); ?></span><input type="text" class="ksg-w-name" data-field="class" value="<?php echo esc_attr( $class ); ?>" placeholder="ksg-bold-red" spellcheck="false"></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( 'CSS宣言', 'kisaragi' ); ?></span><input type="text" class="ksg-w-css" data-field="css" value="<?php echo esc_attr( $css ); ?>" placeholder="color:#c80100;font-weight:700;" spellcheck="false"></label>
			</div>
			<div class="ksg-format-helpers">
				<span><?php esc_html_e( 'ワンクリック挿入:', 'kisaragi' ); ?></span>
				<?php foreach ( $helpers as $helper_label => $helper_css ) : ?>
					<button type="button" data-ksg-css-insert="<?php echo esc_attr( $helper_css ); ?>"><?php echo esc_html( $helper_label ); ?></button>
				<?php endforeach; ?>
			</div>
			<div class="ksg-ed-preview">
				<div class="ksg-ed-preview__label"><?php esc_html_e( 'プレビュー', 'kisaragi' ); ?></div>
				<p class="ksg-format-preview" style="margin:0"><?php esc_html_e( 'この文章の', 'kisaragi' ); ?><span data-ksg-format-preview style="<?php echo esc_attr( $css ); ?>"><?php esc_html_e( 'この部分', 'kisaragi' ); ?></span><?php esc_html_e( 'に書式が適用されます。', 'kisaragi' ); ?></p>
			</div>
		</div>
		<?php kisaragi_admin_editor_row_tools(); ?>
	</div>
	<?php
}

/** ボタンプリセットの行（名前・背景色・文字色＋プレビュー）。 */
function kisaragi_admin_editor_button_row( $item ) {
	$name     = isset( $item['name'] ) ? $item['name'] : '';
	$bg       = isset( $item['bg'] ) ? $item['bg'] : '#c80100';
	$text     = isset( $item['text'] ) ? $item['text'] : '#ffffff';
	$end      = isset( $item['end'] ) ? $item['end'] : '';
	$angle    = isset( $item['angle'] ) ? (int) $item['angle'] : 90;
	$gradient = isset( $item['gradient'] ) ? $item['gradient'] : '';
	$bg_style = $gradient ? $gradient : $bg;
	?>
	<div class="ksg-ed-row" data-ksg-row>
		<div class="ksg-ed-row__main">
			<div class="ksg-ed-row__fields">
				<label class="ksg-ed-field"><span><?php esc_html_e( '名前', 'kisaragi' ); ?></span><input type="text" class="ksg-w-name" data-field="name" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php esc_attr_e( '例: 申込ボタン', 'kisaragi' ); ?>"></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( '背景色', 'kisaragi' ); ?></span><?php kisaragi_admin_editor_color_field( $bg ); ?></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( '文字色', 'kisaragi' ); ?></span><?php kisaragi_admin_editor_color_field( $text ); ?></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( 'グラデーション終了色（任意）', 'kisaragi' ); ?></span><span class="ksg-grad-end" data-ksg-grad-end data-active="<?php echo $end ? '1' : '0'; ?>"<?php echo $end ? '' : ' style="opacity:.45"'; ?>><?php kisaragi_admin_editor_color_field( $end ); ?><button type="button" class="button button-small" data-ksg-grad-clear><?php echo esc_html( $end ? __( 'なし', 'kisaragi' ) : __( '使う', 'kisaragi' ) ); ?></button></span></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( '角度', 'kisaragi' ); ?></span><input type="number" class="ksg-w-size" data-field="angle" value="<?php echo esc_attr( $angle ); ?>" min="0" max="360" step="5"></label>
			</div>
			<div class="ksg-ed-preview">
				<div class="ksg-ed-preview__label"><?php esc_html_e( 'プレビュー', 'kisaragi' ); ?></div>
				<span class="ksg-btn-preview" data-ksg-button-preset-preview style="background:<?php echo esc_attr( $bg_style ); ?>;border-color:<?php echo esc_attr( $bg ); ?>;color:<?php echo esc_attr( $text ); ?>"><?php esc_html_e( 'ボタン', 'kisaragi' ); ?></span>
			</div>
		</div>
		<?php kisaragi_admin_editor_row_tools(); ?>
	</div>
	<?php
}

/** グラデーションプリセットの編集行（名前／開始色／終了色／角度）。 */
function kisaragi_admin_editor_gradient_row( $item ) {
	$name  = isset( $item['name'] ) ? $item['name'] : '';
	$start = isset( $item['start'] ) ? $item['start'] : '#c80100';
	$end   = isset( $item['end'] ) ? $item['end'] : '#ea580c';
	$angle = isset( $item['angle'] ) ? (int) $item['angle'] : 90;
	$css   = isset( $item['css'] ) && $item['css'] ? $item['css'] : 'linear-gradient(' . $angle . 'deg, ' . $start . ', ' . $end . ')';
	?>
	<div class="ksg-ed-row" data-ksg-row>
		<div class="ksg-ed-row__main">
			<div class="ksg-ed-row__fields">
				<label class="ksg-ed-field"><span><?php esc_html_e( '名前', 'kisaragi' ); ?></span><input type="text" class="ksg-w-name" data-field="name" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php esc_attr_e( '例: 夕焼け', 'kisaragi' ); ?>"></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( '開始色', 'kisaragi' ); ?></span><?php kisaragi_admin_editor_color_field( $start ); ?></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( '終了色', 'kisaragi' ); ?></span><?php kisaragi_admin_editor_color_field( $end ); ?></label>
				<label class="ksg-ed-field"><span><?php esc_html_e( '角度', 'kisaragi' ); ?></span><input type="number" class="ksg-w-size" data-field="angle" value="<?php echo esc_attr( $angle ); ?>" min="0" max="360" step="5"></label>
			</div>
			<div class="ksg-ed-preview">
				<div class="ksg-ed-preview__label"><?php esc_html_e( 'プレビュー', 'kisaragi' ); ?></div>
				<span class="ksg-grad-preview" data-ksg-gradient-preview style="background:<?php echo esc_attr( $css ); ?>;display:block;height:44px;border-radius:8px"></span>
			</div>
		</div>
		<?php kisaragi_admin_editor_row_tools(); ?>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * タブ: エディター（GUI）
 * ---------------------------------------------------------------------- */
function kisaragi_admin_tab_editor() {
	$colors       = kisaragi_editor_color_set();
	$border_boxes = kisaragi_editor_box_styles( 'border' );
	$icon_boxes   = kisaragi_editor_box_styles( 'icon' );
	$balloon_sets = kisaragi_balloon_sets();
	$font_sizes   = kisaragi_editor_font_sizes();
	$formats      = kisaragi_custom_formats();
	$marker       = sanitize_hex_color( (string) kisaragi_setting( 'marker_color' ) );
	$marker       = $marker ? $marker : '#ffe66d';
	$marker_sub   = sanitize_hex_color( (string) kisaragi_setting( 'marker_color_sub' ) );
	$marker_sub   = $marker_sub ? $marker_sub : '#ffc4d6';
	$margin       = kisaragi_setting( 'default_block_margin' );
	?>
	<p class="ksg-ed-intro"><?php esc_html_e( 'ブロックエディタのカラーパレット・マーカー・ボタン色・グラデーション・ボックス・ふきだし・書式を設定します。各項目はプレビューを見ながら登録でき、保存後エディタを開き直すと反映されます。', 'kisaragi' ); ?></p>
	<?php kisaragi_admin_form_open( 'editor' ); ?>

	<?php kisaragi_admin_editor_section_open( 'editor_colors', __( 'カラーセット', 'kisaragi' ), __( 'エディタのカラーパレットに追加する色です。名前を付けるとパレットにその名前で表示されます。', 'kisaragi' ), 24, count( $colors ) ); ?>
		<div class="ksg-palette" data-ksg-palette>
			<?php foreach ( $colors as $color ) : ?>
				<span class="ksg-palette__chip"><span class="ksg-palette__swatch" style="background:<?php echo esc_attr( $color['color'] ); ?>"></span><?php echo esc_html( $color['name'] ); ?></span>
			<?php endforeach; ?>
		</div>
		<div class="ksg-ed-rows" data-ksg-rows>
			<?php foreach ( $colors as $color ) { kisaragi_admin_editor_color_row( $color ); } ?>
		</div>
		<template data-ksg-template><?php kisaragi_admin_editor_color_row( array( 'name' => '', 'color' => '#2563eb' ) ); ?></template>
	<?php kisaragi_admin_editor_section_close( __( '＋ 色を追加', 'kisaragi' ), __( 'まだ色が登録されていません。「色を追加」から登録してください。', 'kisaragi' ) ); ?>

	<section class="ksg-ed-card wb-ui-card">
		<div class="ksg-ed-card__head"><h3><?php esc_html_e( 'マーカー色', 'kisaragi' ); ?></h3></div>
		<p class="ksg-ed-desc"><?php esc_html_e( 'テキスト選択時のツールバー「マーカー」「マーカー（サブ）」で使われます。', 'kisaragi' ); ?></p>
		<div class="ksg-ed-inline">
			<label class="ksg-ed-field"><span><?php esc_html_e( 'メイン', 'kisaragi' ); ?></span><?php kisaragi_admin_editor_color_field( $marker, 'ksg_settings[marker_color]' ); ?></label>
			<label class="ksg-ed-field"><span><?php esc_html_e( 'サブ', 'kisaragi' ); ?></span><?php kisaragi_admin_editor_color_field( $marker_sub, 'ksg_settings[marker_color_sub]' ); ?></label>
		</div>
		<div class="ksg-ed-preview" style="margin-top:14px">
			<div class="ksg-ed-preview__label"><?php esc_html_e( 'プレビュー', 'kisaragi' ); ?></div>
			<p class="ksg-marker-preview"><?php esc_html_e( 'このように', 'kisaragi' ); ?><span class="ksg-pv-marker" data-ksg-marker-preview style="--ksg-pv-marker:<?php echo esc_attr( $marker ); ?>"><?php esc_html_e( 'メインのマーカー', 'kisaragi' ); ?></span><?php esc_html_e( 'が引かれます。', 'kisaragi' ); ?></p>
			<p class="ksg-marker-preview"><?php esc_html_e( 'こちらは', 'kisaragi' ); ?><span class="ksg-pv-marker-sub" data-ksg-marker-sub-preview style="--ksg-pv-marker-sub:<?php echo esc_attr( $marker_sub ); ?>"><?php esc_html_e( 'サブのマーカー', 'kisaragi' ); ?></span><?php esc_html_e( 'です。', 'kisaragi' ); ?></p>
		</div>
	</section>

	<?php $button_presets = kisaragi_button_presets(); ?>
	<?php kisaragi_admin_editor_section_open( 'button_presets', __( 'ボタン色プリセット', 'kisaragi' ), __( '名前を付けてボタンの色を登録できます（最大10件）。1件目がサイト全体のボタン色（CTA・広告タグ・標準ボタン）のデフォルトになります。登録した色はボタンブロックの「スタイル」からも選べます。グラデーション終了色を入れると背景がグラデーションになります。未登録のときはメインカラー／白になります。', 'kisaragi' ), 10, count( $button_presets ) ); ?>
		<div class="ksg-ed-rows" data-ksg-rows>
			<?php foreach ( $button_presets as $preset ) { kisaragi_admin_editor_button_row( $preset ); } ?>
		</div>
		<template data-ksg-template><?php kisaragi_admin_editor_button_row( array( 'name' => '', 'bg' => '#c80100', 'text' => '#ffffff' ) ); ?></template>
	<?php kisaragi_admin_editor_section_close( __( '＋ ボタンを追加', 'kisaragi' ), __( 'まだ登録されていません。「ボタンを追加」から登録してください。', 'kisaragi' ) ); ?>

	<?php $gradient_presets = kisaragi_gradient_presets(); ?>
	<?php kisaragi_admin_editor_section_open( 'gradient_presets', __( 'グラデーション', 'kisaragi' ), __( '名前を付けてグラデーションを登録できます（最大12件）。エディタのグラデーション選択肢に追加され、ヒーロー（メインビジュアル）とセクションブロックの背景グラデーションとしても選べます。', 'kisaragi' ), 12, count( $gradient_presets ) ); ?>
		<div class="ksg-ed-rows" data-ksg-rows>
			<?php foreach ( $gradient_presets as $preset ) { kisaragi_admin_editor_gradient_row( $preset ); } ?>
		</div>
		<template data-ksg-template><?php kisaragi_admin_editor_gradient_row( array( 'name' => '', 'start' => '#c80100', 'end' => '#ea580c', 'angle' => 90, 'css' => '' ) ); ?></template>
	<?php kisaragi_admin_editor_section_close( __( '＋ グラデーションを追加', 'kisaragi' ), __( 'まだ登録されていません。「グラデーションを追加」から登録してください。', 'kisaragi' ) ); ?>

	<?php kisaragi_admin_editor_section_open( 'border_boxes', __( 'ボーダーボックス', 'kisaragi' ), __( 'ボックスブロックのブロックスタイルとして選べる枠デザインです。', 'kisaragi' ), 12, count( $border_boxes ) ); ?>
		<div class="ksg-ed-rows" data-ksg-rows>
			<?php foreach ( $border_boxes as $box ) { kisaragi_admin_editor_box_row( 'border', $box ); } ?>
		</div>
		<template data-ksg-template><?php kisaragi_admin_editor_box_row( 'border', array( 'name' => '', 'color' => '#c80100', 'extra' => 'solid' ) ); ?></template>
	<?php kisaragi_admin_editor_section_close( __( '＋ ボーダーボックスを追加', 'kisaragi' ), __( 'まだ登録されていません。「追加」から登録してください。', 'kisaragi' ) ); ?>

	<?php kisaragi_admin_editor_section_open( 'icon_boxes', __( 'アイコンボックス', 'kisaragi' ), __( 'ボックスブロックのタイトル前に丸アイコンが付くデザインです。アイコン文字は1〜2文字まで入ります。', 'kisaragi' ), 12, count( $icon_boxes ) ); ?>
		<div class="ksg-ed-rows" data-ksg-rows>
			<?php foreach ( $icon_boxes as $box ) { kisaragi_admin_editor_box_row( 'icon', $box ); } ?>
		</div>
		<template data-ksg-template><?php kisaragi_admin_editor_box_row( 'icon', array( 'name' => '', 'color' => '#d97706', 'extra' => '!' ) ); ?></template>
	<?php kisaragi_admin_editor_section_close( __( '＋ アイコンボックスを追加', 'kisaragi' ), __( 'まだ登録されていません。「追加」から登録してください。', 'kisaragi' ) ); ?>

	<?php kisaragi_admin_editor_section_open( 'balloon_sets', __( 'ふきだしセット', 'kisaragi' ), __( '吹き出しブロックの設定から選ぶと、名前・アイコン画像・色・向きがまとめて反映されます。', 'kisaragi' ), 20, count( $balloon_sets ) ); ?>
		<div class="ksg-ed-rows" data-ksg-rows>
			<?php foreach ( $balloon_sets as $set ) { kisaragi_admin_editor_balloon_row( $set ); } ?>
		</div>
		<template data-ksg-template><?php kisaragi_admin_editor_balloon_row( array( 'name' => '', 'image' => '', 'color' => '#111111', 'side' => 'left' ) ); ?></template>
	<?php kisaragi_admin_editor_section_close( __( '＋ ふきだしセットを追加', 'kisaragi' ), __( 'まだ登録されていません。「追加」から登録してください。', 'kisaragi' ) ); ?>

	<?php kisaragi_admin_editor_section_open( 'editor_font_sizes', __( 'フォントサイズ追加', 'kisaragi' ), __( 'エディタのフォントサイズ選択肢に追加されます。', 'kisaragi' ), 12, count( $font_sizes ) ); ?>
		<div class="ksg-ed-rows" data-ksg-rows>
			<?php foreach ( $font_sizes as $size ) { kisaragi_admin_editor_font_size_row( $size ); } ?>
		</div>
		<template data-ksg-template><?php kisaragi_admin_editor_font_size_row( array( 'name' => '', 'size' => 20 ) ); ?></template>
	<?php kisaragi_admin_editor_section_close( __( '＋ フォントサイズを追加', 'kisaragi' ), __( 'まだ登録されていません。「追加」から登録してください。', 'kisaragi' ) ); ?>

	<section class="ksg-ed-card wb-ui-card">
		<div class="ksg-ed-card__head"><h3><?php esc_html_e( 'ブロックのデフォルト下余白', 'kisaragi' ); ?></h3></div>
		<p class="ksg-ed-desc"><?php esc_html_e( '下余白が未設定のブロック（KISARAGIブロックと段落・見出し等）に適用されます。ブロック個別の「表示設定」が優先されます。', 'kisaragi' ); ?></p>
		<label class="ksg-ed-field"><span><?php esc_html_e( '下余白', 'kisaragi' ); ?></span>
			<select name="ksg_settings[default_block_margin]" data-ksg-margin-select>
				<?php
				$margin_choices = array( '' => __( 'テーマ標準', 'kisaragi' ), '0' => '0em', '0.5' => '0.5em', '1' => '1em', '1.5' => '1.5em', '2' => '2em', '3' => '3em', '4' => '4em', '6' => '6em' );
				foreach ( $margin_choices as $margin_value => $margin_label ) :
					?>
					<option value="<?php echo esc_attr( $margin_value ); ?>"<?php selected( $margin, $margin_value ); ?>><?php echo esc_html( $margin_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<div class="ksg-ed-preview" style="margin-top:14px">
			<div class="ksg-ed-preview__label"><?php esc_html_e( 'プレビュー', 'kisaragi' ); ?></div>
			<div class="ksg-margin-preview__box"><?php esc_html_e( 'ブロックA', 'kisaragi' ); ?></div>
			<div class="ksg-margin-preview__gap" data-ksg-margin-gap style="height:<?php echo esc_attr( '' === $margin ? 28 : (int) round( (float) $margin * 16 ) ); ?>px"><?php echo esc_html( '' === $margin ? __( 'テーマ標準', 'kisaragi' ) : $margin . 'em' ); ?></div>
			<div class="ksg-margin-preview__box"><?php esc_html_e( 'ブロックB', 'kisaragi' ); ?></div>
		</div>
	</section>

	<?php kisaragi_admin_editor_section_open( 'custom_formats', __( 'カスタム書式', 'kisaragi' ), __( 'テキスト選択時のツールバーに追加される書式です。表示名を空にするとクラス名がそのまま表示されます。CSS宣言はワンクリック挿入ボタンも使えます。', 'kisaragi' ), 20, count( $formats ) ); ?>
		<div class="ksg-ed-rows" data-ksg-rows>
			<?php foreach ( $formats as $format ) { kisaragi_admin_editor_format_row( $format ); } ?>
		</div>
		<template data-ksg-template><?php kisaragi_admin_editor_format_row( array( 'label' => '', 'class' => '', 'css' => '' ) ); ?></template>
	<?php kisaragi_admin_editor_section_close( __( '＋ カスタム書式を追加', 'kisaragi' ), __( 'まだ登録されていません。「追加」から登録してください。', 'kisaragi' ) ); ?>

	<div class="ksg-ed-savebar wb-ui-footer-actions">
		<?php submit_button( __( '設定を保存', 'kisaragi' ), 'primary', 'submit', false ); ?>
	</div>
	</form>
	<?php
}
