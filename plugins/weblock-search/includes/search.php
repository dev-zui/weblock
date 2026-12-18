<?php
/**
 * Search form + results rendering (block / shortcode shared).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalise block/shortcode attributes.
 *
 * @param array $atts Raw attributes.
 * @return array
 */
function weblock_search_atts( $atts ) {
	$defaults = array(
		'post_type'     => 'post',
		'taxonomy'      => '',
		'meta_key'      => '',
		'control'       => 'checkbox',
		'show_keyword'  => true,
		'show_date'     => false,
		'show_taxonomy' => true,
		'show_meta'     => true,
		'show_all'      => false,
		'per_page'      => 12,
		'title'         => '',
		'display'       => 'inline',
	);
	$atts = array_merge( $defaults, is_array( $atts ) ? $atts : array() );

	$atts['post_type'] = sanitize_key( $atts['post_type'] );
	if ( ! post_type_exists( $atts['post_type'] ) ) {
		$atts['post_type'] = 'post';
	}
	$atts['taxonomy'] = sanitize_key( $atts['taxonomy'] );
	if ( $atts['taxonomy'] && ! taxonomy_exists( $atts['taxonomy'] ) ) {
		$atts['taxonomy'] = '';
	}
	$atts['meta_key'] = sanitize_text_field( $atts['meta_key'] );
	$atts['control']  = in_array( $atts['control'], array( 'checkbox', 'radio', 'select' ), true ) ? $atts['control'] : 'checkbox';
	$atts['per_page'] = max( 1, min( 100, (int) $atts['per_page'] ) );
	$atts['title']    = sanitize_text_field( $atts['title'] );
	$atts['display']  = in_array( $atts['display'], array( 'inline', 'modal' ), true ) ? $atts['display'] : 'inline';

	foreach ( array( 'show_keyword', 'show_date', 'show_taxonomy', 'show_meta', 'show_all' ) as $flag ) {
		$atts[ $flag ] = filter_var( $atts[ $flag ], FILTER_VALIDATE_BOOLEAN );
	}

	return $atts;
}

/**
 * Distinct meta values for a post type (for filter choices).
 *
 * @param string $post_type Post type.
 * @param string $meta_key  Meta key.
 * @return string[]
 */
function weblock_search_meta_values( $post_type, $meta_key ) {
	global $wpdb;
	$cache_key = 'wb_search_meta_' . md5( $post_type . '|' . $meta_key );
	$values    = wp_cache_get( $cache_key, 'weblock-search' );
	if ( false !== $values ) {
		return $values;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$values = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm
			 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status = 'publish'
			 AND pm.meta_value <> ''
			 ORDER BY pm.meta_value ASC LIMIT 100",
			$meta_key,
			$post_type
		)
	);
	$values = array_map( 'strval', (array) $values );
	wp_cache_set( $cache_key, $values, 'weblock-search', HOUR_IN_SECONDS );
	return $values;
}

/**
 * Read + sanitise submitted GET parameters.
 *
 * @return array{q:string,tax:string[],meta:string[],from:string,to:string,submitted:bool}
 */
function weblock_search_params() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public GET search form.
	$q    = isset( $_GET['wb_q'] ) ? sanitize_text_field( wp_unslash( $_GET['wb_q'] ) ) : '';
	$tax  = isset( $_GET['wb_tax'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_GET['wb_tax'] ) ) : array();
	$meta = isset( $_GET['wb_meta'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_GET['wb_meta'] ) ) : array();
	$from = isset( $_GET['wb_from'] ) ? sanitize_text_field( wp_unslash( $_GET['wb_from'] ) ) : '';
	$to   = isset( $_GET['wb_to'] ) ? sanitize_text_field( wp_unslash( $_GET['wb_to'] ) ) : '';
	$sent = isset( $_GET['wb_search'] );
	// phpcs:enable
	$date = static function ( $v ) {
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
	};
	return array(
		'q'         => $q,
		'tax'       => array_values( array_filter( $tax ) ),
		'meta'      => array_values( array_filter( $meta ) ),
		'from'      => $date( $from ),
		'to'        => $date( $to ),
		'submitted' => $sent,
	);
}

/**
 * Render one filter control group (checkbox / radio / select).
 *
 * @param string   $name    Input name base (wb_tax / wb_meta).
 * @param string   $label   Group label.
 * @param array    $options Value => label.
 * @param string[] $selected Selected values.
 * @param string   $control checkbox|radio|select.
 */
