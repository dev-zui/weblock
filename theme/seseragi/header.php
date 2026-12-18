<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="c-skipLink" href="#seseragi-main"><?php esc_html_e( '本文へスキップ', 'seseragi' ); ?></a>
<?php /** Action: seseragi_before_header */ do_action( 'seseragi_before_header' ); ?>
<?php Seseragi::get_part( 'header/header' ); ?>
<?php /** Action: seseragi_after_header */ do_action( 'seseragi_after_header' ); ?>
<?php /** Action: seseragi_start_content */ do_action( 'seseragi_start_content' ); ?>
