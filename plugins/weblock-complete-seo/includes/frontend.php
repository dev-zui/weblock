<?php
/**
 * Front-end output: title, meta, OGP, canonical, robots, schema,
 * tracking tags, custom code, breadcrumb shortcode.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_seo_post_meta( $post_id, $key ) {
	return (string) get_post_meta( $post_id, '_wbcs_' . $key, true );
}

function weblock_seo_current_title() {
	if ( is_front_page() ) {
		$home = weblock_seo_setting( 'home_title' );
		if ( $home ) {
			return $home;
		}
		// No custom home title: fall back to "Site name ｜ Tagline",
		// whether the front page is a static page or the latest posts.
		$site_name = get_bloginfo( 'name' );
		$tagline   = get_bloginfo( 'description' );
		if ( $tagline ) {
			return $site_name . ' ' . weblock_seo_setting( 'title_separator' ) . ' ' . $tagline;
		}
		return $site_name;
	}
	if ( is_singular() ) {
		$custom = weblock_seo_post_meta( get_the_ID(), 'title' );
		if ( $custom ) {
			return set_url_scheme( $custom, 'https' );
		}
	}
	$vars = array(
		'title'     => '',
		'site_name' => get_bloginfo( 'name' ),
		'sep'       => weblock_seo_setting( 'title_separator' ),
		'tagline'   => get_bloginfo( 'description' ),
	);
	// wp_get_document_title already contains site name; use raw title part.
	if ( is_singular() ) {
		$vars['title'] = get_the_title();
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$vars['title'] = single_term_title( '', false );
	} elseif ( is_post_type_archive() ) {
		$vars['title'] = post_type_archive_title( '', false );
	} elseif ( is_search() ) {
		$vars['title'] = sprintf( '「%s」の検索結果', get_search_query() );
	} elseif ( is_404() ) {
		$vars['title'] = 'ページが見つかりません';
	} elseif ( is_author() ) {
		$vars['title'] = get_the_author();
	} elseif ( is_date() ) {
		$vars['title'] = get_the_date();
	} elseif ( is_front_page() || is_home() ) {
		$vars['title'] = get_bloginfo( 'name' );
	}
	$title = weblock_seo_format( weblock_seo_setting( 'title_format' ), $vars );
	// Avoid "SiteName ｜ SiteName" on the front page.
	if ( ( is_front_page() || is_home() ) && false !== strpos( $title, get_bloginfo( 'name' ) ) ) {
		$parts = array_filter( array_map( 'trim', explode( weblock_seo_setting( 'title_separator' ), $title ) ) );
		$title = implode( ' ' . weblock_seo_setting( 'title_separator' ) . ' ', array_unique( $parts ) );
		if ( get_bloginfo( 'description' ) && $title === get_bloginfo( 'name' ) ) {
			$title .= ' ' . weblock_seo_setting( 'title_separator' ) . ' ' . get_bloginfo( 'description' );
		}
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'weblock_seo_current_title', 20 );

function weblock_seo_current_description() {
	if ( is_singular() ) {
		$custom = weblock_seo_post_meta( get_the_ID(), 'description' );
		if ( $custom ) {
			return set_url_scheme( $custom, 'https' );
		}
		$excerpt = get_the_excerpt();
		if ( $excerpt ) {
			return weblock_seo_format(
				weblock_seo_setting( 'description_format' ),
				array(
					'excerpt'   => wp_trim_words( wp_strip_all_tags( $excerpt ), 60, '…' ),
					'title'     => get_the_title(),
					'site_name' => get_bloginfo( 'name' ),
				)
			);
		}
	}
	$default = weblock_seo_setting( 'meta_description' );
	if ( $default ) {
		return $default;
	}
	return get_bloginfo( 'description' );
}

function weblock_seo_current_url() {
	if ( is_singular() ) {
		$custom = weblock_seo_post_meta( get_the_ID(), 'canonical' );
		if ( $custom ) {
			return set_url_scheme( $custom, 'https' );
		}
		return get_permalink();
	}
	global $wp;
	return home_url( add_query_arg( array(), $wp->request ?? '' ) );
}

/**
 * Pixel dimensions of an image URL, when it is a media-library
 * attachment. Returns array( width, height ) or an empty array.
 */
