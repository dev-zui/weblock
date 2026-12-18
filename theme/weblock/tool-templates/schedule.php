<?php
/**
 * Schedule adjustment app template.
 * /schedule/            -> create form
 * /schedule/?id=TOKEN   -> answer / results page
 */

$schedule = wb_schedule_current();
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body class="wb-tool-page">
<?php wp_body_open(); ?>

<header class="wb-tool-header">
	<div class="wb-tool-header__inner">
		<a class="wb-tool-header__brand" href="<?php echo esc_url( home_url( '/tool/schedule/' ) ); ?>">
			<span class="wb-tool-header__icon">
				<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>
			</span>
			<span class="wb-tool-header__name">スケジュール調整</span>
		</a>
		<a class="wb-tool-header__new" href="<?php echo esc_url( home_url( '/tool/schedule/' ) ); ?>">新規作成</a>
	</div>
</header>

<?php

if ( ! $schedule ) :
	$has_token = isset( $_GET['id'] ) && '' !== $_GET['id']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$times = array();
	for ( $t = 0; $t <= 24 * 60; $t += 30 ) {
		$times[] = sprintf( '%02d:%02d', intdiv( $t, 60 ), $t % 60 );
	}
	?>
	<main class="wb-tool-main wb-schedule">
			<h1 class="wb-page__title">スケジュール調整</h1>
		<p class="wb-schedule__lead">会員登録不要・完全無料。期間と時間を設定して作成すると、専用URLが発行されます。URLを開いた人は誰でも匿名で希望日時を登録できます。リンクは作成から30日間有効です。</p>

		<?php if ( $has_token ) : ?>
			<div class="wb-auth__errors"><p>指定されたスケジュールが見つかりません。URLをご確認ください。</p></div>
		<?php endif; ?>

		<div class="wb-schedule__card">
			<form id="wb-schedule-create" class="wb-schedule__form">
				<div class="wb-schedule__field">
					<label class="wb-schedule__label" for="sc-title">タイトル</label>
					<input class="wb-schedule__input" id="sc-title" type="text" name="title" placeholder="例：忘年会の日程調整" required maxlength="100">
				</div>

				<div class="wb-schedule__field">
					<label class="wb-schedule__label" for="sc-memo">メモ<span class="wb-schedule__optional">任意</span></label>
					<textarea class="wb-schedule__input wb-schedule__memo" id="sc-memo" name="memo" rows="3" placeholder="場所や備考など"></textarea>
				</div>

				<div class="wb-schedule__field">
					<span class="wb-schedule__label">期間</span>
					<div class="wb-schedule__range">
						<input class="wb-schedule__input" id="sc-start-date" type="date" name="start_date" required aria-label="開始日">
						<span class="wb-schedule__range-sep">〜</span>
						<input class="wb-schedule__input" id="sc-end-date" type="date" name="end_date" required aria-label="終了日">
					</div>
				</div>

				<div class="wb-schedule__field">
					<span class="wb-schedule__label">時間</span>
					<div class="wb-schedule__range">
						<select class="wb-schedule__input wb-schedule__select" id="sc-start-time" name="start_time" aria-label="開始時刻">
							<?php foreach ( $times as $time ) : ?>
								<option value="<?php echo esc_attr( $time ); ?>" <?php selected( $time, '09:00' ); ?>><?php echo esc_html( $time ); ?></option>
							<?php endforeach; ?>
						</select>
						<span class="wb-schedule__range-sep">〜</span>
						<select class="wb-schedule__input wb-schedule__select" id="sc-end-time" name="end_time" aria-label="終了時刻">
							<?php foreach ( $times as $time ) : ?>
								<option value="<?php echo esc_attr( $time ); ?>" <?php selected( $time, '20:00' ); ?>><?php echo esc_html( $time ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<div class="wb-schedule__field">
					<span class="wb-schedule__label">1コマの時間</span>
					<div class="wb-schedule__segmented" role="radiogroup" aria-label="1コマの時間">
						<label><input type="radio" name="slot_minutes" value="15"><span>15分</span></label>
						<label><input type="radio" name="slot_minutes" value="30" checked><span>30分</span></label>
						<label><input type="radio" name="slot_minutes" value="60"><span>60分</span></label>
					</div>
				</div>

				<?php if ( wb_turnstile_enabled() ) : ?>
					<div class="cf-turnstile wb-tool__turnstile" data-sitekey="<?php echo esc_attr( wb_turnstile_site_key() ); ?>" data-theme="light"></div>
				<?php endif; ?>
				<p class="wb-schedule__error" id="sc-create-error" hidden></p>
				<button type="submit" class="wb-auth__submit" id="sc-create-submit">スケジュールを作成する</button>
			</form>

			<div id="sc-created" hidden>
				<p class="wb-auth__notice">スケジュールを作成しました。以下のURLを参加者に共有してください。</p>
				<div class="wb-schedule__urlbox">
					<input class="wb-auth__input" id="sc-created-url" type="text" readonly>
					<button type="button" class="wb-schedule__copy" id="sc-copy">コピー</button>
				</div>
				<a class="wb-auth__submit wb-schedule__open" id="sc-created-open" href="#">作成したページを開く</a>
			</div>
		</div>
	</main>
	<?php
elseif ( wb_schedule_is_expired( $schedule ) ) :
	?>
	<main class="wb-tool-main wb-schedule">
		<h1 class="wb-page__title"><?php echo esc_html( $schedule->title ); ?></h1>
		<div class="wb-schedule__card">
			<p class="wb-schedule__lead" style="margin:0;">このスケジュールのリンクは有効期限（作成から30日間）が切れています。</p>
		</div>
		<p class="wb-single__back"><a href="<?php echo esc_url( home_url( '/tool/schedule/' ) ); ?>">新しいスケジュールを作成する</a></p>
	</main>
	<?php
else :
	list( $dates, $slot_times ) = wb_schedule_grid( $schedule );
	$answers = wb_schedule_answers( $schedule->id );
	$counts = array();
	$participants = array();
	foreach ( $answers as $answer ) {
		$slots = json_decode( $answer->slots, true );
		$slots = is_array( $slots ) ? $slots : array();
		foreach ( $slots as $slot ) {
			$counts[ $slot ] = ( $counts[ $slot ] ?? 0 ) + 1;
		}
		$participants[] = array(
			'id' => (int) $answer->id,
			'nickname' => $answer->nickname,
			'slots' => $slots,
		);
	}
	$weekdays = array( '日', '月', '火', '水', '木', '金', '土' );
	$pencil = '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>';
	$data = array(
		'token' => $schedule->token,
		'dates' => $dates,
		'times' => $slot_times,
		'slotMinutes' => (int) $schedule->slot_minutes,
		'counts' => $counts,
		'participants' => $participants,
	);
	?>
	<main class="wb-tool-main wb-schedule">
			<h1 class="wb-page__title"><?php echo esc_html( $schedule->title ); ?></h1>
		<p class="wb-schedule__meta">
			<?php echo esc_html( wp_date( 'Y年n月j日', strtotime( $schedule->start_date ) ) ); ?> 〜 <?php echo esc_html( wp_date( 'Y年n月j日', strtotime( $schedule->end_date ) ) ); ?>
			／ <?php echo esc_html( $schedule->start_time ); ?>〜<?php echo esc_html( $schedule->end_time ); ?>
			（1コマ<?php echo esc_html( $schedule->slot_minutes ); ?>分）
			<br>リンク有効期限：<?php echo esc_html( wp_date( 'Y年n月j日', wb_schedule_expires_at( $schedule ) ) ); ?>まで
		</p>
		<?php if ( $schedule->memo ) : ?>
			<p class="wb-schedule__memo-text"><?php echo nl2br( esc_html( $schedule->memo ) ); ?></p>
		<?php endif; ?>

		<div class="wb-schedule__share">
			<input class="wb-auth__input" id="sc-share-url" type="text" readonly value="<?php echo esc_attr( home_url( '/tool/schedule/?id=' . $schedule->token ) ); ?>">
			<button type="button" class="wb-schedule__copy" data-copy-target="sc-share-url">URLをコピー</button>
		</div>

		<section class="wb-schedule__section">
			<h2 class="wb-schedule__heading">希望日時を選択</h2>
			<p class="wb-schedule__hint">参加できる日時をタップして選択してください。数字はその日時に登録済みの人数です。</p>
			<div class="wb-schedule__gridwrap">
				<table class="wb-schedule__grid" id="sc-grid">
					<thead>
						<tr>
							<th class="wb-schedule__corner"></th>
							<?php foreach ( $dates as $date ) : ?>
								<?php $ts = strtotime( $date ); ?>
								<th class="<?php echo in_array( gmdate( 'w', $ts ), array( '0', '6' ), true ) ? 'is-weekend' : ''; ?>">
									<?php echo esc_html( gmdate( 'n/j', $ts ) ); ?><span>（<?php echo esc_html( $weekdays[ gmdate( 'w', $ts ) ] ); ?>）</span>
								</th>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $slot_times as $time ) : ?>
							<tr>
								<th class="wb-schedule__time"><?php echo esc_html( $time ); ?></th>
								<?php foreach ( $dates as $date ) : ?>
									<?php
									$key = $date . ' ' . $time;
									$count = $counts[ $key ] ?? 0;
									?>
									<td>
										<button type="button" class="wb-schedule__cell" data-slot="<?php echo esc_attr( $key ); ?>" data-count="<?php echo esc_attr( $count ); ?>" aria-pressed="false">
											<?php echo $count ? esc_html( $count ) : ''; ?>
										</button>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<p class="wb-schedule__selected" id="sc-selected-count">選択中：0コマ</p>
		</section>

		<section class="wb-schedule__section wb-schedule__card" id="sc-answer-box">
			<h2 class="wb-schedule__heading" id="sc-answer-heading">ニックネームとパスワードで登録</h2>
			<p class="wb-schedule__hint" id="sc-answer-hint">パスワードは、後から回答を変更するときに使います。</p>
			<form id="wb-schedule-answer">
				<label class="wb-auth__label" for="sc-nickname">ニックネーム</label>
				<input class="wb-auth__input" id="sc-nickname" type="text" name="nickname" required maxlength="50" autocomplete="nickname">
				<div id="sc-password-wrap">
					<label class="wb-auth__label" for="sc-password">パスワード（4文字以上）</label>
					<span class="wb-password-wrap">
					<input class="wb-auth__input" id="sc-password" type="password" name="password" required minlength="4" autocomplete="new-password">
					<button type="button" class="wb-password-toggle" aria-label="パスワードを表示" aria-pressed="false">