function weblock_search_control( $name, $label, $options, $selected, $control ) {
	if ( ! $options ) {
		return;
	}
	echo '<fieldset class="wb-search__group">';
	echo '<legend class="wb-search__label">' . esc_html( $label ) . '</legend>';
	if ( 'select' === $control ) {
		echo '<select class="wb-search__select" name="' . esc_attr( $name ) . '[]">';
		echo '<option value="">' . esc_html__( 'すべて', 'weblock-search' ) . '</option>';
		foreach ( $options as $value => $text ) {
			printf(
				'<option value="%s"%s>%s</option>',
				esc_attr( $value ),
				selected( in_array( (string) $value, $selected, true ), true, false ),
				esc_html( $text )
			);
		}
		echo '</select>';
	} else {
		echo '<div class="wb-search__choices">';
		foreach ( $options as $value => $text ) {
			$checked = in_array( (string) $value, $selected, true );
			printf(
				'<label class="wb-search__choice"><input type="%s" name="%s[]" value="%s"%s> %s</label>',
				esc_attr( $control ),
				esc_attr( $name ),
				esc_attr( $value ),
				checked( $checked, true, false ),
				esc_html( $text )
			);
		}
		echo '</div>';
	}
	echo '</fieldset>';
}

/**
 * Render the search form and (after submit / show_all) the results.
 *
 * @param array $atts Block/shortcode attributes.
 * @return string
 */