function weblock_seo_image_dimensions( $image_url ) {
	if ( ! $image_url ) {
		return array();
	}
	$attachment_id = attachment_url_to_postid( $image_url );
	if ( ! $attachment_id && is_singular() && has_post_thumbnail()
		&& $image_url === get_the_post_thumbnail_url( null, 'large' ) ) {
		// Default og:image is the featured image (a resized variant URL
		// attachment_url_to_postid cannot always resolve).
		$attachment_id = get_post_thumbnail_id();
	}
	if ( ! $attachment_id ) {
		return array();
	}
	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
		return array( (int) $meta['width'], (int) $meta['height'] );
	}
	$src = wp_get_attachment_image_src( $attachment_id, 'full' );
	return $src ? array( (int) $src[1], (int) $src[2] ) : array();
}

function weblock_seo_current_image() {
	if ( is_singular() ) {
		$custom = weblock_seo_post_meta( get_the_ID(), 'og_image' );
		if ( $custom ) {
			return set_url_scheme( $custom, 'https' );
		}
		if ( has_post_thumbnail() ) {
			$thumb = get_the_post_thumbnail_url( null, 'large' );
			if ( $thumb ) {
				return set_url_scheme( $thumb, 'https' );
			}
		}
	}
	return set_url_scheme( (string) weblock_seo_setting( 'og_image' ), 'https' );
}

/**
 * robots meta via wp_robots filter.
 */
