<?php
/**
 * Plugin Name:       WeBlock Code Highlight
 * Description:       コードをシンタックスハイライト表示するGutenbergブロックを追加する完全無料プラグイン。言語ラベル・ファイル名・行番号・コピーボタン、ライト／ダークテーマに対応。
 * Version:           0.0.4
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * Plugin URI:        https://weblock.works/products/code-highlight/
 * Update URI:        https://weblock.works
 * License:           GPL-2.0-or-later
 * Text Domain:       weblock-code-highlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
define( 'WBCODE_VERSION', '0.0.4' );
define( 'WBCODE_URL', plugin_dir_url( __FILE__ ) );
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
wbcode_update_checker_init( 'code-highlight', __FILE__, WBCODE_VERSION, 'WeBlock Code Highlight' );

/* ---------- Settings ---------- */

/**
 * Default settings.
 *
 * @return array
 */
function wbcode_default_settings() {
	return array(
		'theme'        => 'light',
		'line_numbers' => 1,
		'copy_button'  => 1,
		'font_size'    => 14,
		'font_family'  => 'ui-monospace',
	);
}

/**
 * Current settings merged with defaults.
 *
 * @return array
 */
function wbcode_get_settings() {
	$saved = get_option( 'weblock_code_highlight_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, wbcode_default_settings() );
}

/**
 * Font family presets (key => label + CSS stack).
 *
 * @return array
 */
function wbcode_font_families() {
	return array(
		'ui-monospace' => array(
			'label' => 'ui-monospace（OS標準）',
			'stack' => 'ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace',
		),
		'consolas'     => array(
			'label' => 'Consolas（Windows向け）',
			'stack' => 'Consolas, "Courier New", monospace',
		),
		'menlo'        => array(
			'label' => 'Menlo（Mac向け）',
			'stack' => 'Menlo, Monaco, Consolas, monospace',
		),
		'courier'      => array(
			'label' => 'Courier New',
			'stack' => '"Courier New", Courier, monospace',
		),
	);
}

/**
 * Sanitize callback for the settings form. Every key the form can
 * submit is handled here so nothing is silently dropped on save.
 *
 * @param mixed $input Raw input.
 * @return array Sanitized settings.
 */
function wbcode_sanitize_settings( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$out      = wbcode_get_settings();
	$families = wbcode_font_families();

	$out['theme']        = ( isset( $input['theme'] ) && 'dark' === $input['theme'] ) ? 'dark' : 'light';
	$out['line_numbers'] = empty( $input['line_numbers'] ) ? 0 : 1;
	$out['copy_button']  = empty( $input['copy_button'] ) ? 0 : 1;
	$size                = isset( $input['font_size'] ) ? (int) $input['font_size'] : 14;
	$out['font_size']    = min( 32, max( 10, $size ) );
	$out['font_family']  = ( isset( $input['font_family'] ) && isset( $families[ $input['font_family'] ] ) )
		? $input['font_family']
		: 'ui-monospace';

	return $out;
}

/**
 * Supported languages (Prism language id => display label).
 *
 * @return array
 */
function wbcode_languages() {
	return array(
		'markup'     => 'HTML',
		'css'        => 'CSS',
		'scss'       => 'SCSS',
		'javascript' => 'JavaScript',
		'typescript' => 'TypeScript',
		'php'        => 'PHP',
		'ruby'       => 'Ruby',
		'python'     => 'Python',
		'c'          => 'C',
		'csharp'     => 'C#',
		'cpp'        => 'C++',
		'sql'        => 'SQL',
		'json'       => 'JSON',
		'bash'       => 'Bash',
		'git'        => 'Git',
		'yaml'       => 'YAML',
		'markdown'   => 'Markdown',
		'plaintext'  => 'Plain text',
	);
}

/**
 * Inline CSS that applies the global font settings to every block.
 *
 * @return string
 */
function wbcode_font_css() {
	$s        = wbcode_get_settings();
	$families = wbcode_font_families();
	$stack    = isset( $families[ $s['font_family'] ] ) ? $families[ $s['font_family'] ]['stack'] : $families['ui-monospace']['stack'];
	return '.wbcode{--wbcode-font-size:' . (int) $s['font_size'] . 'px;--wbcode-font-family:' . $stack . ';}';
}

/* ---------- Block ---------- */

/**
 * Register scripts, styles and the block itself.
 */
function wbcode_register_block() {
	wp_register_script(
		'wbcode-prism',
		WBCODE_URL . 'assets/prism/prism.min.js',
		array(),
		WBCODE_VERSION,
		true
	);
	wp_register_style(
		'wbcode-style',
		WBCODE_URL . 'assets/css/code-highlight.css',
		array(),
		WBCODE_VERSION
	);
	wp_add_inline_style( 'wbcode-style', wbcode_font_css() );
	wp_register_script(
		'wbcode-front',
		WBCODE_URL . 'assets/js/code-highlight.js',
		array( 'wbcode-prism' ),
		WBCODE_VERSION,
		true
	);
	wp_register_script(
		'wbcode-playground',
		WBCODE_URL . 'assets/js/playground.js',
		array( 'wbcode-prism' ),
		WBCODE_VERSION,
		true
	);
	wp_register_script(
		'wbcode-block',
		WBCODE_URL . 'assets/js/block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wbcode-prism' ),
		WBCODE_VERSION,
		true
	);
	wp_localize_script(
		'wbcode-block',
		'wbcodeEditorSettings',
		array(
			'settings'  => wbcode_get_settings(),
			'languages' => wbcode_languages(),
		)
	);

	register_block_type(
		'weblock/code-highlight',
		array(
			'editor_script'   => 'wbcode-block',
			'editor_style'    => 'wbcode-style',
			'style'           => 'wbcode-style',
			'render_callback' => 'wbcode_render_block',
			'attributes'      => array(
				'code'        => array(
					'type'    => 'string',
					'default' => '',
				),
				'language'    => array(
					'type'    => 'string',
					'default' => 'markup',
				),
				'filename'    => array(
					'type'    => 'string',
					'default' => '',
				),
				'showLabel'   => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'lineNumbers' => array(
					'type'    => 'string',
					'default' => 'default',
				),
				'copyButton'  => array(
					'type'    => 'string',
					'default' => 'default',
				),
				'theme'       => array(
					'type'    => 'string',
					'default' => 'default',
				),
			),
		)
	);

	register_block_type(
		'weblock/code-playground',
		array(
			'editor_script'   => 'wbcode-block',
			'editor_style'    => 'wbcode-style',
			'style'           => 'wbcode-style',
			'render_callback' => 'wbcode_render_playground',
			'attributes'      => array(
				'html' => array(
					'type'    => 'string',
					'default' => '',
				),
				'css'  => array(
					'type'    => 'string',
					'default' => '',
				),
				'js'   => array(
					'type'    => 'string',
					'default' => '',
				),
			),
		)
	);
}
add_action( 'init', 'wbcode_register_block' );

