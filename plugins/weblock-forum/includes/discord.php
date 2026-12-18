<?php
/** Discord Webhook notifications. URL is stored in settings only. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function weblock_forum_discord_send( $content ) {
	$url = trim( (string) weblock_forum_setting( 'discord_webhook_url' ) );
	if ( '' === $url || 0 !== strpos( $url, 'https://' ) ) { return; }
	wp_remote_post( $url, array(
		'timeout'  => 3,
		'blocking' => false,
		'headers'  => array( 'Content-Type' => 'application/json' ),
		'body'     => wp_json_encode( array( 'content' => mb_substr( $content, 0, 1900 ) ) ),
	) );
}

function weblock_forum_discord_excerpt( $text ) {
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) );
	return mb_strlen( $text ) > 200 ? mb_substr( $text, 0, 200 ) . '…' : $text;
}

function weblock_forum_discord_topic( $topic_id ) {
	$topic = get_post( $topic_id );
	if ( ! $topic ) { return; }
	$author = get_post_meta( $topic_id, '_wbf_guest_name', true );
	if ( ! $author && $topic->post_author ) {
		$user = get_userdata( $topic->post_author );
		$author = $user ? $user->display_name : '';
	}
	weblock_forum_discord_send( sprintf(
		"【フォーラム】新しいトピック「%s」%s\n%s\n%s",
		$topic->post_title,
		$author ? '（' . $author . '）' : '',
		weblock_forum_discord_excerpt( $topic->post_content ),
		weblock_forum_topic_url( $topic )
	) );
}

function weblock_forum_discord_reply( $topic, $comment_id ) {
	if ( 'topics' === weblock_forum_setting( 'discord_notify_target' ) ) { return; }
	$comment = get_comment( $comment_id );
	if ( ! $comment ) { return; }
	weblock_forum_discord_send( sprintf(
		"【フォーラム】「%s」に返信（%s）\n%s\n%s#wbf-reply-%d",
		$topic->post_title,
		$comment->comment_author,
		weblock_forum_discord_excerpt( $comment->comment_content ),
		weblock_forum_topic_url( $topic ),
		$comment_id
	) );
}
