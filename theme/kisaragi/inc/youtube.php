<?php
/**
 * KISARAGI YouTubeサムネイル（投稿サムネイルのYouTube化）。
 *
 * 投稿単位設定（メタボックス）でYouTube URLを設定すると:
 * - 一覧系（カード／リスト／ランキング／スライダー／関連記事／ウィジェット等）の
 *   サムネイルがYouTube動画のサムネイル画像＋再生バッジになる
 * - 記事詳細のアイキャッチ位置にYouTube埋め込みプレイヤーが表示される
 * - 投稿側でPiP追従を有効にすると、スクロールで埋め込みが画面外に出たときに
 *   右下の小さい固定プレイヤーとして追従する（全体スイッチは
 *   管理画面「KISARAGI設定 > 基本設定」）
 * アイキャッチとYouTubeが両方ある場合はYouTubeを優先する。
 *
 * メタ: _ksg_youtube_id（動画ID）/ _ksg_youtube_url（入力URL）/
 *       _ksg_youtube_pip（1=PiP追従）
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** YouTube URL（watch / youtu.be / shorts / embed / live / v）から動画IDを抽出する。 */
function kisaragi_youtube_extract_id( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	// 動画IDそのもの（11文字）も受け付ける。
	if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $url ) ) {
		return $url;
	}
	$parts = wp_parse_url( $url );
	if ( ! $parts || empty( $parts['host'] ) ) {
		return '';
	}
	$host = strtolower( $parts['host'] );
	$path = isset( $parts['path'] ) ? trim( $parts['path'], '/' ) : '';
	$id   = '';
	if ( 'youtu.be' === $host ) {
		$segments = explode( '/', $path );
		$id       = $segments[0];
	} elseif ( in_array( $host, array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com' ), true ) ) {
		if ( 'watch' === $path && ! empty( $parts['query'] ) ) {
			parse_str( $parts['query'], $query );
			$id = isset( $query['v'] ) ? $query['v'] : '';
		} elseif ( preg_match( '#^(?:shorts|embed|live|v)/([^/?&]+)#', $path, $m ) ) {
			$id = $m[1];
		}
	}
	$id = preg_match( '/^[A-Za-z0-9_-]{11}$/', (string) $id ) ? $id : '';
	/**
	 * URLから抽出したYouTube動画IDを変更する。
	 *
	 * @param string $id  動画ID（抽出できなければ空文字）。
	 * @param string $url 入力URL。
	 */
	return apply_filters( 'kisaragi_youtube_extract_id', $id, $url );
}

/** 投稿に設定されたYouTube動画ID（無ければ空文字）。 */
function kisaragi_youtube_id( $post = null ) {
	$post_id = $post ? ( is_object( $post ) ? $post->ID : (int) $post ) : get_the_ID();
	if ( ! $post_id ) {
		return '';
	}
	$id = (string) get_post_meta( $post_id, '_ksg_youtube_id', true );
	if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $id ) ) {
		// ID未保存でもURLが残っていればそこから復元する。
		$id = kisaragi_youtube_extract_id( get_post_meta( $post_id, '_ksg_youtube_url', true ) );
	}
	/**
	 * 投稿に設定されたYouTube動画IDを変更する。空文字でYouTubeサムネイル／埋め込みを無効化できる。
	 *
	 * @param string $id      動画ID。
	 * @param int    $post_id 投稿ID。
	 */
	return apply_filters( 'kisaragi_youtube_id', $id, $post_id );
}

/** YouTubeサムネイル画像URL。 */
function kisaragi_youtube_thumb_url( $post = null, $quality = 'hqdefault' ) {
	$id = kisaragi_youtube_id( $post );
	if ( '' === $id ) {
		return '';
	}
	$quality = in_array( $quality, array( 'maxresdefault', 'hqdefault', 'mqdefault', 'sddefault' ), true ) ? $quality : 'hqdefault';
	$url     = 'https://i.ytimg.com/vi/' . $id . '/' . $quality . '.jpg';
	/**
	 * YouTubeサムネイル画像URLを変更する。
	 *
	 * @param string $url     URL。
	 * @param string $id      動画ID。
	 * @param string $quality 画質名。
	 */
	return apply_filters( 'kisaragi_youtube_thumb_url', $url, $id, $quality );
}

/**
 * 投稿サムネイル画像URL（YouTube設定時はYouTubeサムネイル優先）。
 * 背景・OGPなどURLだけ必要な箇所用。$youtube_quality はYouTube時の画質。
 */
function kisaragi_post_thumb_url( $post = null, $size = 'kisaragi-card', $youtube_quality = 'hqdefault' ) {
	$post_id = $post ? ( is_object( $post ) ? $post->ID : (int) $post ) : get_the_ID();
	$youtube = kisaragi_youtube_thumb_url( $post, $youtube_quality );
	if ( '' !== $youtube ) {
		$url = $youtube;
	} else {
		$url = $post_id ? get_the_post_thumbnail_url( $post_id, $size ) : '';
		$url = $url ? $url : '';
	}
	/**
	 * 投稿サムネイル画像URL（YouTube優先）を変更する。
	 *
	 * @param string $url     URL（無ければ空文字）。
	 * @param int    $post_id 投稿ID。
	 * @param string $size    画像サイズ名。
	 */
	return apply_filters( 'kisaragi_post_thumb_url', $url, $post_id, $size );
}