/**
 * Server-side render: all output is escaped, the saved block data
 * holds the raw code text only (never highlighted HTML).
 *
 * @param array $attributes Block attributes.
 * @return string HTML.
 */
function wbcode_render_block( $attributes ) {
	$settings  = wbcode_get_settings();
	$languages = wbcode_languages();

	$lang = ( isset( $attributes['language'] ) && isset( $languages[ $attributes['language'] ] ) )
		? $attributes['language']
		: 'markup';
	$code       = isset( $attributes['code'] ) ? (string) $attributes['code'] : '';
	$filename   = isset( $attributes['filename'] ) ? trim( (string) $attributes['filename'] ) : '';
	$show_label = ! isset( $attributes['showLabel'] ) || ! empty( $attributes['showLabel'] );

	$theme_attr = isset( $attributes['theme'] ) ? $attributes['theme'] : 'default';
	$theme      = in_array( $theme_attr, array( 'light', 'dark' ), true ) ? $theme_attr : $settings['theme'];

	$ln_attr      = isset( $attributes['lineNumbers'] ) ? $attributes['lineNumbers'] : 'default';
	$line_numbers = 'on' === $ln_attr ? true : ( 'off' === $ln_attr ? false : ! empty( $settings['line_numbers'] ) );

	$cb_attr = isset( $attributes['copyButton'] ) ? $attributes['copyButton'] : 'default';
	$copy    = 'on' === $cb_attr ? true : ( 'off' === $cb_attr ? false : ! empty( $settings['copy_button'] ) );

	wp_enqueue_style( 'wbcode-style' );
	wp_enqueue_script( 'wbcode-prism' );
	wp_enqueue_script( 'wbcode-front' );

	$html = '<div class="wbcode wbcode--' . esc_attr( $theme ) . '">';
	if ( '' !== $filename || $show_label || $copy ) {
		$html .= '<div class="wbcode__header">';
		if ( '' !== $filename ) {
			$html .= '<span class="wbcode__filename">' . esc_html( $filename ) . '</span>';
		}
		if ( $show_label ) {
			$html .= '<span class="wbcode__lang">' . esc_html( $languages[ $lang ] ) . '</span>';
		}
		if ( $copy ) {
			$html .= '<button type="button" class="wbcode__copy" data-wbcode-copy>' . esc_html__( 'コピー', 'weblock-code-highlight' ) . '</button>';
		}
		$html .= '</div>';
	}
	$pre_class = 'wbcode__pre' . ( $line_numbers ? ' line-numbers' : '' );
	$html     .= '<pre class="' . esc_attr( $pre_class ) . '"><code class="language-' . esc_attr( $lang ) . '">' . esc_html( $code ) . '</code></pre>';
	$html     .= '</div>';
	return $html;
}

