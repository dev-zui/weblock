<?php
/**
 * Dashicons picker field (shared by post types and settings pages).
 *
 * Renders a text input (so custom URLs and SVG data URIs stay possible)
 * with a live preview and a modal grid of Dashicons to pick from.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Curated list of Dashicons class names offered by the picker.
 *
 * @return string[]
 */
function weblock_cf_dashicons_list() {
	return array(
		'dashicons-admin-appearance', 'dashicons-admin-collapse', 'dashicons-admin-comments', 'dashicons-admin-customizer',
		'dashicons-admin-generic', 'dashicons-admin-home', 'dashicons-admin-links', 'dashicons-admin-media',
		'dashicons-admin-multisite', 'dashicons-admin-network', 'dashicons-admin-page', 'dashicons-admin-plugins',
		'dashicons-admin-post', 'dashicons-admin-settings', 'dashicons-admin-site', 'dashicons-admin-site-alt',
		'dashicons-admin-site-alt2', 'dashicons-admin-site-alt3', 'dashicons-admin-tools', 'dashicons-admin-users',
		'dashicons-airplane', 'dashicons-album', 'dashicons-align-center', 'dashicons-align-left',
		'dashicons-align-none', 'dashicons-align-right', 'dashicons-analytics', 'dashicons-archive',
		'dashicons-arrow-down', 'dashicons-arrow-down-alt', 'dashicons-arrow-down-alt2', 'dashicons-arrow-left',
		'dashicons-arrow-left-alt', 'dashicons-arrow-left-alt2', 'dashicons-arrow-right', 'dashicons-arrow-right-alt',
		'dashicons-arrow-right-alt2', 'dashicons-arrow-up', 'dashicons-arrow-up-alt', 'dashicons-arrow-up-alt2',
		'dashicons-arrow-up-duplicate', 'dashicons-art', 'dashicons-awards', 'dashicons-backup',
		'dashicons-bank', 'dashicons-beer', 'dashicons-bell',
		'dashicons-block-default', 'dashicons-book', 'dashicons-book-alt', 'dashicons-buddicons-activity',
		'dashicons-buddicons-bbpress-logo', 'dashicons-buddicons-buddypress-logo', 'dashicons-buddicons-community', 'dashicons-buddicons-forums',
		'dashicons-buddicons-friends', 'dashicons-buddicons-groups', 'dashicons-buddicons-pm', 'dashicons-buddicons-replies',
		'dashicons-buddicons-topics', 'dashicons-buddicons-tracking', 'dashicons-building', 'dashicons-businessman',
		'dashicons-businessperson', 'dashicons-businesswoman', 'dashicons-button', 'dashicons-calculator',
		'dashicons-calendar', 'dashicons-calendar-alt', 'dashicons-camera', 'dashicons-camera-alt',
		'dashicons-car', 'dashicons-carrot', 'dashicons-cart', 'dashicons-category',
		'dashicons-chart-area', 'dashicons-chart-bar', 'dashicons-chart-line', 'dashicons-chart-pie',
		'dashicons-clipboard', 'dashicons-clock', 'dashicons-cloud', 'dashicons-cloud-download',
		'dashicons-cloud-saved', 'dashicons-cloud-upload', 'dashicons-code-standards', 'dashicons-coffee',
		'dashicons-color-picker', 'dashicons-columns', 'dashicons-controls-back', 'dashicons-controls-forward',
		'dashicons-controls-pause', 'dashicons-controls-play', 'dashicons-controls-repeat', 'dashicons-controls-skipback',
		'dashicons-controls-skipforward', 'dashicons-controls-volumeoff', 'dashicons-controls-volumeon', 'dashicons-cover-image',
		'dashicons-dashboard', 'dashicons-database', 'dashicons-database-add', 'dashicons-database-export',
		'dashicons-database-import', 'dashicons-database-remove', 'dashicons-database-view', 'dashicons-desktop',
		'dashicons-dismiss', 'dashicons-download', 'dashicons-drumstick', 'dashicons-edit',
		'dashicons-edit-large', 'dashicons-edit-page', 'dashicons-editor-aligncenter', 'dashicons-editor-alignleft',
		'dashicons-editor-alignright', 'dashicons-editor-bold', 'dashicons-editor-break', 'dashicons-editor-code',
		'dashicons-editor-contract', 'dashicons-editor-customchar', 'dashicons-editor-expand', 'dashicons-editor-help',
		'dashicons-editor-indent', 'dashicons-editor-insertmore', 'dashicons-editor-italic', 'dashicons-editor-justify',
		'dashicons-editor-kitchensink', 'dashicons-editor-ltr', 'dashicons-editor-ol', 'dashicons-editor-ol-rtl',
		'dashicons-editor-outdent', 'dashicons-editor-paragraph', 'dashicons-editor-paste-text', 'dashicons-editor-paste-word',
		'dashicons-editor-quote', 'dashicons-editor-removeformatting', 'dashicons-editor-rtl', 'dashicons-editor-spellcheck',
		'dashicons-editor-strikethrough', 'dashicons-editor-table', 'dashicons-editor-textcolor', 'dashicons-editor-ul',
		'dashicons-editor-underline', 'dashicons-editor-unlink', 'dashicons-editor-video', 'dashicons-ellipsis',
		'dashicons-email', 'dashicons-email-alt', 'dashicons-email-alt2', 'dashicons-embed-audio',
		'dashicons-embed-generic', 'dashicons-embed-photo', 'dashicons-embed-post', 'dashicons-embed-video',
		'dashicons-excerpt-view', 'dashicons-exit', 'dashicons-external', 'dashicons-facebook',
		'dashicons-facebook-alt', 'dashicons-feedback', 'dashicons-filter', 'dashicons-flag',
		'dashicons-food', 'dashicons-format-aside', 'dashicons-format-audio', 'dashicons-format-chat',
		'dashicons-format-gallery', 'dashicons-format-image', 'dashicons-format-quote', 'dashicons-format-standard',
		'dashicons-format-status', 'dashicons-format-video', 'dashicons-forms', 'dashicons-fullscreen-alt',
		'dashicons-fullscreen-exit-alt', 'dashicons-games', 'dashicons-google', 'dashicons-grid-view',
		'dashicons-groups', 'dashicons-hammer', 'dashicons-heading', 'dashicons-heart',
		'dashicons-hidden', 'dashicons-holiday', 'dashicons-hourglass', 'dashicons-html',
		'dashicons-id', 'dashicons-id-alt', 'dashicons-image-crop', 'dashicons-image-filter',
		'dashicons-image-flip-horizontal', 'dashicons-image-flip-vertical', 'dashicons-image-rotate', 'dashicons-image-rotate-left',
		'dashicons-image-rotate-right', 'dashicons-images-alt', 'dashicons-images-alt2', 'dashicons-index-card',
		'dashicons-info', 'dashicons-info-outline', 'dashicons-insert', 'dashicons-insert-after',
		'dashicons-insert-before', 'dashicons-instagram', 'dashicons-laptop', 'dashicons-layout',
		'dashicons-leftright', 'dashicons-lightbulb', 'dashicons-list-view', 'dashicons-location',
		'dashicons-location-alt', 'dashicons-lock', 'dashicons-lock-duplicate', 'dashicons-marker',
		'dashicons-media-archive', 'dashicons-media-audio', 'dashicons-media-code', 'dashicons-media-default',
		'dashicons-media-document', 'dashicons-media-interactive', 'dashicons-media-spreadsheet', 'dashicons-media-text',
		'dashicons-media-video', 'dashicons-megaphone', 'dashicons-menu', 'dashicons-menu-alt',
		'dashicons-menu-alt2', 'dashicons-menu-alt3', 'dashicons-microphone', 'dashicons-migrate',
		'dashicons-minus', 'dashicons-money', 'dashicons-money-alt', 'dashicons-move',
		'dashicons-nametag', 'dashicons-networking', 'dashicons-no', 'dashicons-no-alt',
		'dashicons-open-folder', 'dashicons-palmtree', 'dashicons-paperclip', 'dashicons-performance',
		'dashicons-pets', 'dashicons-phone', 'dashicons-playlist-audio', 'dashicons-playlist-video',
		'dashicons-plus', 'dashicons-plus-alt', 'dashicons-plus-alt2', 'dashicons-podio',
		'dashicons-portfolio', 'dashicons-post-status', 'dashicons-pressthis', 'dashicons-printer',
		'dashicons-privacy', 'dashicons-products', 'dashicons-randomize', 'dashicons-redo',
		'dashicons-rest-api', 'dashicons-rss', 'dashicons-saved', 'dashicons-schedule',
		'dashicons-screenoptions', 'dashicons-search', 'dashicons-share', 'dashicons-share-alt',
		'dashicons-share-alt2', 'dashicons-shield', 'dashicons-shield-alt', 'dashicons-shortcode',
		'dashicons-slides', 'dashicons-smartphone', 'dashicons-smiley', 'dashicons-sort',
		'dashicons-sos', 'dashicons-star-empty', 'dashicons-star-filled', 'dashicons-star-half',
		'dashicons-sticky', 'dashicons-store', 'dashicons-superhero', 'dashicons-superhero-alt',
		'dashicons-tablet', 'dashicons-tag', 'dashicons-tagcloud', 'dashicons-testimonial',
		'dashicons-text', 'dashicons-text-domain', 'dashicons-text-page', 'dashicons-thumbs-down',
		'dashicons-thumbs-up', 'dashicons-tickets', 'dashicons-tickets-alt', 'dashicons-tide',
		'dashicons-translation', 'dashicons-trash', 'dashicons-twitter', 'dashicons-twitter-alt',
		'dashicons-undo', 'dashicons-universal-access', 'dashicons-universal-access-alt', 'dashicons-unlock',
		'dashicons-update', 'dashicons-update-alt', 'dashicons-upload', 'dashicons-vault',
		'dashicons-video-alt', 'dashicons-video-alt2', 'dashicons-video-alt3', 'dashicons-visibility',
		'dashicons-warning', 'dashicons-welcome-add-page', 'dashicons-welcome-comments', 'dashicons-welcome-edit-page',
		'dashicons-welcome-learn-more', 'dashicons-welcome-view-site', 'dashicons-welcome-widgets-menus', 'dashicons-welcome-write-blog',
		'dashicons-wordpress', 'dashicons-wordpress-alt', 'dashicons-yes', 'dashicons-yes-alt',
	);
}