<svg class="wb-icon-eye" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
<svg class="wb-icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
</button>
					</span>
				</div>
				<?php if ( wb_turnstile_enabled() ) : ?>
					<div class="cf-turnstile wb-tool__turnstile" data-sitekey="<?php echo esc_attr( wb_turnstile_site_key() ); ?>" data-theme="light"></div>
				<?php endif; ?>
				<p class="wb-schedule__error" id="sc-answer-error" hidden></p>
				<button type="submit" class="wb-auth__submit" id="sc-answer-submit">この内容で登録する</button>
				<div class="wb-schedule__edit-actions" id="sc-edit-actions" hidden>
					<button type="button" class="wb-profile-row__cancel" id="sc-edit-cancel">編集をやめる</button>
					<button type="button" class="wb-schedule__delete" id="sc-edit-delete">回答を削除する</button>
				</div>
			</form>
		</section>

		<section class="wb-schedule__section">
			<h2 class="wb-schedule__heading">参加者（<?php echo esc_html( count( $participants ) ); ?>人）</h2>
			<?php if ( ! $participants ) : ?>
				<p class="wb-schedule__hint">まだ回答がありません。</p>
			<?php else : ?>
				<ul class="wb-schedule__participants">
					<?php foreach ( $participants as $participant ) : ?>
						<li>
							<span class="wb-schedule__participant-name"><?php echo esc_html( $participant['nickname'] ); ?></span>
							<span class="wb-schedule__participant-count"><?php echo esc_html( count( $participant['slots'] ) ); ?>コマ</span>
							<button type="button" class="wb-profile-row__edit" data-edit-answer="<?php echo esc_attr( $participant['id'] ); ?>"
								aria-label="<?php echo esc_attr( $participant['nickname'] ); ?>さんの回答を編集"><?php echo $pencil; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
						</li>
					<?php endforeach; ?>
				</ul>
				<form id="sc-edit-auth" class="wb-schedule__card" hidden>
					<p class="wb-schedule__hint">登録時に設定したパスワードを入力してください。</p>
					<label class="wb-auth__label" for="sc-edit-password">パスワード</label>
					<span class="wb-password-wrap">
					<input class="wb-auth__input" id="sc-edit-password" type="password" autocomplete="current-password">
					<button type="button" class="wb-password-toggle" aria-label="パスワードを表示" aria-pressed="false">
<svg class="wb-icon-eye" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
<svg class="wb-icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
</button>
					</span>
					<p class="wb-schedule__error" id="sc-edit-error" hidden></p>
					<div class="wb-profile-row__buttons">
						<button type="submit" class="wb-profile-row__save">編集する</button>
						<button type="button" class="wb-profile-row__cancel" id="sc-edit-auth-cancel">キャンセル</button>
					</div>
				</form>
			<?php endif; ?>
		</section>

		<p class="wb-single__back"><a href="<?php echo esc_url( home_url( '/tool/schedule/' ) ); ?>">新しいスケジュールを作成する</a></p>
	</main>
	<script>window.WB_SCHEDULE_DATA = <?php echo wp_json_encode( $data ); ?>;</script>
	<?php
endif;
?>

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
