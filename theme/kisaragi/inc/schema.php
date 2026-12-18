<?php
/**
 * KISARAGI structured data (JSON-LD).
 *
 * 設定は管理画面「KISARAGI設定 > 構造化データ」タブ（ksg_settings）。
 * 記事のArticle出力ON/OFFはカスタマイザー schema_show、
 * 全体停止は機能停止タブ stop_seo。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 空項目（空文字・null・空配列）を再帰的に除去する。 */
function kisaragi_schema_clean( $data ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}
	$clean = array();
	foreach ( $data as $key => $value ) {
		if ( is_array( $value ) ) {
			$value = kisaragi_schema_clean( $value );
		}
		if ( '' === $value || null === $value || array() === $value ) {
			continue;
		}
		$clean[ $key ] = $value;
	}
	return $clean;
}

/** 1行1URLのテキストをURL配列にする。 */
function kisaragi_schema_url_lines( $text ) {
	$urls = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$url = esc_url_raw( trim( $line ) );
		if ( '' !== $url ) {
			$urls[] = $url;
		}
	}
	return $urls;
}

/** 運営者（Organization / Person）エンティティ。 */
function kisaragi_schema_operator() {
	$type = 'Person' === kisaragi_setting( 'schema_org_type' ) ? 'Person' : 'Organization';
	$name = trim( (string) kisaragi_setting( 'schema_org_name' ) );
	if ( '' === $name ) {
		$name = get_bloginfo( 'name' );
	}
	$logo = trim( (string) kisaragi_setting( 'schema_org_logo' ) );
	if ( '' === $logo && function_exists( 'has_custom_logo' ) && has_custom_logo() ) {
		$logo_src = wp_get_attachment_image_src( get_theme_mod( 'custom_logo' ), 'full' );
		$logo     = $logo_src ? $logo_src[0] : '';
	}
	$operator = array(
		'@type'  => $type,
		'@id'    => home_url( '/' ) . ( 'Person' === $type ? '#person' : '#organization' ),
		'name'   => $name,
		'url'    => home_url( '/' ),
		'sameAs' => kisaragi_schema_url_lines( kisaragi_setting( 'schema_org_sameas' ) ),
	);
	if ( '' !== $logo ) {
		if ( 'Person' === $type ) {
			$operator['image'] = $logo;
		} else {
			$operator['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => $logo,
			);
		}
	}
	$operator = kisaragi_schema_clean( $operator );
	/**
	 * 構造化データの運営者（Organization / Person）を変更する。
	 *
	 * @param array $operator エンティティ。
	 */
	return apply_filters( 'kisaragi_schema_operator', $operator );
}

/** WebSiteエンティティ。 */
function kisaragi_schema_website() {
	$website = kisaragi_schema_clean( array(
		'@type'       => 'WebSite',
		'@id'         => home_url( '/' ) . '#website',
		'name'        => get_bloginfo( 'name' ),
		'url'         => home_url( '/' ),
		'description' => get_bloginfo( 'description' ),
		'inLanguage'  => kisaragi_schema_language(),
		'publisher'   => array( '@id' => kisaragi_schema_operator_id() ),
	) );
	/**
	 * 構造化データのWebSiteエンティティを変更する。
	 *
	 * @param array $website エンティティ。
	 */
	return apply_filters( 'kisaragi_schema_website', $website );
}

/** 運営者エンティティの @id。 */
function kisaragi_schema_operator_id() {
	$operator = kisaragi_schema_operator();
	return isset( $operator['@id'] ) ? $operator['@id'] : home_url( '/' ) . '#organization';
}

/** inLanguage 用の言語タグ。 */
function kisaragi_schema_language() {
	$locale   = function_exists( 'get_locale' ) ? (string) get_locale() : 'ja';
	$language = str_replace( '_', '-', $locale ? $locale : 'ja' );
	/**
	 * 構造化データのinLanguageを変更する。
	 *
	 * @param string $language 言語タグ。
	 */
	return apply_filters( 'kisaragi_schema_language', $language );
}

