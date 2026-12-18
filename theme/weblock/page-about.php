<?php
/**
 * Developer profile page (/about/).
 */
get_header();
?>
<section class="wb-pagehead">
	<div class="wb-container">
		<p class="wb-section__eyebrow">About</p>
		<h1>開発者について</h1>
	</div>
</section>

<section class="wb-section wb-about">
	<div class="wb-container wb-container--narrow">
		<div class="wb-profile-card">
			<div class="wb-profile-card__head">
				<div class="wb-profile-card__photo">
					<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/zui-developer.jpg' ); ?>" alt="ずい" width="800" height="800">
				</div>
				<div class="wb-profile-card__ident">
					<p class="wb-profile-card__role">WeBlock 開発者</p>
				<h2 class="wb-profile-card__name">ずい<?php if ( function_exists( 'weblock_membership_official_badge' ) ) { $wb_admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) ); if ( $wb_admin ) { echo weblock_membership_official_badge( $wb_admin[0]->ID ); } } ?></h2>
				</div>
			</div>
			<div class="wb-profile-card__body">
				<p class="wb-profile-card__bio">アフィリエイトサイト運営からWeb制作、地域メディア、システム開発を経て、2026年12月にWeBlockを開始しました。WordPressのテーマやプラグインを開発しています。</p>
				<p class="wb-profile-card__bio">「インストールだけで使える」「テーマを変えても崩れない」ことを大事に、実際に動く形で確かめながら作っています。</p>
				<ul class="wb-profile-card__sns">
					<li><a href="https://x.com/dev_zui" target="_blank" rel="noopener" aria-label="X @dev_zui" title="X @dev_zui"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3l-4.9-6.4L6.4 22H3.3l7.3-8.3L2.8 2h6.4l4.4 5.9L18.9 2zm-1.1 18h1.7L7.1 3.9H5.3L17.8 20z"/></svg></a></li>
					<li><a href="https://note.com/dev_zui" target="_blank" rel="noopener" aria-label="note @dev_zui" title="note @dev_zui"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V6.5C4 5.1 5.1 4 6.5 4H9l7 9.3V4h4v16h-2.5L10.5 10.7V20H4z"/></svg></a></li>
					<li><a href="https://www.instagram.com/dev_zui" target="_blank" rel="noopener" aria-label="Instagram @dev_zui" title="Instagram @dev_zui"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor" stroke="none"/></svg></a></li>
					<li><a href="https://github.com/dev-zui" target="_blank" rel="noopener" aria-label="GitHub @dev-zui" title="GitHub @dev-zui"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-3.2 19.5c.5.1.7-.2.7-.5v-1.7c-2.8.6-3.4-1.3-3.4-1.3-.4-1.2-1.1-1.5-1.1-1.5-.9-.6.1-.6.1-.6 1 .1 1.5 1 1.5 1 .9 1.6 2.4 1.1 3 .9.1-.7.4-1.1.6-1.4-2.2-.2-4.6-1.1-4.6-4.9 0-1.1.4-2 1-2.7-.1-.2-.4-1.2.1-2.6 0 0 .8-.3 2.7 1a9.4 9.4 0 0 1 5 0c1.9-1.3 2.7-1 2.7-1 .5 1.4.2 2.4.1 2.6.6.7 1 1.6 1 2.7 0 3.8-2.4 4.7-4.6 4.9.4.3.7.9.7 1.9V21c0 .3.2.6.7.5A10 10 0 0 0 12 2z"/></svg></a></li>
					<li><a href="https://discord.gg/dP9THWzRZ" target="_blank" rel="noopener" aria-label="Discord WeBlockサーバー" title="Discord WeBlockサーバー"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.3 4.4A19.8 19.8 0 0 0 15.4 3l-.2.5a18 18 0 0 1 4.5 2.2 15.6 15.6 0 0 0-13.4 0A18 18 0 0 1 10.8 3.5L10.6 3a19.8 19.8 0 0 0-4.9 1.5A20.4 20.4 0 0 0 2.2 18a19.9 19.9 0 0 0 6 3l.5-.7a12.8 12.8 0 0 1-2-1c.2-.1.3-.2.5-.3a14.2 14.2 0 0 0 12 0l.5.3c-.6.4-1.3.7-2 1l.5.7a19.8 19.8 0 0 0 6-3 20.3 20.3 0 0 0-3.9-13.6zM8.7 15.3c-1.2 0-2.1-1-2.1-2.3s.9-2.3 2.1-2.3 2.2 1 2.1 2.3c0 1.3-.9 2.3-2.1 2.3zm6.6 0c-1.2 0-2.1-1-2.1-2.3s.9-2.3 2.1-2.3 2.2 1 2.1 2.3c0 1.3-.9 2.3-2.1 2.3z"/></svg></a></li>
				</ul>
				<p class="wb-profile-card__actions">
					<a class="wb-btn wb-btn--primary" href="<?php echo esc_url( home_url( '/products/' ) ); ?>">プロダクトを見る</a>
					<a class="wb-btn wb-btn--ghost" href="<?php echo esc_url( home_url( '/forum/' ) ); ?>">フォーラム</a>
				</p>
			</div>
		</div>

		<div class="wb-about__block">
			<h2 class="wb-about__heading">WeBlockについて</h2>
			<p>WeBlockは、WordPressでサイトを作る人のためのプラグインとテーマを作っている個人開発のブランドです。アフィリエイトやブログ運営で「あと少し」が足りない場面を、インストールだけで埋められるプロダクトを目指しています。</p>
		</div>

		<div class="wb-about__block">
			<h2 class="wb-about__heading">なぜ無料なのか</h2>
			<p>まずは実際に使ってもらい、現場の声を聞きながらプロダクトを磨くためです。現在公開しているプロダクトは完全無料で、無料の機能を後から有料にすることはありません。将来的には、新しい有料プロダクトや追加機能で収益化していく予定です。</p>
		</div>

		<div class="wb-about__block">
			<h2 class="wb-about__heading">サポートについて</h2>
			<p>不具合の報告・使い方の質問・要望は<a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>">フォーラム</a>で受け付けています。個人開発のため返信まで時間をいただく場合がありますが、いただいた報告はすべて確認し、修正や改善に反映していきます。</p>
		</div>

		<div class="wb-about__block">
			<h2 class="wb-about__heading">経歴</h2>
			<ul class="wb-timeline">
				<li><span>2021年12月</span>アフィリエイトサイト運営を開始</li>
				<li><span>2023年8月</span>Web制作の受託を開始</li>
				<li><span>2024年2月</span>地域Webメディアを運営</li>
				<li><span>2025年6月</span>地域掲示板サイトを運営</li>
				<li><span>2026年2月</span>民間企業でシステム開発に従事</li>
				<li><span>2026年12月</span>WeBlockを開始</li>
			</ul>
		</div>
	</div>
</section>
<?php get_footer(); ?>