function weblock_seo_robots( $robots ) {
	$noindex = false;
	if ( is_singular() && '1' === weblock_seo_post_meta( get_the_ID(), 'noindex' ) ) {
		$noindex = true;
	}
	if ( is_search() && weblock_seo_setting( 'noindex_search' ) ) {
		$noindex = true;
	}
	if ( is_archive() && weblock_seo_setting( 'noindex_archive' ) ) {
		$noindex = true;
	}
	if ( is_author() && weblock_seo_setting( 'noindex_author' ) ) {
		$noindex = true;
	}
	if ( is_date() && weblock_seo_setting( 'noindex_date' ) ) {
		$noindex = true;
	}
	if ( is_attachment() && weblock_seo_setting( 'noindex_attachment' ) ) {
		$noindex = true;
	}
	if ( is_404() && weblock_seo_setting( 'noindex_404' ) ) {
		$noindex = true;
	}
	if ( $noindex ) {
		$robots['noindex'] = true;
		unset( $robots['index'] );
	}
	if ( is_singular() && '1' === weblock_seo_post_meta( get_the_ID(), 'nofollow' ) ) {
		$robots['nofollow'] = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'weblock_seo_robots' );

/**
 * Replace core canonical with our own (supports per-post override).
 */
function weblock_seo_canonical_setup() {
	if ( weblock_seo_setting( 'canonical' ) ) {
		remove_action( 'wp_head', 'rel_canonical' );
	}
}
add_action( 'wp', 'weblock_seo_canonical_setup' );

/**
 * Head output: verification, description, canonical, OGP, Twitter, schema, GTM/GA4, custom code.
 */
function weblock_seo_head() {
	$gsc = weblock_seo_setting( 'gsc_code' );
	if ( $gsc ) {
		// Accept full meta tag paste or bare code.
		if ( preg_match( '/content=["\']([^"\']+)["\']/', $gsc, $m ) ) {
			$gsc = $m[1];
		}
		echo '<meta name="google-site-verification" content="' . esc_attr( $gsc ) . '">' . "\n";
	}
	$bing = weblock_seo_setting( 'bing_code' );
	if ( $bing ) {
		if ( preg_match( '/content=["\']([^"\']+)["\']/', $bing, $m ) ) {
			$bing = $m[1];
		}
		echo '<meta name="msvalidate.01" content="' . esc_attr( $bing ) . '">' . "\n";
	}

	$desc = weblock_seo_current_description();
	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( weblock_seo_setting( 'canonical' ) && ! is_404() ) {
		echo '<link rel="canonical" href="' . esc_url( weblock_seo_current_url() ) . '">' . "\n";
	}

	$theme_seo = function_exists( 'weblock_seo_kisaragi_theme_seo_active' ) && weblock_seo_kisaragi_theme_seo_active();

	if ( weblock_seo_setting( 'og_enabled' ) && ! $theme_seo ) {
		$title     = weblock_seo_current_title();
		$image     = weblock_seo_current_image();
		$site_name = weblock_seo_setting( 'og_site_name' );
		if ( ! $site_name ) {
			$site_name = get_bloginfo( 'name' );
		}
		echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
		echo '<meta property="og:type" content="' . esc_attr( is_singular( 'post' ) ? 'article' : 'website' ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
		if ( $desc ) {
			echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		echo '<meta property="og:url" content="' . esc_url( weblock_seo_current_url() ) . '">' . "\n";
		if ( $image ) {
			echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
			$dims = weblock_seo_image_dimensions( $image );
			if ( $dims ) {
				echo '<meta property="og:image:width" content="' . esc_attr( (string) $dims[0] ) . '">' . "\n";
				echo '<meta property="og:image:height" content="' . esc_attr( (string) $dims[1] ) . '">' . "\n";
			}
		}
		$fb = weblock_seo_setting( 'fb_app_id' );
		if ( $fb ) {
			echo '<meta property="fb:app_id" content="' . esc_attr( $fb ) . '">' . "\n";
		}
		echo '<meta name="twitter:card" content="' . esc_attr( weblock_seo_setting( 'twitter_card' ) ) . '">' . "\n";
		$tw = weblock_seo_setting( 'twitter_site' );
		if ( $tw ) {
			echo '<meta name="twitter:site" content="@' . esc_attr( $tw ) . '">' . "\n";
		}
		echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
		if ( $desc ) {
			echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		if ( $image ) {
			echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";
		}
	}

	if ( weblock_seo_setting( 'schema_enabled' ) && ! $theme_seo ) {
		weblock_seo_schema();
	}

	$gtm = weblock_seo_setting( 'gtm_id' );
	if ( $gtm ) {
		?>
		<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?php echo esc_js( $gtm ); ?>');</script>
		<?php
	}
	$ga4 = weblock_seo_setting( 'ga4_id' );
	if ( $ga4 ) {
		?>
		<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $ga4 ); ?>"></script>
		<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?php echo esc_js( $ga4 ); ?>');</script>
		<?php
	}

	$custom = weblock_seo_setting( 'custom_head' );
	if ( $custom ) {
		echo $custom . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- admin-only custom code.
	}
}
add_action( 'wp_head', 'weblock_seo_head', 1 );

function weblock_seo_body_open() {
	$gtm = weblock_seo_setting( 'gtm_id' );
	if ( $gtm ) {
		echo '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . esc_attr( $gtm ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n";
	}
	$custom = weblock_seo_setting( 'custom_body' );
	if ( $custom ) {
		echo $custom . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- admin-only custom code.
	}
}
add_action( 'wp_body_open', 'weblock_seo_body_open', 1 );

function weblock_seo_footer() {
	$custom = weblock_seo_setting( 'custom_footer' );
	if ( $custom ) {
		echo $custom . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- admin-only custom code.
	}
}
add_action( 'wp_footer', 'weblock_seo_footer', 99 );

/**
 * JSON-LD: WebSite + Organization on front page, Article on singular posts.
 */
/**
 * alternateName value from a one-per-line setting.
 * Returns a string for one entry, an array for several, null when empty.
 */
function weblock_seo_alternate_name( $key ) {
	$lines = array_filter( array_map( 'trim', explode( "\n", (string) weblock_seo_setting( $key ) ) ) );
	if ( ! $lines ) {
		return null;
	}
	$lines = array_values( $lines );
	return 1 === count( $lines ) ? $lines[0] : $lines;
}

/**
 * Article author (Person) built from the post author's profile and
 * the per-user author info saved on the profile screen.
 */
function weblock_seo_article_author() {
	$author_id = (int) get_post_field( 'post_author', get_the_ID() );
	$name      = $author_id ? get_the_author_meta( 'display_name', $author_id ) : get_the_author();
	$custom_url = (string) get_user_meta( $author_id, 'wbcs_author_url', true );
	$author    = array(
		'@type' => 'Person',
		'name'  => $name ? $name : get_the_author(),
		'url'   => '' !== $custom_url ? $custom_url : get_author_posts_url( $author_id ),
	);
	$image = $author_id ? get_avatar_url( $author_id ) : false;
	if ( $image ) {
		$author['image'] = $image;
	}
	$job = (string) get_user_meta( $author_id, 'wbcs_author_job', true );
	if ( '' !== $job ) {
		$author['jobTitle'] = $job;
	}
	$desc = (string) get_user_meta( $author_id, 'wbcs_author_desc', true );
	if ( '' === $desc && $author_id ) {
		$desc = (string) get_the_author_meta( 'description', $author_id );
	}
	if ( '' !== trim( $desc ) ) {
		$author['description'] = trim( wp_strip_all_tags( $desc ) );
	}
	$sameas = array_filter( array_map( 'trim', explode( "\n", (string) get_user_meta( $author_id, 'wbcs_author_sameas', true ) ) ) );
	if ( $sameas ) {
		$author['sameAs'] = array_values( array_map( 'esc_url_raw', $sameas ) );
	}
	return $author;
}

function weblock_seo_schema() {
	$graph = array();
	if ( is_front_page() ) {
		$is_person = 'person' === weblock_seo_setting( 'schema_type' );
		$site      = array(
			'@type'     => 'WebSite',
			'@id'       => home_url( '/#website' ),
			'url'       => home_url( '/' ),
			'name'      => get_bloginfo( 'name' ),
			'publisher' => array( '@id' => home_url( $is_person ? '/#person' : '/#organization' ) ),
		);
		$site_alt  = weblock_seo_alternate_name( 'website_alternate_name' );
		if ( null !== $site_alt ) {
			$site['alternateName'] = $site_alt;
		}
		$graph[] = $site;
		$publisher = array(
			'@type' => $is_person ? 'Person' : 'Organization',
			'@id'   => home_url( $is_person ? '/#person' : '/#organization' ),
			'url'   => home_url( '/' ),
			'name'  => weblock_seo_setting( 'org_name' ) ? weblock_seo_setting( 'org_name' ) : get_bloginfo( 'name' ),
		);
		$pub_alt   = weblock_seo_alternate_name( 'publisher_alternate_name' );
		if ( null !== $pub_alt ) {
			$publisher['alternateName'] = $pub_alt;
		}
		if ( weblock_seo_setting( 'org_logo' ) ) {
			$publisher[ $is_person ? 'image' : 'logo' ] = weblock_seo_setting( 'org_logo' );
		}
		$sameas = array_filter( array_map( 'trim', explode( "\n", (string) weblock_seo_setting( 'org_sameas' ) ) ) );
		if ( $sameas ) {
			$publisher['sameAs'] = array_values( array_map( 'esc_url_raw', $sameas ) );
		}
		$graph[] = $publisher;
	}
	if ( is_singular( 'post' ) ) {
		$article = array(
			'@type'            => 'Article',
			'headline'         => get_the_title(),
			'datePublished'    => get_the_date( 'c' ),
			'dateModified'     => get_the_modified_date( 'c' ),
			'author'           => weblock_seo_article_author(),
			'mainEntityOfPage' => get_permalink(),
		);
		$image = weblock_seo_current_image();
		if ( $image ) {
			$article['image'] = $image;
		}
		$desc = weblock_seo_current_description();
		if ( $desc ) {
			$article['description'] = $desc;
		}
		$graph[] = $article;
	}
	if ( is_singular( 'page' ) && ! is_front_page() ) {
		$graph[] = array(
			'@type'    => 'WebPage',
			'@id'      => get_permalink() . '#webpage',
			'url'      => get_permalink(),
			'name'     => get_the_title(),
			'isPartOf' => array( '@id' => home_url( '/#website' ) ),
		);
	}
	if ( ! is_front_page() && ! is_404() && ! is_search() ) {
		$crumbs = weblock_seo_breadcrumb_items();
		if ( count( $crumbs ) >= 2 ) {
			$elements = array();
			foreach ( $crumbs as $i => $item ) {
				$elements[] = array(
					'@type'    => 'ListItem',
					'position' => $i + 1,
					'name'     => $item[0],
					'item'     => $item[1] ? $item[1] : weblock_seo_current_url(),
				);
			}
			$graph[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => $elements,
			);
		}
	}
	if ( $graph ) {
		$data = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $data ) . '</script>' . "\n";
	}
}

/**
 * Breadcrumb items for current page.
 *
 * @return array List of array( name, url ).
 */
function weblock_seo_breadcrumb_items() {
	$items   = array();
	$items[] = array( 'ホーム', home_url( '/' ) );
	if ( is_front_page() ) {
		return $items;
	}
	if ( is_singular() ) {
		$type = get_post_type_object( get_post_type() );
		if ( $type && 'post' !== get_post_type() && $type->has_archive ) {
			$items[] = array( $type->labels->name, get_post_type_archive_link( get_post_type() ) );
		}
		if ( 'post' === get_post_type() ) {
			$cats = get_the_category();
			if ( $cats ) {
				$items[] = array( $cats[0]->name, get_category_link( $cats[0] ) );
			}
		}
		$ancestors = array_reverse( get_post_ancestors( get_the_ID() ) );
		foreach ( $ancestors as $ancestor_id ) {
			$items[] = array( get_the_title( $ancestor_id ), get_permalink( $ancestor_id ) );
		}
		$items[] = array( get_the_title(), get_permalink() );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$items[] = array( single_term_title( '', false ), get_term_link( get_queried_object() ) );
	} elseif ( is_post_type_archive() ) {
		$items[] = array( post_type_archive_title( '', false ), get_post_type_archive_link( get_post_type() ) );
	} elseif ( is_search() ) {
		$items[] = array( '検索結果', '' );
	} elseif ( is_404() ) {
		$items[] = array( 'ページが見つかりません', '' );
	} else {
		$items[] = array( get_the_archive_title(), '' );
	}
	return $items;
}

/**
 * [weblock_breadcrumb] shortcode with BreadcrumbList JSON-LD.
 */
function weblock_seo_breadcrumb_shortcode() {
	$items = weblock_seo_breadcrumb_items();
	ob_start();
	?>
	<nav class="wbcs-breadcrumb" aria-label="パンくずリスト">
		<ol>
			<?php foreach ( $items as $i => $item ) : ?>
				<li>
					<?php if ( $item[1] && $i < count( $items ) - 1 ) : ?>
						<a href="<?php echo esc_url( $item[1] ); ?>"><?php echo esc_html( $item[0] ); ?></a>
					<?php else : ?>
						<span aria-current="page"><?php echo esc_html( $item[0] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</nav>
	<?php
	$elements = array();
	foreach ( $items as $i => $item ) {
		$elements[] = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'name'     => $item[0],
			'item'     => $item[1] ? $item[1] : weblock_seo_current_url(),
		);
	}
	// The head schema already carries BreadcrumbList when structured
	// data is enabled; only emit here when it is off, to avoid duplicates.
	if ( ! weblock_seo_setting( 'schema_enabled' ) ) {
		$data = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $elements,
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $data ) . '</script>';
	}
	return ob_get_clean();
}
add_shortcode( 'weblock_breadcrumb', 'weblock_seo_breadcrumb_shortcode' );

/**
 * Breadcrumb styles (front-end, minimal).
 */
function weblock_seo_breadcrumb_style() {
	wp_register_style( 'weblock-seo-breadcrumb', false, array(), WEBLOCK_SEO_VERSION );
	wp_enqueue_style( 'weblock-seo-breadcrumb' );
	wp_add_inline_style(
		'weblock-seo-breadcrumb',
		'.wbcs-breadcrumb ol{display:flex;flex-wrap:wrap;gap:6px;list-style:none;margin:0;padding:0;font-size:13px}'
		. '.wbcs-breadcrumb li+li::before{content:"›";margin-right:6px;color:#999}'
		. '.wbcs-breadcrumb a{color:inherit;text-decoration:none}.wbcs-breadcrumb a:hover{color:#c80100}'
	);
}
add_action( 'wp_enqueue_scripts', 'weblock_seo_breadcrumb_style' );