/** 著者Person（ユーザー設定の著者情報から生成）。 */
function kisaragi_schema_author_person( $user_id ) {
	$user_id = (int) $user_id;
	$image   = '';
	$avatar_id = (int) get_user_meta( $user_id, 'ksg_avatar_id', true );
	if ( $avatar_id ) {
		$image = (string) wp_get_attachment_image_url( $avatar_id, 'full' );
	}
	if ( '' === $image && function_exists( 'get_avatar_url' ) ) {
		$image = (string) get_avatar_url( $user_id, array( 'size' => 256 ) );
	}
	$same_as = array();
	if ( function_exists( 'kisaragi_author_sns_links' ) ) {
		foreach ( kisaragi_author_sns_links( $user_id ) as $link ) {
			$url = esc_url_raw( $link['url'] );
			if ( '' !== $url ) {
				$same_as[] = $url;
			}
		}
	}
	$person = kisaragi_schema_clean( array(
		'@type'       => 'Person',
		'name'        => kisaragi_author_name( $user_id ),
		'url'         => get_author_posts_url( $user_id ),
		'image'       => $image,
		'jobTitle'    => function_exists( 'kisaragi_author_job_title' ) ? kisaragi_author_job_title( $user_id ) : '',
		'description' => trim( (string) get_the_author_meta( 'description', $user_id ) ),
		'sameAs'      => $same_as,
	) );
	/**
	 * 構造化データの著者Personを変更する。
	 *
	 * @param array $person  エンティティ。
	 * @param int   $user_id ユーザーID。
	 */
	return apply_filters( 'kisaragi_schema_author', $person, $user_id );
}

/** 投稿の説明文（抜粋、なければ本文冒頭）。 */
function kisaragi_schema_post_description( $post ) {
	if ( has_excerpt( $post ) ) {
		$description = trim( wp_strip_all_tags( get_the_excerpt( $post ) ) );
	} else {
		$description = trim( wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 60, '…' ) );
	}
	/**
	 * 構造化データの投稿説明文を変更する。
	 *
	 * @param string  $description 説明文。
	 * @param WP_Post $post        投稿。
	 */
	return apply_filters( 'kisaragi_schema_description', $description, $post );
}

/** Article系エンティティ。 */
function kisaragi_schema_article( $post ) {
	$type = kisaragi_setting( 'schema_article_type' );
	if ( ! in_array( $type, array( 'Article', 'BlogPosting', 'NewsArticle' ), true ) ) {
		$type = 'Article';
	}
	$image     = kisaragi_post_thumb_url( $post, 'large' );
	$sections  = array();
	foreach ( (array) get_the_category( $post->ID ) as $category ) {
		if ( is_object( $category ) ) {
			$sections[] = $category->name;
		}
	}
	$keywords = array();
	foreach ( (array) get_the_tags( $post->ID ) as $tag ) {
		if ( is_object( $tag ) ) {
			$keywords[] = $tag->name;
		}
	}
	$article = kisaragi_schema_clean( array(
		'@type'            => $type,
		'@id'              => get_permalink( $post ) . '#article',
		'headline'         => get_the_title( $post ),
		'description'      => kisaragi_schema_post_description( $post ),
		'image'            => $image ? array( '@type' => 'ImageObject', 'url' => $image ) : '',
		'datePublished'    => get_the_date( 'c', $post ),
		'dateModified'     => get_the_modified_date( 'c', $post ),
		'mainEntityOfPage' => array( '@type' => 'WebPage', '@id' => get_permalink( $post ) ),
		'inLanguage'       => kisaragi_schema_language(),
		'articleSection'   => $sections,
		'keywords'         => $keywords ? implode( ', ', $keywords ) : '',
		'author'           => kisaragi_schema_author_person( $post->post_author ),
		'publisher'        => kisaragi_schema_operator(),
		'isPartOf'         => array( '@id' => home_url( '/' ) . '#website' ),
	) );
	/**
	 * 構造化データのArticle系エンティティを変更する。
	 *
	 * @param array   $article エンティティ。
	 * @param WP_Post $post    投稿。
	 */
	return apply_filters( 'kisaragi_schema_article', $article, $post );
}