/* ---------- Code playground block ---------- */

/**
 * Assemble the standalone document executed inside the playground's
 * sandboxed iframe (srcDoc). The CSS and JS parts get their closing
 * tags neutralised ("</style" -> "<\/style", "</script" -> "<\/script")
 * so a literal closing tag inside a string cannot break out of the
 * style/script element of the assembled document; inside a CSS or JS
 * string "<\/style" still reads as "</style", so the code keeps
 * working. The HTML part is inserted as-is on purpose: it is the
 * markup the author wants to run, and it can only ever run inside
 * the sandboxed iframe.
 *
 * @param string $html HTML part.
 * @param string $css  CSS part.
 * @param string $js   JS part.
 * @return string Full HTML document.
 */
function wbcode_playground_document( $html, $css, $js ) {
	$css = str_ireplace( '</style', '<\\/style', (string) $css );
	$js  = str_ireplace( '</script', '<\\/script', (string) $js );

	return '<!DOCTYPE html>' . "\n"
		. '<html><head><meta charset="utf-8"><style>' . "\n"
		. $css . "\n"
		. '</style></head><body>' . "\n"
		. (string) $html . "\n"
		. '<script>' . "\n"
		. $js . "\n"
		. '</script></body></html>';
}

/**
 * Server-side render for the code playground block.
 * Output structure: a tab bar （結果 / HTML / CSS / JS), the result
 * panel holding a sandboxed iframe whose srcDoc is the assembled
 * document, and one code panel per language rendered exactly like
 * the code highlight block (escaped <pre><code>, highlighted on the
 * front end by Prism). All code text is escaped on output; user JS
 * only ever executes inside the sandboxed iframe.
 *
 * @param array $attributes Block attributes.
 * @return string HTML.
 */
