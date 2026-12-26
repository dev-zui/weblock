<?php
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
	if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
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