/** WebPageエンティティ（固定ページ）。 */
function kisaragi_schema_webpage( $post ) {
	$image   = kisaragi_post_thumb_url( $post, 'large' );
	$webpage = kisaragi_schema_clean( array(
		'@type'            => 'WebPage',
		'@id'              => get_permalink( $post ) . '#webpage',
		'name'             => get_the_title( $post ),
		'url'              => get_permalink( $post ),
		'description'      => kisaragi_schema_post_description( $post ),
		'image'            => $image ? array( '@type' => 'ImageObject', 'url' => $image ) : '',
		'datePublished'    => get_the_date( 'c', $post ),
		'dateModified'     => get_the_modified_date( 'c', $post ),
		'inLanguage'       => kisaragi_schema_language(),
		'isPartOf'         => array( '@id' => home_url( '/' ) . '#website' ),
		'about'            => array( '@id' => kisaragi_schema_operator_id() ),
	) );
	/**
	 * 構造化データのWebPageエンティティを変更する。
	 *
	 * @param array   $webpage エンティティ。
	 * @param WP_Post $post    投稿。
	 */
	return apply_filters( 'kisaragi_schema_webpage', $webpage, $post );
}

/** BreadcrumbListエンティティ。階層が2件未満なら空配列。 */
function kisaragi_schema_breadcrumb_list() {
	$items = kisaragi_breadcrumb_items();
	if ( count( $items ) < 2 ) {
		/**
		 * 構造化データのBreadcrumbListを変更する（階層不足時は空配列）。
		 *
		 * @param array $breadcrumb エンティティ。
		 * @param array $items      パンくず項目一覧。
		 */
		return apply_filters( 'kisaragi_schema_breadcrumb', array(), $items );
	}
	$elements = array();
	foreach ( $items as $index => $item ) {
		$element = array(
			'@type'    => 'ListItem',
			'position' => $index + 1,
			'name'     => $item['name'],
		);
		if ( '' !== $item['url'] ) {
			$element['item'] = $item['url'];
		}
		$elements[] = $element;
	}
	$breadcrumb = array(
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $elements,
	);
	/** This filter is documented in inc/schema.php */
	return apply_filters( 'kisaragi_schema_breadcrumb', $breadcrumb, $items );
}

/**
 * 現在ページの @graph を組み立てる。出力するものが無ければ空配列。
 *
 * @return array<int,array>
 */
function kisaragi_schema_graph() {
	$graph = array();
	if ( is_front_page() || is_home() ) {
		if ( kisaragi_setting( 'schema_website' ) ) {
			$graph[] = kisaragi_schema_website();
			$graph[] = kisaragi_schema_operator();
		}
		/**
		 * 構造化データの@graph全体を変更する。空配列で出力停止。
		 *
		 * @param array $graph エンティティ一覧。
		 */
		return apply_filters( 'kisaragi_schema_graph', $graph );
	}
	if ( is_single() ) {
		if ( kisaragi_mod( 'schema_show' ) ) {
			$graph[] = kisaragi_schema_article( get_queried_object() );
		}
	} elseif ( is_page() ) {
		if ( kisaragi_setting( 'schema_website' ) ) {
			$graph[] = kisaragi_schema_webpage( get_queried_object() );
		}
	}
	$breadcrumb_pages = is_single() || is_page() || is_category() || is_tag() || is_tax()
		|| is_author() || is_post_type_archive() || is_archive();
	if ( $breadcrumb_pages && ! is_search() && ! is_404() && kisaragi_setting( 'schema_breadcrumb' ) ) {
		$breadcrumb = kisaragi_schema_breadcrumb_list();
		if ( $breadcrumb ) {
			$graph[] = $breadcrumb;
		}
	}
	/** This filter is documented in inc/schema.php */
	return apply_filters( 'kisaragi_schema_graph', $graph );
}