/** 一覧系サムネイル用HTML（YouTubeサムネイル＋再生バッジ）。 */
function kisaragi_youtube_thumb_html( $post = null ) {
	$id = kisaragi_youtube_id( $post );
	if ( '' === $id ) {
		return '';
	}
	$maxres = 'https://i.ytimg.com/vi/' . $id . '/maxresdefault.jpg';
	$hq     = 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';
	// maxresdefault が無い動画は404になるため、onerrorでhqdefaultへ落とす。
	$html = '<span class="ksg-yt-thumb">'
		. '<img src="' . esc_url( $maxres ) . '" alt="" loading="lazy" decoding="async"'
		. ' onerror="if(!this.dataset.ksgYtFallback){this.dataset.ksgYtFallback=1;this.src=\'' . esc_url( $hq ) . '\';}">'
		. '<span class="ksg-yt-thumb__play" aria-hidden="true"></span>'
		. '</span>';
	/**
	 * 一覧系YouTubeサムネイルHTML（再生バッジ付き）を変更する。
	 *
	 * @param string $html HTML。
	 * @param string $id   動画ID。
	 */
	return apply_filters( 'kisaragi_youtube_thumb_html', $html, $id );
}

/** 記事詳細のアイキャッチ位置に出すものがあるか（YouTube埋め込み or アイキャッチ）。 */
function kisaragi_has_entry_thumb( $post = null ) {
	$has = '' !== kisaragi_youtube_id( $post ) || has_post_thumbnail( $post );
	/**
	 * 記事詳細のアイキャッチ位置に出すものがあるか変更する。
	 *
	 * @param bool $has  ある場合はtrue。
	 * @param mixed $post 投稿（ID／WP_Post／null）。
	 */
	return (bool) apply_filters( 'kisaragi_has_entry_thumb', $has, $post );
}

/** PiP追従が有効か（投稿側チェック＋全体スイッチ）。 */
function kisaragi_youtube_pip_enabled( $post = null ) {
	$post_id = $post ? ( is_object( $post ) ? $post->ID : (int) $post ) : get_the_ID();
	if ( ! $post_id || ! get_post_meta( $post_id, '_ksg_youtube_pip', true ) ) {
		return false;
	}
	// 機能停止タブの stop_youtube_pip と同期するが、不整合時も停止を優先する。
	$enabled = (bool) kisaragi_setting( 'youtube_pip_enabled' ) && ! kisaragi_setting( 'stop_youtube_pip' );
	/**
	 * YouTube PiP追従が有効か変更する。
	 *
	 * @param bool $enabled 有効な場合はtrue。
	 * @param int  $post_id 投稿ID。
	 */
	return (bool) apply_filters( 'kisaragi_youtube_pip_enabled', $enabled, $post_id );
}

/**
 * 記事詳細のアイキャッチ位置のHTML。
 * YouTube設定時は埋め込みプレイヤー、それ以外はアイキャッチ画像。
 * 表示ON/OFF・タイトル上/下の判定は呼び出し側（テンプレート）が行う。
 */
function kisaragi_entry_thumb_html( $post = null ) {
	$post_id = $post ? ( is_object( $post ) ? $post->ID : (int) $post ) : get_the_ID();
	$id      = kisaragi_youtube_id( $post_id );
	if ( '' !== $id ) {
		$pip = kisaragi_youtube_pip_enabled( $post_id );
		/* translators: %s: article title */
		$title = sprintf( __( 'YouTube動画: %s', 'kisaragi' ), get_the_title( $post_id ) );
		$html  = '<figure class="ksg-entry__thumb ksg-yt-embed"' . ( $pip ? ' data-ksg-yt-pip' : '' ) . '>'
			. '<div class="ksg-yt-embed__frame">'
			. '<iframe src="' . esc_url( 'https://www.youtube-nocookie.com/embed/' . $id ) . '"'
			. ' title="' . esc_attr( $title ) . '" loading="lazy" allowfullscreen'
			. ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"'
			. ' referrerpolicy="strict-origin-when-cross-origin"></iframe>';
		if ( $pip ) {
			$html .= '<button type="button" class="ksg-yt-embed__close" data-ksg-yt-pip-close'
				. ' aria-label="' . esc_attr__( '追従プレイヤーを閉じる', 'kisaragi' ) . '">&times;</button>';
		}
		$html .= '</div></figure>';
		/**
		 * YouTube埋め込みプレイヤーHTMLを変更する。
		 *
		 * @param string $html    HTML。
		 * @param string $id      動画ID。
		 * @param int    $post_id 投稿ID。
		 * @param bool   $pip     PiP追従が有効か。
		 */
		$html = apply_filters( 'kisaragi_youtube_embed_html', $html, $id, $post_id, $pip );
	} elseif ( has_post_thumbnail( $post_id ) ) {
		$html = '<figure class="ksg-entry__thumb">' . get_the_post_thumbnail( $post_id, 'large' ) . '</figure>';
	} else {
		$html = '';
	}
	/**
	 * 記事詳細のアイキャッチ位置HTML（YouTube埋め込み or アイキャッチ）を変更する。
	 *
	 * @param string $html    HTML。
	 * @param int    $post_id 投稿ID。
	 */
	return apply_filters( 'kisaragi_entry_thumb_html', $html, $post_id );
}