function weblock_search_render( $atts ) {
	$atts   = weblock_search_atts( $atts );
	$params = weblock_search_params();
	wp_enqueue_style( 'weblock-search' );

	$wb_path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '/';
	$action = home_url( $wb_path ? $wb_path : '/' );
	ob_start();
	$wb_modal = ( 'modal' === $atts['display'] );
	if ( $wb_modal ) :
		$wb_modal_id = 'wb-search-modal-' . wp_unique_id();
	?>
	<button type="button" class="wb-search__open" data-wb-search-open="<?php echo esc_attr( $wb_modal_id ); ?>" aria-label="<?php esc_attr_e( '検索を開く', 'weblock-search' ); ?>">
		<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><line x1="16.5" y1="16.5" x2="21" y2="21"></line></svg>
	</button>
	<div class="wb-search__overlay" id="<?php echo esc_attr( $wb_modal_id ); ?>" hidden>
		<div class="wb-search__dialog" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( '検索', 'weblock-search' ); ?>">
			<button type="button" class="wb-search__close" data-wb-search-close aria-label="<?php esc_attr_e( '閉じる', 'weblock-search' ); ?>">×</button>
	<?php endif; ?>
	<div class="wb-search">
		<?php if ( $atts['title'] ) : ?>
			<h2 class="wb-search__title"><?php echo esc_html( $atts['title'] ); ?></h2>
		<?php endif; ?>
		<form class="wb-search__form" method="get" action="<?php echo esc_url( $action ); ?>" role="search" data-wb-search-form data-post-type="<?php echo esc_attr( $atts['post_type'] ); ?>" data-taxonomy="<?php echo esc_attr( $atts['taxonomy'] ); ?>" data-meta-key="<?php echo esc_attr( $atts['meta_key'] ); ?>">
			<input type="hidden" name="wb_search" value="1">
			<?php if ( $atts['show_keyword'] ) : ?>
				<div class="wb-search__group">
					<label class="wb-search__label" for="wb-search-q"><?php esc_html_e( 'キーワード', 'weblock-search' ); ?></label>
					<input class="wb-search__input" id="wb-search-q" type="search" name="wb_q" value="<?php echo esc_attr( $params['q'] ); ?>" placeholder="<?php esc_attr_e( 'キーワードを入力', 'weblock-search' ); ?>">
				</div>
			<?php endif; ?>
			<?php
			if ( $atts['show_taxonomy'] && $atts['taxonomy'] ) {
				$taxonomy = get_taxonomy( $atts['taxonomy'] );
				$terms    = get_terms(
					array(
						'taxonomy'   => $atts['taxonomy'],
						'hide_empty' => true,
					)
				);
				$options  = array();
				if ( ! is_wp_error( $terms ) ) {
					foreach ( $terms as $term ) {
						$options[ $term->slug ] = $term->name;
					}
				}
				weblock_search_control( 'wb_tax', $taxonomy ? $taxonomy->labels->singular_name : $atts['taxonomy'], $options, $params['tax'], $atts['control'] );
			}
			if ( $atts['show_meta'] && $atts['meta_key'] ) {
				$options = array();
				foreach ( weblock_search_meta_values( $atts['post_type'], $atts['meta_key'] ) as $value ) {
					$options[ $value ] = $value;
				}
				weblock_search_control( 'wb_meta', __( 'カテゴリ', 'weblock-search' ), $options, $params['meta'], $atts['control'] );
			}
			?>
			<?php if ( $atts['show_date'] ) : ?>
				<fieldset class="wb-search__group">
					<legend class="wb-search__label"><?php esc_html_e( '期間', 'weblock-search' ); ?></legend>
					<div class="wb-search__dates">
						<input class="wb-search__input" type="date" name="wb_from" value="<?php echo esc_attr( $params['from'] ); ?>" aria-label="<?php esc_attr_e( '開始日', 'weblock-search' ); ?>">
						<span aria-hidden="true">〜</span>
						<input class="wb-search__input" type="date" name="wb_to" value="<?php echo esc_attr( $params['to'] ); ?>" aria-label="<?php esc_attr_e( '終了日', 'weblock-search' ); ?>">
					</div>
				</fieldset>
			<?php endif; ?>
			<div class="wb-search__actions">
				<button class="wb-search__submit" type="submit"><?php esc_html_e( '検索する', 'weblock-search' ); ?><?php if ( weblock_search_realtime_enabled() ) : ?><span class="wb-search__count-num" data-wb-search-count></span><?php endif; ?></button>
				<?php if ( $params['submitted'] ) : ?>
					<a class="wb-search__clear" href="<?php echo esc_url( $action ); ?>"><?php esc_html_e( '条件をクリア', 'weblock-search' ); ?></a>
				<?php endif; ?>
			</div>
		</form>

		<?php
		if ( $params['submitted'] || $atts['show_all'] ) {
			$query_args = array(
				'post_type'      => $atts['post_type'],
				'post_status'    => 'publish',
				'posts_per_page' => $atts['per_page'],
				'orderby'        => 'date',
				'order'          => 'DESC',
			);
			if ( $params['q'] ) {
				$query_args['s'] = $params['q'];
			}
			if ( $atts['taxonomy'] && $params['tax'] ) {
				$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => $atts['taxonomy'],
						'field'    => 'slug',
						'terms'    => $params['tax'],
					),
				);
			}
			if ( $atts['meta_key'] && $params['meta'] ) {
				$query_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'     => $atts['meta_key'],
						'value'   => $params['meta'],
						'compare' => 'IN',
					),
				);
			}
			if ( $params['from'] || $params['to'] ) {
				$range = array( 'inclusive' => true );
				if ( $params['from'] ) {
					$range['after'] = $params['from'];
				}
				if ( $params['to'] ) {
					$range['before'] = $params['to'] . ' 23:59:59';
				}
				$query_args['date_query'] = array( $range );
			}

			$query = new WP_Query( $query_args );
			echo '<div class="wb-search__results">';
			printf(
				'<p class="wb-search__count">%s</p>',
				esc_html(
					sprintf(
						/* translators: %d: number of results. */
						__( '%d件見つかりました', 'weblock-search' ),
						(int) $query->found_posts
					)
				)
			);
			if ( $query->have_posts() ) {
				echo '<div class="wb-search__grid">';
				while ( $query->have_posts() ) {
					$query->the_post();
					?>
					<article class="wb-search__card">
						<a class="wb-search__card-link" href="<?php the_permalink(); ?>">
							<?php if ( has_post_thumbnail() ) : ?>
								<span class="wb-search__thumb"><?php the_post_thumbnail( 'medium_large' ); ?></span>
							<?php endif; ?>
							<span class="wb-search__card-title"><?php the_title(); ?></span>
							<span class="wb-search__card-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 40, '…' ) ); ?></span>
						</a>
					</article>
					<?php
				}
				echo '</div>';
				wp_reset_postdata();
			} else {
				echo '<p class="wb-search__empty">' . esc_html__( '条件に合う記事が見つかりませんでした。条件を変えてお試しください。', 'weblock-search' ) . '</p>';
			}
			echo '</div>';
		}
		?>
	</div>
	<?php if ( $wb_modal ) : ?>
		</div>
	</div>
	<script>
	(function(){var o=document.getElementById(<?php echo wp_json_encode( $wb_modal_id ); ?>);if(!o)return;var open=function(){o.hidden=false;document.body.style.overflow='hidden';var i=o.querySelector('input[type="search"]');if(i)i.focus();};var close=function(){o.hidden=true;document.body.style.overflow='';};document.querySelectorAll('[data-wb-search-open="'+o.id+'"]').forEach(function(b){b.addEventListener('click',open);});o.querySelector('[data-wb-search-close]').addEventListener('click',close);o.addEventListener('click',function(e){if(e.target===o)close();});document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!o.hidden)close();});<?php if ( $params['submitted'] ) : ?>open();<?php endif; ?>})();
	</script>
	<?php endif; ?>
	<?php if ( weblock_search_realtime_enabled() ) : ?>
	<script>
	(function(){document.querySelectorAll('[data-wb-search-form]').forEach(function(form){if(form.dataset.wbBound)return;form.dataset.wbBound='1';var out=form.querySelector('[data-wb-search-count]');if(!out)return;var timer;var update=function(){var fd=new FormData(form);fd.append('action','weblock_search_count');fd.append('post_type',form.dataset.postType||'post');fd.append('taxonomy',form.dataset.taxonomy||'');fd.append('meta_key',form.dataset.metaKey||'');fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){if(j&&j.success)out.textContent='（'+j.data.count+'）';}).catch(function(){});};form.addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(update,300);});form.addEventListener('change',update);update();});})();
	</script>
	<?php endif; ?>
	<?php
	return ob_get_clean();
}