/** wp_head へ JSON-LD を出力する（stop_seo 時は呼び出し側で止める）。 */
function kisaragi_schema_jsonld_output() {
	$graph = kisaragi_schema_graph();
	if ( ! $graph ) {
		return;
	}
	$schema = array(
		'@context' => 'https://schema.org',
		'@graph'   => $graph,
	);
	$html = '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	/**
	 * 構造化データJSON-LDの出力HTMLを変更する。
	 *
	 * @param string $html   scriptタグHTML。
	 * @param array  $schema スキーマ全体。
	 */
	echo apply_filters( 'kisaragi_schema_jsonld_html', $html, $schema ); // phpcs:ignore -- JSON encoded above.
}

/** ブロックの innerHTML を再帰的に集める（FAQ回答テキスト抽出用）。 */
function kisaragi_schema_block_inner_html( $parsed_block ) {
	$html = isset( $parsed_block['innerHTML'] ) ? (string) $parsed_block['innerHTML'] : '';
	if ( ! empty( $parsed_block['innerBlocks'] ) && is_array( $parsed_block['innerBlocks'] ) ) {
		foreach ( $parsed_block['innerBlocks'] as $inner ) {
			$html .= ' ' . kisaragi_schema_block_inner_html( $inner );
		}
	}
	return $html;
}

/** HTMLをプレーンテキスト化し空白を正規化する。 */
function kisaragi_schema_plain_text( $html ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' );
	$text = preg_replace( '/\s+/u', ' ', $text );
	return trim( (string) $text );
}

/**
 * アコーディオンブロックの FAQPage JSON-LD（scriptタグ）。
 * 有効なQ&Aが無ければ空文字。
 *
 * @param object|null $block WP_Block インスタンス。
 */
function kisaragi_schema_faq_jsonld( $block ) {
	if ( kisaragi_setting( 'stop_seo' ) || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return '';
	}
	if ( ! $block || empty( $block->parsed_block['innerBlocks'] ) || ! is_array( $block->parsed_block['innerBlocks'] ) ) {
		return '';
	}
	$entities = array();
	foreach ( $block->parsed_block['innerBlocks'] as $item ) {
		if ( ! isset( $item['blockName'] ) || 'kisaragi/accordion-item' !== $item['blockName'] ) {
			continue;
		}
		$question = isset( $item['attrs']['title'] ) ? kisaragi_schema_plain_text( $item['attrs']['title'] ) : '';
		$answer   = '';
		if ( ! empty( $item['innerBlocks'] ) && is_array( $item['innerBlocks'] ) ) {
			foreach ( $item['innerBlocks'] as $inner ) {
				$answer .= ' ' . kisaragi_schema_block_inner_html( $inner );
			}
		}
		$answer = kisaragi_schema_plain_text( $answer );
		if ( '' === $question || '' === $answer ) {
			continue;
		}
		$entities[] = array(
			'@type'          => 'Question',
			'name'           => $question,
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => $answer,
			),
		);
	}
	/**
	 * FAQ構造化データのQuestion一覧を変更する。
	 *
	 * @param array       $entities Questionエンティティ一覧。
	 * @param object|null $block    WP_Blockインスタンス。
	 */
	$entities = apply_filters( 'kisaragi_schema_faq_entities', $entities, $block );
	if ( ! $entities ) {
		return '';
	}
	$schema = array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $entities,
	);
	$html = '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
	/**
	 * FAQ構造化データJSON-LDの出力HTMLを変更する。
	 *
	 * @param string      $html   scriptタグHTML。
	 * @param array       $schema スキーマ全体。
	 * @param object|null $block  WP_Blockインスタンス。
	 */
	return apply_filters( 'kisaragi_schema_faq_html', $html, $schema, $block );
}