function wbcode_render_playground( $attributes ) {
	$settings = wbcode_get_settings();
	$theme    = 'dark' === $settings['theme'] ? 'dark' : 'light';

	$sources = array(
		'html' => array(
			'label'    => 'HTML',
			'language' => 'markup',
			'code'     => isset( $attributes['html'] ) ? (string) $attributes['html'] : '',
		),
		'css'  => array(
			'label'    => 'CSS',
			'language' => 'css',
			'code'     => isset( $attributes['css'] ) ? (string) $attributes['css'] : '',
		),
		'js'   => array(
			'label'    => 'JS',
			'language' => 'javascript',
			'code'     => isset( $attributes['js'] ) ? (string) $attributes['js'] : '',
		),
	);

	wp_enqueue_style( 'wbcode-style' );
	wp_enqueue_script( 'wbcode-prism' );
	wp_enqueue_script( 'wbcode-front' );
	wp_enqueue_script( 'wbcode-playground' );

	$line_numbers = ! empty( $settings['line_numbers'] );
	$copy         = ! empty( $settings['copy_button'] );
	$pre_class    = 'wbcode__pre' . ( $line_numbers ? ' line-numbers' : '' );
	$document     = wbcode_playground_document( $sources['html']['code'], $sources['css']['code'], $sources['js']['code'] );

	$html = '<div class="wbpg wbcode wbcode--' . esc_attr( $theme ) . '" data-wbpg>';
	$html .= '<div class="wbpg__tabs" role="tablist">';
	$html .= '<button type="button" class="wbpg__tab is-active" data-wbpg-tab="result" role="tab" aria-selected="true">' . esc_html__( '結果', 'weblock-code-highlight' ) . '</button>';
	foreach ( $sources as $key => $source ) {
		$html .= '<button type="button" class="wbpg__tab" data-wbpg-tab="' . esc_attr( $key ) . '" role="tab" aria-selected="false">' . esc_html( $source['label'] ) . '</button>';
	}
	$html .= '</div>';

	$html .= '<div class="wbpg__panel wbpg__panel--result" data-wbpg-panel="result" role="tabpanel">';
	$html .= '<iframe class="wbpg__frame" sandbox="allow-scripts" loading="lazy" title="' . esc_attr__( 'コードプレビュー', 'weblock-code-highlight' ) . '" srcdoc="' . esc_attr( $document ) . '"></iframe>';
	$html .= '</div>';

	foreach ( $sources as $key => $source ) {
		$html .= '<div class="wbpg__panel" data-wbpg-panel="' . esc_attr( $key ) . '" role="tabpanel" hidden>';
		$html .= '<div class="wbcode__header">';
		$html .= '<span class="wbcode__lang">' . esc_html( $source['label'] ) . '</span>';
		if ( $copy ) {
			$html .= '<button type="button" class="wbcode__copy" data-wbcode-copy>' . esc_html__( 'コピー', 'weblock-code-highlight' ) . '</button>';
		}
		$html .= '</div>';
		$html .= '<pre class="' . esc_attr( $pre_class ) . '"><code class="language-' . esc_attr( $source['language'] ) . '">' . esc_html( $source['code'] ) . '</code></pre>';
		$html .= '</div>';
	}

	$html .= '</div>';
	return $html;
}

/* ---------- Admin ---------- */

add_action( 'admin_menu', function () {
	add_menu_page(
		'WeBlock Code Highlight',
		'WeBlock Code Highlight',
		'manage_options',
		'weblock-code-highlight',
		'wbcode_admin_page',
		'dashicons-editor-code',
		58
	);
	add_submenu_page( 'weblock-code-highlight', '設定', '設定', 'manage_options', 'weblock-code-highlight', 'wbcode_admin_page' );
} );

add_action( 'admin_init', function () {
	register_setting(
		'wbcode',
		'weblock_code_highlight_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'wbcode_sanitize_settings',
			'default'           => wbcode_default_settings(),
		)
	);
} );

/**
 * Admin assets: shared WeBlock admin UI + plugin tweaks.
 * Only on this plugin's screen.
 *
 * @param string $hook Current admin page hook.
 */
function wbcode_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'weblock-code-highlight' ) ) {
		return;
	}
	wp_enqueue_style(
		'weblock-code-highlight-admin-ui',
		WBCODE_URL . 'assets/admin-ui.css',
		array(),
		WBCODE_VERSION
	);
	wp_enqueue_style(
		'weblock-code-highlight-admin',
		WBCODE_URL . 'assets/admin.css',
		array( 'weblock-code-highlight-admin-ui' ),
		WBCODE_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'wbcode_admin_assets' );

