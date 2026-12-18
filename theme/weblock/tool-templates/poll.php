<?php
/**
 * Anonymous poll app template.
 * /poll/            -> create form
 * /poll/?id=TOKEN   -> vote / results page
 */

$poll = wb_poll_current();
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body class="wb-tool-page wb-tool-page--poll">
<?php wp_body_open(); ?>

<header class="wb-tool-header">
	<div class="wb-tool-header__inner">
		<a class="wb-tool-header__brand" href="<?php echo esc_url( home_url( '/tool/poll/' ) ); ?>">
			<span class="wb-tool-header__icon">
				<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M7 15v3"/><path d="M12 10v8"/><path d="M17 5v13"/></svg>
			</span>
			<span class="wb-tool-header__name">匿名投票</span>
		</a>
		<a class="wb-tool-header__new" href="<?php echo esc_url( home_url( '/tool/poll/' ) ); ?>">新規作成</a>
	</div>
</header>

<?php if ( ! $poll ) : ?>
	<?php $has_token = isset( $_GET['id'] ) && '' !== $_GET['id']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
	<main class="wb-tool-main wb-poll">
		<h1 class="wb-page__title">匿名投票・アンケート</h1>
		<p class="wb-schedule__lead">会員登録不要・完全無料。質問と選択肢を設定して作成すると、専用URLが発行されます。URLを開いた人は誰でも匿名で投票できます。リンクは作成から30日間有効です。</p>

		<?php if ( $has_token ) : ?>
			<div class="wb-auth__errors"><p>指定された投票が見つかりません。URLをご確認ください。</p></div>
		<?php endif; ?>

		<div class="wb-schedule__card">
			<form id="wb-poll-create" class="wb-poll__form">
				<label class="wb-auth__label" for="wb-poll-title">質問・タイトル</label>
				<input class="wb-auth__input" type="text" id="wb-poll-title" name="title" maxlength="191" placeholder="例：次の飲み会、どのお店がいい？" required>

				<label class="wb-auth__label" for="wb-poll-description">説明<span class="wb-poll__optional">任意</span></label>
				<textarea class="wb-auth__input wb-poll__textarea" id="wb-poll-description" name="description" rows="3" placeholder="補足があれば入力してください"></textarea>

				<span class="wb-auth__label">選択肢</span>
				<div id="wb-poll-options" class="wb-poll__options">
					<div class="wb-poll__option-row">
						<input class="wb-auth__input" type="text" name="options[]" maxlength="191" placeholder="選択肢1" required>
					</div>
					<div class="wb-poll__option-row">
						<input class="wb-auth__input" type="text" name="options[]" maxlength="191" placeholder="選択肢2" required>
					</div>
					<div class="wb-poll__option-row">
						<input class="wb-auth__input" type="text" name="options[]" maxlength="191" placeholder="選択肢3（任意）">
					</div>
				</div>
				<button type="button" id="wb-poll-add-option" class="wb-poll__add">＋ 選択肢を追加</button>

				<div class="wb-poll__settings">
					<label class="wb-poll__check">
						<input type="checkbox" name="multiple" value="1">
						<span>複数選択を許可する</span>
					</label>
					<div class="wb-poll__setting">
						<label class="wb-auth__label" for="wb-poll-show">結果の表示</label>
						<select class="wb-auth__input" id="wb-poll-show" name="show_results">
							<option value="after">投票した後に表示</option>
							<option value="always">投票前から表示</option>
						</select>
					</div>
					<div class="wb-poll__setting">
						<label class="wb-auth__label" for="wb-poll-deadline">締切<span class="wb-poll__optional">任意</span></label>
						<input class="wb-auth__input" type="datetime-local" id="wb-poll-deadline" name="deadline">
					</div>
				</div>

				<?php if ( wb_turnstile_enabled() ) : ?>
					<div class="cf-turnstile wb-tool__turnstile" data-sitekey="<?php echo esc_attr( wb_turnstile_site_key() ); ?>" data-theme="light"></div>
				<?php endif; ?>

				<p class="wb-schedule__error" id="wb-poll-create-error" hidden></p>
				<button type="submit" class="wb-auth__submit">投票を作成する</button>
			</form>
		</div>
	</main>
