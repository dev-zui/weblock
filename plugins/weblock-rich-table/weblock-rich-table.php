<?php
/**
 * Plugin Name:       WeBlock Rich Table
 * Description:       表（テーブル）ブロック。罫線・背景・見出し・スマホ表示を設定でき、入力した表を棒・折れ線・円など13種類のグラフに変換できます。完全無料。
 * Version:           0.0.6
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * Plugin URI:        https://weblock.works/products/rich-table/
 * Update URI:        https://weblock.works
 * License:           GPL-2.0-or-later
 * Text Domain:       weblock-rich-table
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
define( 'WEBLOCK_RICH_TABLE_VERSION', '0.0.6' );
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_rich_table_update_checker_init( 'rich-table', __FILE__, WEBLOCK_RICH_TABLE_VERSION, 'WeBlock Rich Table' );

add_action( 'init', function () {
	wp_register_script(
		'wbrt-chart',
		plugins_url( 'assets/js/chart.js', __FILE__ ),
		array(),
		WEBLOCK_RICH_TABLE_VERSION,
		true
	);
	wp_register_style(
		'wbrt-style',
		plugins_url( 'assets/css/style.css', __FILE__ ),
		array(),
		WEBLOCK_RICH_TABLE_VERSION
	);
	wp_register_script(
		'wbrt-editor',
		plugins_url( 'assets/js/editor.js', __FILE__ ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wbrt-chart' ),
		WEBLOCK_RICH_TABLE_VERSION,
		true
	);
	register_block_type( 'weblock/rich-table', array(
		'editor_script'   => 'wbrt-editor',
		'style'           => 'wbrt-style',
		'script'          => 'wbrt-chart',
		'render_callback' => 'wbrt_render',
		'attributes'      => array(
			'cells'         => array( 'type' => 'array', 'default' => array() ),
			'headerRow'     => array( 'type' => 'boolean', 'default' => true ),
			'headerCol'     => array( 'type' => 'boolean', 'default' => true ),
			'zebra'         => array( 'type' => 'boolean', 'default' => false ),
			'headerNoWrap'  => array( 'type' => 'boolean', 'default' => true ),
			'fixedLayout'   => array( 'type' => 'boolean', 'default' => false ),
			'symbolIcons'   => array( 'type' => 'boolean', 'default' => true ),
			'align'         => array( 'type' => 'string', 'default' => 'left' ),
			'borderWidth'   => array( 'type' => 'number', 'default' => 1 ),
			'borderColor'   => array( 'type' => 'string', 'default' => '#e3e7ee' ),
			'headerBg'      => array( 'type' => 'string', 'default' => '#f7f8fa' ),
			'headerColor'   => array( 'type' => 'string', 'default' => '#16181d' ),
			'caption'       => array( 'type' => 'string', 'default' => '' ),
			'mobileScroll'  => array( 'type' => 'boolean', 'default' => true ),
			'mobileStack'   => array( 'type' => 'boolean', 'default' => false ),
			'chartType'     => array( 'type' => 'string', 'default' => 'none' ),
			'chartLegend'   => array( 'type' => 'boolean', 'default' => true ),
			'chartPosition' => array( 'type' => 'string', 'default' => 'below' ),
		),
	) );
} );

function wbrt_chart_config( $a ) {
	$cells     = $a['cells'];
	$start_row = ! empty( $a['headerRow'] ) ? 1 : 0;
	$start_col = ! empty( $a['headerCol'] ) ? 1 : 0;
	$labels    = array();
	for ( $r = $start_row; $r < count( $cells ); $r++ ) {
		$labels[] = (string) ( $cells[ $r ][0] ?? '' );
	}
	$datasets = array();
	$cols     = count( $cells[0] ?? array() );
	for ( $c = $start_col; $c < $cols; $c++ ) {
		$data = array();
		for ( $r = $start_row; $r < count( $cells ); $r++ ) {
			$num    = preg_replace( '/[^0-9.\-]/', '', (string) ( $cells[ $r ][ $c ] ?? '' ) );
			$data[] = is_numeric( $num ) ? (float) $num : 0;
		}
		$datasets[] = array(
			'label' => ! empty( $a['headerRow'] ) ? (string) ( $cells[0][ $c ] ?? '' ) : '系列' . ( $c + 1 ),
			'data'  => $data,
		);
	}
	return array(
		'type'     => $a['chartType'],
		'labels'   => $labels,
		'datasets' => $datasets,
		'legend'   => ! empty( $a['chartLegend'] ),
	);
}

function wbrt_symbol_colors() {
	$defaults = array(
		'double_circle' => '#c80100',
		'circle'        => '#1a9e6b',
		'triangle'      => '#f2a900',
		'cross'         => '#5b6472',
		'star'          => '#f2a900',
		'check'         => '#1a9e6b',
	);
	$saved = get_option( 'wbrt_settings', array() );
	foreach ( $defaults as $key => $value ) {
		if ( ! empty( $saved[ $key ] ) && sanitize_hex_color( $saved[ $key ] ) ) {
			$defaults[ $key ] = sanitize_hex_color( $saved[ $key ] );
		}
	}
	return $defaults;
}

function wbrt_symbol_icon( $symbol ) {
	$c     = wbrt_symbol_colors();
	$icons = array(
		'◎' => '<svg class="wbrt-icon" viewBox="0 0 24 24" width="22" height="22" aria-label="◎"><circle cx="12" cy="12" r="10" fill="none" stroke="' . $c['double_circle'] . '" stroke-width="2.5"/><circle cx="12" cy="12" r="4.5" fill="' . $c['double_circle'] . '"/></svg>',
		'○' => '<svg class="wbrt-icon" viewBox="0 0 24 24" width="22" height="22" aria-label="○"><circle cx="12" cy="12" r="9" fill="none" stroke="' . $c['circle'] . '" stroke-width="2.5"/></svg>',
		'◯' => '<svg class="wbrt-icon" viewBox="0 0 24 24" width="22" height="22" aria-label="○"><circle cx="12" cy="12" r="9" fill="none" stroke="' . $c['circle'] . '" stroke-width="2.5"/></svg>',
		'△' => '<svg class="wbrt-icon" viewBox="0 0 24 24" width="22" height="22" aria-label="△"><path d="M12 3 L22 20 L2 20 Z" fill="none" stroke="' . $c['triangle'] . '" stroke-width="2.5" stroke-linejoin="round"/></svg>',
		'×' => '<svg class="wbrt-icon" viewBox="0 0 24 24" width="22" height="22" aria-label="×"><path d="M5 5 L19 19 M19 5 L5 19" stroke="' . $c['cross'] . '" stroke-width="2.5" stroke-linecap="round"/></svg>',
		'✕' => '<svg class="wbrt-icon" viewBox="0 0 24 24" width="22" height="22" aria-label="×"><path d="M5 5 L19 19 M19 5 L5 19" stroke="' . $c['cross'] . '" stroke-width="2.5" stroke-linecap="round"/></svg>',
		'★' => '<svg class="wbrt-icon" viewBox="0 0 24 24" width="22" height="22" aria-label="★"><path d="M12 2l3 6.6 7.2.8-5.3 4.9 1.4 7.1L12 17.9l-6.3 3.5 1.4-7.1L1.8 9.4 9 8.6z" fill="' . $c['star'] . '"/></svg>',
		'✓' => '<svg class="wbrt-icon" viewBox="0 0 24 24" width="22" height="22" aria-label="✓"><path d="M4 12.5 L10 18 L20 6" fill="none" stroke="' . $c['check'] . '" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>',
	);
	return $icons[ $symbol ] ?? null;
}

function wbrt_render_cell( $cell, $use_icons ) {
	$cell = trim( (string) $cell );
	if ( $use_icons ) {
		$icon = wbrt_symbol_icon( $cell );
		if ( $icon ) {
			return '<span class="wbrt-symbol">' . $icon . '</span>';
		}
		// Symbol + short note, e.g. "○（一部）"
		if ( preg_match( '/^(◎|○|◯|△|×|✕|★|✓)(.+)$/u', $cell, $m ) && mb_strlen( $m[2] ) <= 12 ) {
			$icon = wbrt_symbol_icon( $m[1] );
			if ( $icon ) {
				return '<span class="wbrt-symbol">' . $icon . '<span class="wbrt-symbol-note">' . esc_html( trim( $m[2] ) ) . '</span></span>';
			}
		}
	}
	return esc_html( $cell );
}

function wbrt_render( $a ) {
	$cells = $a['cells'] ?? array();
	if ( ! $cells ) {
		return '';
	}
	$border = (int) $a['borderWidth'] . 'px solid ' . sanitize_hex_color( $a['borderColor'] );
	$align  = in_array( $a['align'], array( 'left', 'center', 'right' ), true ) ? $a['align'] : 'left';

	ob_start();
	$classes = 'wbrt-wrap' . ( ! empty( $a['mobileStack'] ) ? ' wbrt-stack' : '' );
	echo '<div class="' . esc_attr( $classes ) . '">';

	$chart_html = '';
	if ( 'none' !== $a['chartType'] ) {
		$config     = wbrt_chart_config( $a );
		$chart_html = '<canvas class="wbrt-chart" data-wbrt="' . esc_attr( wp_json_encode( $config ) ) . '"></canvas>';
	}

	$table_html = '';
	if ( 'chart-only' !== $a['chartPosition'] || 'none' === $a['chartType'] ) {
		$table_html .= ! empty( $a['mobileScroll'] ) && empty( $a['mobileStack'] ) ? '<div class="wbrt-scroll">' : '';
		$table_html .= '<table class="wbrt-table"' . ( ! empty( $a['fixedLayout'] ) ? ' style="table-layout:fixed"' : '' ) . '>';
		if ( ! empty( $a['caption'] ) ) {
			$table_html .= '<caption class="wbrt-caption">' . esc_html( $a['caption'] ) . '</caption>';
		}
		$table_html .= '<tbody>';
		foreach ( $cells as $r => $row ) {
			$table_html .= '<tr>';
			foreach ( (array) $row as $c => $cell ) {
				$is_header = ( ! empty( $a['headerRow'] ) && 0 === $r ) || ( ! empty( $a['headerCol'] ) && 0 === $c );
				$style     = 'border:' . $border . ';text-align:' . $align . ';';
				if ( $is_header ) {
					$style .= 'background:' . sanitize_hex_color( $a['headerBg'] ) . ';color:' . sanitize_hex_color( $a['headerColor'] ) . ';font-weight:700;' . ( ! empty( $a['headerNoWrap'] ) ? 'white-space:nowrap;' : '' );
				} elseif ( ! empty( $a['zebra'] ) && 0 === $r % 2 ) {
					$style .= 'background:#fafbfc;';
				}
				$label = '';
				if ( ! empty( $a['headerRow'] ) && $r > 0 && isset( $cells[0][ $c ] ) ) {
					$label = ' data-label="' . esc_attr( $cells[0][ $c ] ) . '"';
				}
				$tag         = $is_header ? 'th' : 'td';
				$table_html .= '<' . $tag . $label . ' style="' . esc_attr( $style ) . '">' . wbrt_render_cell( $cell, ! isset( $a['symbolIcons'] ) || ! empty( $a['symbolIcons'] ) ) . '</' . $tag . '>';
			}
			$table_html .= '</tr>';
		}
		$table_html .= '</tbody></table>';
		$table_html .= ! empty( $a['mobileScroll'] ) && empty( $a['mobileStack'] ) ? '</div>' : '';
	}

	if ( 'toggle' === $a['chartPosition'] && $chart_html ) {
		$id = 'wbrt-' . wp_unique_id();
		echo '<div class="wbrt-toggle"><button type="button" class="is-active" data-wbrt-tab="' . esc_attr( $id ) . '-table">表</button><button type="button" data-wbrt-tab="' . esc_attr( $id ) . '-chart">グラフ</button></div>';
		echo '<div id="' . esc_attr( $id ) . '-table">' . $table_html . '</div>'; // phpcs:ignore
		echo '<div id="' . esc_attr( $id ) . '-chart" hidden>' . $chart_html . '</div>'; // phpcs:ignore
		echo '<script>document.querySelectorAll("[data-wbrt-tab]").forEach(function(b){b.addEventListener("click",function(){var t=b.getAttribute("data-wbrt-tab");b.parentNode.querySelectorAll("button").forEach(function(x){x.classList.toggle("is-active",x===b);document.getElementById(x.getAttribute("data-wbrt-tab")).hidden=x!==b;});if(window.wbrtInit)window.wbrtInit(document.getElementById(t));});});</script>';
	} elseif ( 'above' === $a['chartPosition'] || 'chart-only' === $a['chartPosition'] ) {
		echo $chart_html . $table_html; // phpcs:ignore
	} else {
		echo $table_html . $chart_html; // phpcs:ignore
	}
	echo '</div>';
	return ob_get_clean();
}

add_action( 'admin_menu', function () {
	add_options_page( 'WeBlock Rich Table', 'WeBlock Rich Table', 'manage_options', 'weblock-rich-table', 'wbrt_settings_page' );
} );
add_action( 'admin_init', function () {
	register_setting( 'wbrt_settings_group', 'wbrt_settings', function ( $input ) {
		$out = array();
		foreach ( array( 'double_circle', 'circle', 'triangle', 'cross', 'star', 'check' ) as $key ) {
			$out[ $key ] = sanitize_hex_color( $input[ $key ] ?? '' ) ?: '';
		}
		return $out;
	} );
} );
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( (string) $hook, 'weblock-rich-table' ) ) {
		return;
	}
	wp_enqueue_style(
		'weblock-admin-ui',
		plugins_url( 'assets/admin-ui.css', __FILE__ ),
		array(),
		WEBLOCK_RICH_TABLE_VERSION
	);
	wp_enqueue_style(
		'weblock-rich-table-admin',
		plugins_url( 'assets/css/admin.css', __FILE__ ),
		array( 'weblock-admin-ui' ),
		WEBLOCK_RICH_TABLE_VERSION
	);
} );

/**
 * Shared admin header: brand bar with navigation + page title.
 *
 * @param string $title       Page title.
 * @param string $description Optional description under the title.
 */