/**
 * Shared admin header: brand bar + page title.
 *
 * @param string $title       Page title.
 * @param string $description Optional description under the title.
 */
function wbcode_admin_header( $title, $description = '' ) {
	?>
	<div class="wb-ui-header">
		<div class="wb-ui-topbar">
			<div class="wb-ui-brand">
				<img class="wb-ui-brand__logo" src="<?php echo esc_url( WBCODE_URL . 'assets/weblock-logo.png?v=' . WBCODE_VERSION ); ?>" alt="WeBlock">
				<span class="wb-ui-brand__sep"></span>
				<span class="wb-ui-brand__name">WeBlock Code Highlight</span>
				<span class="wb-ui-brand__version">v<?php echo esc_html( WBCODE_VERSION ); ?></span>
			</div>
			<nav class="wb-ui-nav" aria-label="WeBlock Code Highlight">
				<a class="wb-ui-nav__link is-active" href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-code-highlight' ) ); ?>" aria-current="page">設定</a>
			</nav>
		</div>
		<div class="wb-ui-header__row">
			<div class="wb-ui-header__main">
				<h1><?php echo esc_html( $title ); ?></h1>
				<?php if ( $description ) : ?>
					<p class="wb-ui-header__desc"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Settings page.
 */
function wbcode_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = wbcode_get_settings();
	?>
	<div class="wrap wb-ui wbcode-admin">
		<?php wbcode_admin_header( '設定', 'コードハイライトブロックの全体デフォルトを設定します。ブロックごとに上書きもできます。' ); ?>
		<?php settings_errors(); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbcode' ); ?>
			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title">表示設定</h2>
					<p class="wb-ui-card__desc">テーマ・行番号・コピーボタンの初期値です。</p>
				</div>
				<table class="form-table">
					<tr><th>デフォルトテーマ</th><td>
						<select name="weblock_code_highlight_settings[theme]">
							<option value="light" <?php selected( $s['theme'], 'light' ); ?>>ライト</option>
							<option value="dark" <?php selected( $s['theme'], 'dark' ); ?>>ダーク</option>
						</select>
					</td></tr>
					<tr><th>行番号</th><td><label class="wb-ui-toggle"><input type="checkbox" name="weblock_code_highlight_settings[line_numbers]" value="1" <?php checked( $s['line_numbers'] ); ?>> <span>デフォルトで行番号を表示する</span></label></td></tr>
					<tr><th>コピーボタン</th><td><label class="wb-ui-toggle"><input type="checkbox" name="weblock_code_highlight_settings[copy_button]" value="1" <?php checked( $s['copy_button'] ); ?>> <span>デフォルトでコピーボタンを表示する</span></label></td></tr>
				</table>
			</div>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title">フォント設定</h2>
					<p class="wb-ui-card__desc">コード表示に使うフォントの大きさと種類です。</p>
				</div>
				<table class="form-table">
					<tr><th>フォントサイズ</th><td>
						<input type="number" name="weblock_code_highlight_settings[font_size]" value="<?php echo esc_attr( $s['font_size'] ); ?>" min="10" max="32" step="1"> px
						<p class="wb-ui-desc-text">10〜32pxの範囲で指定できます。</p>
					</td></tr>
					<tr><th>フォントファミリー</th><td>
						<select name="weblock_code_highlight_settings[font_family]">
							<?php foreach ( wbcode_font_families() as $key => $family ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $s['font_family'], $key ); ?>><?php echo esc_html( $family['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</td></tr>
				</table>
			</div>

			<?php submit_button( '設定を保存' ); ?>
		</form>
	</div>
	<?php
}

/**
 * Unified admin menu: keep only the top-level sidebar entry visible.
 * The submenus are hidden with CSS (NOT remove_submenu_page, which can
 * unregister pages and make them inaccessible); page navigation
 * happens through the header tabs.
 */
function wbcode_admin_menu_css() {
	echo '<style>#toplevel_page_weblock-code-highlight .wp-submenu { display: none !important; }</style>';
}
add_action( 'admin_head', 'wbcode_admin_menu_css' );