/**
 * Whether a value looks like an image URL / data URI rather than a
 * Dashicons class name.
 *
 * @param string $value Icon value.
 * @return bool
 */
function weblock_cf_icon_is_image( $value ) {
	return 0 === strpos( $value, 'http://' ) || 0 === strpos( $value, 'https://' )
		|| 0 === strpos( $value, 'data:' ) || 0 === strpos( $value, '/' );
}

/**
 * Render an icon picker field (preview + text input + picker button).
 * The picker modal itself is printed once per page by
 * weblock_cf_icon_picker_modal().
 *
 * @param string $name  Input name attribute.
 * @param string $value Current value.
 * @param string $id    Input id attribute.
 */
function weblock_cf_icon_field( $name, $value, $id ) {
	$value = (string) $value;
	?>
	<div class="wbcf-icon-field">
		<span class="wbcf-icon-field__preview">
			<?php if ( '' !== $value && weblock_cf_icon_is_image( $value ) ) : ?>
				<img src="<?php echo esc_url( $value ); ?>" alt="">
			<?php elseif ( '' !== $value ) : ?>
				<span class="dashicons <?php echo esc_attr( $value ); ?>"></span>
			<?php else : ?>
				<span class="dashicons dashicons-admin-generic"></span>
			<?php endif; ?>
		</span>
		<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="dashicons-admin-post">
		<button type="button" class="button wbcf-icon-field__pick"><?php esc_html_e( 'アイコンを選ぶ', 'weblock-custom-fields' ); ?></button>
	</div>
	<p class="description"><?php esc_html_e( 'Dashicons名のほか、画像URLやSVGの data URI も指定できます。', 'weblock-custom-fields' ); ?></p>
	<?php
	weblock_cf_icon_picker_modal();
}