function wbrt_admin_header( $title, $description = '' ) {
	?>
	<div class="wb-ui-header">
		<div class="wb-ui-topbar">
			<div class="wb-ui-brand">
				<img class="wb-ui-brand__logo" src="<?php echo esc_url( plugins_url( 'assets/weblock-logo.png?v=' . WEBLOCK_RICH_TABLE_VERSION, __FILE__ ) ); ?>" alt="WeBlock">
				<span class="wb-ui-brand__sep"></span>
				<span class="wb-ui-brand__name">WeBlock Rich Table</span>
				<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_RICH_TABLE_VERSION ); ?></span>
			</div>
			<nav class="wb-ui-nav" aria-label="WeBlock Rich Table">
				<a class="wb-ui-nav__link is-active" href="<?php echo esc_url( admin_url( 'options-general.php?page=weblock-rich-table' ) ); ?>" aria-current="page">設定</a>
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

function wbrt_settings_page() {
	$colors = wbrt_symbol_colors();
	$labels = array(
		'double_circle' => '◎ 二重丸の色',
		'circle'        => '○ 丸の色',
		'triangle'      => '△ 三角の色',
		'cross'         => '× バツの色',
		'star'          => '★ 星の色',
		'check'         => '✓ チェックの色',
	);
	?>
	<div class="wrap wb-ui">
		<?php wbrt_admin_header( '設定', 'セルの ◎○×△★✓ アイコンの色を設定できます。' ); ?>
		<?php settings_errors(); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbrt_settings_group' ); ?>
			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title">アイコンの色</h2>
					<p class="wb-ui-card__desc">表のセルに ◎○×△★✓ だけを入力すると、ここで設定した色のアイコンで表示されます。</p>
				</div>
			<table class="form-table">
				<?php foreach ( $labels as $key => $label ) : ?>
				<tr>
					<th><?php echo esc_html( $label ); ?></th>
					<td>
						<span class="wbrt-color-field">
							<?php echo wbrt_symbol_icon( array_search( $key, array( '◎' => 'double_circle', '○' => 'circle', '△' => 'triangle', '×' => 'cross', '★' => 'star', '✓' => 'check' ), true ) ); // phpcs:ignore ?>
							<input type="color" class="wbrt-color-input" name="wbrt_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $colors[ $key ] ); ?>">
							<input type="text" class="wbrt-color-hex" value="<?php echo esc_attr( $colors[ $key ] ); ?>" readonly>
						</span>
					</td>
				</tr>
				<?php endforeach; ?>
			</table>
			</div>
			<div class="wb-ui-footer-actions">
				<?php submit_button(); ?>
			</div>
		</form>
	</div>
	<?php
}