<?php else : ?>
	<?php
	$results  = wb_poll_results( $poll );
	$closed   = wb_poll_closed( $poll );
	$expired  = wb_poll_expired( $poll );
	$has_voted = ! empty( $results['mine'] );
	$show_results = $closed || $has_voted || 'always' === $poll->show_results;
	$poll_url = home_url( '/tool/poll/?id=' . $poll->token );
	?>
	<main class="wb-tool-main wb-poll">
		<h1 class="wb-page__title"><?php echo esc_html( $poll->title ); ?></h1>
		<?php if ( $poll->description ) : ?>
			<p class="wb-schedule__lead"><?php echo nl2br( esc_html( $poll->description ) ); ?></p>
		<?php endif; ?>

		<div class="wb-schedule__card">
			<?php if ( $expired ) : ?>
				<div class="wb-auth__errors"><p>この投票リンクは有効期限（作成から30日）が切れています。</p></div>
			<?php elseif ( $closed ) : ?>
				<div class="wb-auth__notice"><p>この投票は締め切られました。結果のみ表示しています。</p></div>
			<?php endif; ?>

			<p class="wb-poll__meta">
				<span data-poll-voters><?php echo esc_html( $results['voters'] ); ?></span>人が投票
				<?php if ( $poll->multiple ) : ?>・複数選択可<?php endif; ?>
				<?php if ( $poll->deadline && ! $expired ) : ?>
					・締切 <?php echo esc_html( wp_date( 'n月j日 H:i', strtotime( $poll->deadline . ' UTC' ) ) ); ?>
				<?php endif; ?>
			</p>

			<form id="wb-poll-vote" data-token="<?php echo esc_attr( $poll->token ); ?>" data-multiple="<?php echo $poll->multiple ? '1' : '0'; ?>">
				<div class="wb-poll__choices">
					<?php foreach ( $results['options'] as $option ) : ?>
						<?php
						$is_mine = in_array( (int) $option->id, $results['mine'], true );
						$percent = $results['voters'] > 0 ? round( $option->votes / $results['voters'] * 100 ) : 0;
						?>
						<label class="wb-poll__choice<?php echo $is_mine ? ' is-mine' : ''; ?>" data-option-id="<?php echo esc_attr( $option->id ); ?>">
							<span class="wb-poll__bar" data-poll-bar style="width: <?php echo $show_results ? esc_attr( $percent ) : 0; ?>%"></span>
							<input type="<?php echo $poll->multiple ? 'checkbox' : 'radio'; ?>" name="option_ids[]" value="<?php echo esc_attr( $option->id ); ?>"
								<?php checked( $is_mine ); ?> <?php disabled( $closed ); ?>>
							<span class="wb-poll__choice-label"><?php echo esc_html( $option->label ); ?></span>
							<span class="wb-poll__choice-result" data-poll-result <?php echo $show_results ? '' : 'hidden'; ?>>
								<span data-poll-votes><?php echo esc_html( $option->votes ); ?></span>票・<span data-poll-percent><?php echo esc_html( $percent ); ?></span>%
							</span>
						</label>
					<?php endforeach; ?>
				</div>

				<?php if ( ! $closed ) : ?>
					<?php if ( wb_turnstile_enabled() ) : ?>
						<div class="cf-turnstile wb-tool__turnstile" data-sitekey="<?php echo esc_attr( wb_turnstile_site_key() ); ?>" data-theme="light"></div>
					<?php endif; ?>
					<p class="wb-schedule__error" id="wb-poll-vote-error" hidden></p>
					<p class="wb-poll__done" id="wb-poll-vote-done" <?php echo $has_voted ? '' : 'hidden'; ?>>投票済みです。選び直して再投票もできます。</p>
					<button type="submit" class="wb-auth__submit"><?php echo $has_voted ? '投票を変更する' : '投票する'; ?></button>
				<?php endif; ?>
			</form>

			<div class="wb-poll__share">
				<label class="wb-auth__label" for="wb-poll-url">共有URL</label>
				<div class="wb-poll__share-row">
					<input class="wb-auth__input" type="text" id="wb-poll-url" value="<?php echo esc_url( $poll_url ); ?>" readonly>
					<button type="button" class="wb-schedule__copy" id="wb-poll-copy">コピー</button>
				</div>
			</div>
		</div>
	</main>
<?php endif; ?>

<footer class="wb-tool-footer">
	<div class="wb-tool-footer__inner">
		<span class="wb-tool-footer__label">開発・運営</span>
		<a class="wb-tool-footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/weblock-logo.png' ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
		</a>
		<p class="wb-tool-footer__copy">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