/**
 * Print the shared icon picker modal (once per request).
 */
function weblock_cf_icon_picker_modal() {
	static $printed = false;
	if ( $printed ) {
		return;
	}
	$printed = true;
	?>
	<div class="wbcf-icon-modal" hidden>
		<div class="wbcf-icon-modal__overlay"></div>
		<div class="wbcf-icon-modal__box" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'アイコンを選択', 'weblock-custom-fields' ); ?>">
			<div class="wbcf-icon-modal__head">
				<strong><?php esc_html_e( 'アイコンを選択', 'weblock-custom-fields' ); ?></strong>
				<input type="search" class="wbcf-icon-modal__search" placeholder="<?php esc_attr_e( '検索（例: book）', 'weblock-custom-fields' ); ?>">
				<button type="button" class="button wbcf-icon-modal__close"><?php esc_html_e( '閉じる', 'weblock-custom-fields' ); ?></button>
			</div>
			<div class="wbcf-icon-modal__grid">
				<?php foreach ( weblock_cf_dashicons_list() as $icon ) : ?>
					<button type="button" class="wbcf-icon-modal__item" data-icon="<?php echo esc_attr( $icon ); ?>" title="<?php echo esc_attr( $icon ); ?>">
						<span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
						<span class="wbcf-icon-modal__name"><?php echo esc_html( str_replace( 'dashicons-', '', $icon ) ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<?php
}
