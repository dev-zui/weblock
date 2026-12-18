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
			<div class="wb-profile-card__photo">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/zui-developer.jpg' ); ?>" alt="ずい" width="800" height="800">
			</div>
			<div class="wb-profile-card__body">
				<p class="wb-profile-card__role">WeBlock 開発者</p>
				<h2 class="wb-profile-card__name">ずい<?php if ( function_exists( 'weblock_membership_official_badge' ) ) { $wb_admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) ); if ( $wb_admin ) { echo weblock_membership_official_badge( $wb_admin[0]->ID ); } } ?></h2>
				<p class="wb-profile-card__bio">アフィリエイトサイト運営からWeb制作、地域メディア、システム開発を経て、2026年12月にWeBlockを開始しました。WordPressのテーマやプラグインを開発しています。</p>
				<p class="wb-profile-card__bio">「インストールだけで使える」「テーマを変えても崩れない」ことを大事に、実際に動く形で確かめながら作っています。</p>
				<ul class="wb-profile-card__sns">
					<li><a href="https://x.com/dev_zui" target="_blank" rel="noopener">X <span>@dev_zui</span></a></li>
					<li><a href="https://note.com/dev_zui" target="_blank" rel="noopener">note <span>@dev_zui</span></a></li>
					<li><a href="https://www.instagram.com/dev_zui" target="_blank" rel="noopener">Instagram <span>@dev_zui</span></a></li>
					<li><a href="https://github.com/dev-zui" target="_blank" rel="noopener">GitHub <span>@dev-zui</span></a></li>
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
