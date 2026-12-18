<?php
/**
 * Demo sites: 4 industries, 4 completely different templates.
 * restaurant = LP / construction = portal / sales = corporate HP / web = gallery.
 */
$wb_demo_slug = get_query_var( 'wb_demo' );
$wb_demo_titles = array(
	'restaurant'   => '和食ダイニング 凛',
	'construction' => '青空建設',
	'sales'        => '営業支援パートナーズ',
	'web'          => 'Web Studio Nova',
);
if ( ! isset( $wb_demo_titles[ $wb_demo_slug ] ) ) { $wb_demo_slug = 'web'; }
$wb_demo_name = $wb_demo_titles[ $wb_demo_slug ];
$wb_img = get_template_directory_uri() . '/assets/img/demo/' . $wb_demo_slug;
$wb_contact = home_url( '/contact/' );
$wb_home = home_url( '/' );
$wb_logo_wh = get_template_directory_uri() . '/assets/img/weblock-logo-white.png';
$wb_logo = get_template_directory_uri() . '/assets/img/weblock-logo.png';
?><!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html( $wb_demo_name ); ?> | デモサイト - WeBlock</title>
<meta name="description" content="<?php echo esc_html( $wb_demo_name ); ?>のホームページデモです。WeBlock制作のデモサイトです。">
<?php wp_head(); ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Noto+Serif+JP:wght@500;700;900&family=Zen+Kaku+Gothic+New:wght@500;700;900&family=Archivo:wght@600;800;900&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;-webkit-font-smoothing:antialiased}img{max-width:100%;display:block}a{text-decoration:none}
.rv{opacity:0;transform:translateY(28px);transition:opacity .8s ease,transform .8s ease}.rv.on{opacity:1;transform:none}
@media(prefers-reduced-motion:reduce){.rv{opacity:1;transform:none;transition:none}html{scroll-behavior:auto}}
</style>
</head>
<body class="demo-<?php echo esc_attr( $wb_demo_slug ); ?>">
<?php if ( 'restaurant' === $wb_demo_slug ) : ?>
<!-- ============ 飲食店 LP : 和風ダーク・縦書き・予約導線 ============ -->
<style>
.demo-restaurant{background:#120d09;color:#f3e9d7;font-family:"Noto Serif JP",serif;line-height:1.9}
.r-head{position:fixed;inset:0 0 auto;z-index:50;display:flex;justify-content:space-between;align-items:center;padding:18px 5vw;background:linear-gradient(rgba(10,6,3,.75),transparent)}
.r-logo{font-size:22px;font-weight:900;letter-spacing:.35em;color:#f3e9d7}.r-logo small{display:block;font-size:9px;letter-spacing:.5em;color:#c9a86a}
.r-nav{display:flex;gap:34px;align-items:center}.r-nav a{color:#f3e9d7;font-size:13px;letter-spacing:.25em}
.r-tel{border:1px solid #c9a86a;color:#e8cf9e!important;padding:8px 20px}
.r-hero{position:relative;min-height:100svh;display:flex;align-items:flex-end;overflow:hidden}
.r-hero img.bg{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;animation:rzoom 14s ease-out both}
@keyframes rzoom{from{transform:scale(1.12)}to{transform:scale(1)}}
.r-hero:before{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(8,4,2,.82) 0%,rgba(8,4,2,.35) 55%,transparent),linear-gradient(transparent 55%,rgba(18,13,9,.95));z-index:1}
.r-hero-in{position:relative;z-index:2;padding:0 5vw 12vh;max-width:820px}
.r-hero .en{color:#c9a86a;letter-spacing:.55em;font-size:11px}
.r-hero h1{color:#f7efe0;font-size:clamp(42px,7.5vw,84px);line-height:1.35;margin:18px 0;font-weight:900}
.r-hero h1 em{font-style:normal;color:#e8cf9e}
.r-hero p{max-width:520px;color:#e6d9c3}
.r-btns{display:flex;gap:16px;flex-wrap:wrap;margin-top:36px}
.r-btn{background:#a63d1f;color:#fff;padding:16px 44px;letter-spacing:.3em;font-size:14px;transition:.3s}
.r-btn:hover{background:#c24e28;transform:translateY(-2px)}
.r-btn.ghost{background:transparent;border:1px solid rgba(243,233,215,.6);color:#f3e9d7}
.r-vert{position:absolute;right:4vw;top:22vh;z-index:2;writing-mode:vertical-rl;letter-spacing:.6em;font-size:14px;color:rgba(243,233,215,.85)}
.r-info{position:relative;z-index:2;display:flex;gap:0;border-top:1px solid rgba(201,168,106,.35);background:rgba(10,6,3,.55);backdrop-filter:blur(6px)}
.r-info div{flex:1;padding:18px 5vw;border-right:1px solid rgba(201,168,106,.25);font-size:13px;letter-spacing:.15em}
.r-info b{color:#c9a86a;display:block;font-size:10px;letter-spacing:.4em}
.r-sec{padding:120px 5vw;max-width:1240px;margin:auto}
.r-head2{text-align:center;margin-bottom:64px}
.r-head2 .en{color:#c9a86a;letter-spacing:.55em;font-size:11px}
.r-head2 h2{font-size:clamp(30px,4.5vw,46px);margin:12px 0 0;letter-spacing:.2em}
.r-head2:after{content:"";display:block;width:1px;height:56px;background:#c9a86a;margin:26px auto 0}
.r-concept{display:grid;grid-template-columns:1.15fr 1fr;gap:6vw;align-items:center}
.r-concept .ph{position:relative}.r-concept .ph img{height:560px;width:100%;object-fit:cover}
.r-concept .ph:after{content:"";position:absolute;inset:18px -18px -18px 18px;border:1px solid #c9a86a;z-index:-1}
.r-concept h3{font-size:clamp(26px,3.4vw,38px);line-height:1.6;margin:0 0 24px}
.r-concept p{color:#d8c8ab}
.r-sign{margin-top:32px;letter-spacing:.3em}.r-sign b{font-size:20px;color:#e8cf9e}
.r-menu{background:#1a130c}
.r-course{display:grid;grid-template-columns:repeat(3,1fr);gap:28px}
.r-course article{background:#120d09;border:1px solid rgba(201,168,106,.3);overflow:hidden;transition:.35s}
.r-course article:hover{transform:translateY(-8px);border-color:#c9a86a}
.r-course img{height:210px;width:100%;object-fit:cover}
.r-course .in{padding:28px}
.r-course h3{margin:0 0 6px;font-size:21px;letter-spacing:.15em}
.r-course .price{color:#e8cf9e;font-size:26px;font-weight:900}
.r-course ul{list-style:none;padding:0;margin:16px 0 0;color:#d8c8ab}
.r-course li{display:flex;justify-content:space-between;gap:12px;padding:7px 0;border-bottom:1px dotted rgba(201,168,106,.35);font-size:14px;color:#d8c8ab}
.r-badge{display:inline-block;background:#a63d1f;color:#fff;font-size:11px;letter-spacing:.3em;padding:3px 12px;margin-bottom:12px}
.r-gallery{display:grid;grid-template-columns:2fr 1fr 1fr;grid-auto-rows:240px;gap:14px}
.r-gallery img{width:100%;height:100%;object-fit:cover;transition:.5s}
.r-gallery a{overflow:hidden}.r-gallery a:hover img{transform:scale(1.07)}
.r-gallery .big{grid-row:span 2}
.r-chef{position:relative;padding:150px 5vw;text-align:center;overflow:hidden}
.r-chef img.bg{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center 70%}
.r-chef:before{content:"";position:absolute;inset:0;background:rgba(10,6,3,.78)}
.r-chef-in{position:relative;max-width:760px;margin:auto}
.r-chef h2{font-size:clamp(28px,4vw,42px);letter-spacing:.2em;line-height:1.6}
.r-chef p{color:#e6d9c3}
.r-access{display:grid;grid-template-columns:1fr 1fr;gap:6vw;align-items:start}
.r-table{width:100%;border-collapse:collapse}
.r-table th,.r-table td{padding:16px 8px;border-bottom:1px solid rgba(201,168,106,.3);text-align:left;font-weight:500}
.r-table th{color:#c9a86a;letter-spacing:.25em;width:34%;font-size:13px}
.r-map{height:100%;min-height:340px;background:linear-gradient(135deg,#241a10,#171008);border:1px solid rgba(201,168,106,.35);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;color:#c9a86a;letter-spacing:.3em}
.r-cta{text-align:center;background:linear-gradient(#1a130c,#120d09);border-top:1px solid rgba(201,168,106,.3)}
.r-cta h2{font-size:clamp(28px,4.5vw,44px);letter-spacing:.25em}
.r-foot{padding:64px 5vw 110px;text-align:center;border-top:1px solid rgba(201,168,106,.25);color:#a8926e;font-size:13px;letter-spacing:.2em}
.r-foot img{height:28px;margin:14px auto}
.r-fix{position:fixed;left:0;right:0;bottom:0;z-index:60;display:none}
.r-fix a{flex:1;text-align:center;padding:16px;background:#a63d1f;color:#fff;letter-spacing:.3em}
.r-fix a+a{background:#241a10;color:#e8cf9e}
@media(max-width:860px){.r-nav a:not(.r-tel){display:none}.r-vert{display:none}.r-concept,.r-access{grid-template-columns:1fr}.r-course{grid-template-columns:1fr}.r-gallery{grid-template-columns:1fr 1fr;grid-auto-rows:170px}.r-info{flex-wrap:wrap}.r-info div{flex:1 1 50%}.r-fix{display:flex}.r-sec{padding:80px 6vw}}
</style>
<header class="r-head">
	<a class="r-logo" href="#">凛<small>WASHOKU DINING RIN</small></a>
	<nav class="r-nav"><a href="#concept">こだわり</a><a href="#menu">お品書き</a><a href="#gallery">店内</a><a href="#access">アクセス</a><a class="r-tel" href="#reserve">ご予約 03-0000-0000</a></nav>
</header>
<section class="r-hero">
	<img class="bg" src="<?php echo esc_url( $wb_img . '.jpg' ); ?>" alt="和食ダイニング凛の店内と料理">
	<p class="r-vert">旬を味わう、静かな贅沢</p>
	<div class="r-hero-in">
		<p class="en">SEASONAL JAPANESE CUISINE</p>
		<h1>季節の味を、<br><em>静かな時間</em>とともに。</h1>
		<p>市場で朝に仕入れた旬の魚と野菜を、料理長が一皿ずつ仕上げます。カウンター8席、個室2室。大切な方との一席に。</p>
		<div class="r-btns"><a class="r-btn" href="#reserve">ご予約はこちら</a><a class="r-btn ghost" href="#menu">お品書きを見る</a></div>
	</div>
</section>
<div class="r-info">
	<div><b>OPEN</b>17:00 – 23:00（L.O. 22:00）</div>
	<div><b>CLOSED</b>日曜・祝日</div>
	<div><b>SEATS</b>カウンター8席／個室2室</div>
	<div><b>ACCESS</b>銀座駅 A3出口より徒歩3分</div>
</div>
<section class="r-sec" id="concept">
	<div class="r-head2 rv"><p class="en">CONCEPT</p><h2>こだわり</h2></div>
	<div class="r-concept">
		<div class="ph rv"><img src="<?php echo esc_url( $wb_img . '-3.jpg' ); ?>" alt="旬の料理"></div>
		<div class="rv">
			<h3>素材の声を聞き、<br>引き算で仕上げる。</h3>
			<p>凛の料理は、味付けを足すことより、素材そのものの香りと食感を残すことを大切にしています。朝獲れの魚は昆布締めで旨みを引き出し、野菜は土の香りを残して炭火で焼く。</p>
			<p>器は益子・有田の作家もの。季節ごとに献立も器も替わり、訪れるたびに新しい景色が広がります。</p>
			<p class="r-sign">料理長　<b>佐藤 凛太郎</b></p>
		</div>
	</div>
</section>
<section class="r-sec r-menu" id="menu" style="max-width:none">
	<div style="max-width:1240px;margin:auto">
	<div class="r-head2 rv"><p class="en">MENU</p><h2>お品書き</h2></div>
	<div class="r-course">
		<article class="rv"><img src="<?php echo esc_url( $wb_img . '-4.jpg' ); ?>" alt="おまかせコース"><div class="in"><span class="r-badge">人気 No.1</span><h3>料理長おまかせコース</h3><p class="price">¥8,800<span style="font-size:13px">（税込）</span></p><ul><li><span>先付・八寸</span><span>季節の小鉢5種</span></li><li><span>お造り</span><span>本日の鮮魚3種</span></li><li><span>焼物</span><span>炭火焼き</span></li><li><span>食事・甘味</span><span>土鍋ご飯／自家製甘味</span></li></ul></div></article>
		<article class="rv"><img src="<?php echo esc_url( $wb_img . '-2.jpg' ); ?>" alt="個室コース"><div class="in"><span class="r-badge">個室限定</span><h3>凛 特別コース</h3><p class="price">¥13,200<span style="font-size:13px">（税込）</span></p><ul><li><span>先付・八寸</span><span>季節の小鉢7種</span></li><li><span>お造り</span><span>本日の鮮魚5種</span></li><li><span>強肴</span><span>和牛炭火焼き</span></li><li><span>食事・甘味</span><span>土鍋ご飯／抹茶と甘味</span></li></ul></div></article>
		<article class="rv"><img src="<?php echo esc_url( $wb_img . '.jpg' ); ?>" alt="アラカルト"><div class="in"><span class="r-badge">気軽に</span><h3>アラカルト</h3><p class="price">¥680〜<span style="font-size:13px">（税込）</span></p><ul><li><span>本日のお造り</span><span>¥1,480</span></li><li><span>旬野菜の炭火焼き</span><span>¥880</span></li><li><span>出汁巻き玉子</span><span>¥680</span></li><li><span>土鍋ご飯</span><span>¥1,280</span></li></ul></div></article>
	</div>
	</div>
</section>
<section class="r-sec" id="gallery">
	<div class="r-head2 rv"><p class="en">GALLERY</p><h2>店内と料理</h2></div>
	<div class="r-gallery rv">
		<a class="big" href="#gallery"><img src="<?php echo esc_url( $wb_img . '.jpg' ); ?>" alt="店内"></a>
		<a href="#gallery"><img src="<?php echo esc_url( $wb_img . '-3.jpg' ); ?>" alt="料理"></a>
		<a href="#gallery"><img src="<?php echo esc_url( $wb_img . '-2.jpg' ); ?>" alt="カウンター"></a>
		<a href="#gallery"><img src="<?php echo esc_url( $wb_img . '-4.jpg' ); ?>" alt="器"></a>
		<a href="#gallery"><img src="<?php echo esc_url( $wb_img . '-3.jpg' ); ?>" alt="季節の皿" style="object-position:center 80%"></a>
	</div>
</section>
<section class="r-chef">
	<img class="bg" src="<?php echo esc_url( $wb_img . '-2.jpg' ); ?>" alt="">
	<div class="r-chef-in rv">
		<p class="en" style="color:#c9a86a;letter-spacing:.55em;font-size:11px">MESSAGE</p>
		<h2>「また来たい」と思える<br>一席でありたい。</h2>
		<p>記念日、接待、久しぶりの再会。凛で過ごす時間が、皆さまの大切な記憶のひとつになるよう、一皿一皿に心を込めてお迎えします。</p>
	</div>
</section>
<section class="r-sec" id="access">
	<div class="r-head2 rv"><p class="en">ACCESS</p><h2>店舗情報</h2></div>
	<div class="r-access">
		<table class="r-table rv">
			<tr><th>店名</th><td>和食ダイニング 凛</td></tr>
			<tr><th>住所</th><td>東京都中央区銀座0-0-0 凛ビル B1F</td></tr>
			<tr><th>営業時間</th><td>17:00 – 23:00（L.O. 22:00）</td></tr>
			<tr><th>定休日</th><td>日曜・祝日</td></tr>
			<tr><th>席数</th><td>カウンター8席／個室2室（4名・6名）</td></tr>
			<tr><th>電話</th><td>03-0000-0000</td></tr>
		</table>
		<div class="r-map rv"><span style="font-size:34px">◎</span><span>銀座駅 A3出口より徒歩3分</span><span style="font-size:11px">MAP（デモ表示）</span></div>
	</div>
</section>
<section class="r-sec r-cta" id="reserve" style="max-width:none">
	<div class="rv"><p class="en" style="color:#c9a86a;letter-spacing:.55em;font-size:11px">RESERVATION</p>
	<h2>ご予約・お問い合わせ</h2>
	<p>お電話、または下記ボタンからご予約ください。<br>※これはWeBlock制作のデモサイトです。</p>
	<div class="r-btns" style="justify-content:center"><a class="r-btn" href="<?php echo esc_url( $wb_contact ); ?>">制作のご相談</a><a class="r-btn ghost" href="tel:0300000000">03-0000-0000</a></div></div>
</section>
<footer class="r-foot">
	<p>和食ダイニング 凛（デモサイト）</p>
	<p>開発・運営</p>
	<a href="<?php echo esc_url( $wb_home ); ?>"><img src="<?php echo esc_url( $wb_logo_wh ); ?>" alt="WeBlock"></a>
	<p>© Washoku Dining Rin</p>
</footer>
<div class="r-fix"><a href="#reserve">ご予約</a><a href="tel:0300000000">電話する</a></div>
<?php elseif ( 'construction' === $wb_demo_slug ) : ?>
<!-- ============ 建設 ポータル風 : 大手ゼネコン型・情報量多め ============ -->
<style>
.demo-construction{background:#f4f6f8;color:#17202b;font-family:"Zen Kaku Gothic New",sans-serif;line-height:1.75}
.c-util{background:#0b2a4a;color:#cfe2f2;font-size:12px}
.c-util-in{max-width:1280px;margin:auto;padding:7px 24px;display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap}
.c-util a{color:#fff;font-weight:700}
.c-head{background:#fff;position:sticky;top:0;z-index:50;box-shadow:0 2px 14px rgba(11,42,74,.12)}
.c-head-in{max-width:1280px;margin:auto;padding:14px 24px;display:flex;align-items:center;gap:36px}
.c-logo{display:flex;align-items:center;gap:12px;color:#0b2a4a}
.c-logo .mark{width:44px;height:44px;background:#0b2a4a;color:#f7b500;display:grid;place-items:center;font-weight:900;font-size:22px;clip-path:polygon(0 0,100% 0,100% 78%,78% 100%,0 100%)}
.c-logo b{font-size:24px;letter-spacing:.12em;line-height:1.1}
.c-logo small{display:block;font-size:9px;letter-spacing:.32em;color:#6b7a89}
.c-nav{display:flex;gap:28px;margin-left:auto}
.c-nav a{color:#17202b;font-weight:700;font-size:14px;padding:6px 0;border-bottom:3px solid transparent}
.c-nav a:hover{border-color:#f7b500}
.c-est{background:#f7b500;color:#17202b;font-weight:900;padding:13px 26px;clip-path:polygon(0 0,100% 0,100% 100%,10px 100%,0 calc(100% - 10px));transition:.25s}
.c-est:hover{background:#ffcf3d}
.c-hero{position:relative;background:#0b2a4a;color:#fff;overflow:hidden}
.c-hero img.bg{position:absolute;inset:0 0 0 auto;width:72%;height:100%;object-fit:cover;clip-path:polygon(12% 0,100% 0,100% 100%,0 100%)}
.c-hero:before{content:"";position:absolute;inset:0;background:linear-gradient(90deg,#0b2a4a 26%,rgba(11,42,74,.55) 52%,transparent 75%);z-index:1}
.c-hero-in{position:relative;z-index:2;max-width:1280px;margin:auto;padding:110px 24px 90px}
.c-hero .en{color:#f7b500;letter-spacing:.45em;font-weight:900;font-size:12px}
.c-hero h1{color:#fff;font-size:clamp(40px,6vw,72px);line-height:1.25;margin:16px 0;font-weight:900}
.c-hero h1 span{color:#f7b500}
.c-hero p{max-width:520px;color:#dce9f5}
.c-hero-btns{display:flex;gap:14px;flex-wrap:wrap;margin-top:34px}
.c-btn{background:#f7b500;color:#17202b;font-weight:900;padding:16px 38px;transition:.25s}
.c-btn:hover{transform:translateY(-2px);background:#ffcf3d}
.c-btn.line{background:transparent;border:2px solid #fff;color:#fff}
.c-stats{background:#08203a;color:#fff}
.c-stats-in{max-width:1280px;margin:auto;display:grid;grid-template-columns:repeat(4,1fr)}
.c-stats div{padding:26px 24px;border-left:1px solid rgba(255,255,255,.14);text-align:center}
.c-stats b{font-size:36px;color:#f7b500;font-family:Archivo,sans-serif}
.c-stats span{display:block;font-size:12px;letter-spacing:.2em;color:#b9cee0}
.c-wrap{max-width:1280px;margin:auto;padding:84px 24px}
.c-sec-head{display:flex;align-items:flex-end;gap:20px;margin-bottom:40px;border-bottom:3px solid #0b2a4a;padding-bottom:14px}
.c-sec-head .en{color:#f7b500;font-family:Archivo,sans-serif;font-weight:900;letter-spacing:.3em;font-size:12px}
.c-sec-head h2{margin:0;font-size:clamp(26px,3.6vw,38px);color:#0b2a4a}
.c-sec-head a{margin-left:auto;font-weight:700;color:#0b2a4a;font-size:13px}
.c-cat{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
.c-cat a{position:relative;height:230px;overflow:hidden;color:#fff}
.c-cat img{width:100%;height:100%;object-fit:cover;transition:.5s}
.c-cat a:hover img{transform:scale(1.08)}
.c-cat .lb{position:absolute;inset:auto 0 0;padding:38px 18px 16px;background:linear-gradient(transparent,rgba(8,32,58,.92))}
.c-cat .lb b{font-size:19px;display:block}
.c-cat .lb span{font-size:12px;color:#f7b500;letter-spacing:.2em}
.c-news{background:#fff;border:1px solid #dde5ec}
.c-news a{display:flex;gap:20px;align-items:center;padding:18px 24px;border-bottom:1px solid #e7edf2;color:#17202b}
.c-news a:last-child{border-bottom:0}
.c-news time{font-family:Archivo,sans-serif;color:#6b7a89;font-size:13px;white-space:nowrap}
.c-tag{background:#0b2a4a;color:#fff;font-size:11px;padding:3px 12px;white-space:nowrap}
.c-tag.y{background:#f7b500;color:#17202b}
.c-works{display:grid;grid-template-columns:repeat(3,1fr);gap:22px}
.c-work{background:#fff;overflow:hidden;box-shadow:0 6px 22px rgba(11,42,74,.08);transition:.3s}
.c-work:hover{transform:translateY(-6px)}
.c-work .ph{position:relative;height:210px;overflow:hidden}
.c-work img{width:100%;height:100%;object-fit:cover}
.c-work .ph span{position:absolute;top:12px;left:12px;background:#f7b500;font-weight:900;font-size:11px;padding:4px 12px}
.c-work .in{padding:20px 22px}
.c-work h3{margin:0 0 6px;font-size:18px;color:#0b2a4a}
.c-work p{margin:0;font-size:13px;color:#5b6b7a}
.c-flow{display:grid;grid-template-columns:repeat(4,1fr);gap:0;background:#fff;border:1px solid #dde5ec}
.c-flow div{padding:30px 24px;border-left:1px solid #e7edf2;position:relative}
.c-flow div:first-child{border-left:0}
.c-flow b.num{font-family:Archivo,sans-serif;font-size:40px;color:#f7b500;line-height:1}
.c-flow h3{margin:10px 0 6px;color:#0b2a4a}
.c-flow p{margin:0;font-size:13px;color:#5b6b7a}
.c-two{display:grid;grid-template-columns:1.4fr 1fr;gap:28px;align-items:start}
.c-table{width:100%;border-collapse:collapse;background:#fff}
.c-table th,.c-table td{padding:15px 20px;border:1px solid #dde5ec;text-align:left}
.c-table th{background:#eef3f8;color:#0b2a4a;width:30%}
.c-recruit{position:relative;min-height:340px;color:#fff;overflow:hidden;display:flex;align-items:flex-end}
.c-recruit img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.c-recruit:before{content:"";position:absolute;inset:0;background:linear-gradient(transparent,rgba(8,32,58,.92))}
.c-recruit .in{position:relative;padding:30px}
.c-recruit h3{font-size:26px;margin:0 0 8px}
.c-faq details{background:#fff;border:1px solid #dde5ec;margin-bottom:12px}
.c-faq summary{cursor:pointer;padding:18px 24px;font-weight:900;color:#0b2a4a;list-style:none}
.c-faq summary:before{content:"Q. ";color:#f7b500}
.c-faq p{margin:0;padding:0 24px 20px;color:#44566a}
.c-cta{background:repeating-linear-gradient(-45deg,#f7b500 0 26px,#f2ac00 26px 52px);padding:70px 24px;text-align:center}
.c-cta h2{font-size:clamp(26px,4vw,40px);margin:0 0 10px;color:#17202b}
.c-cta .c-btn{background:#0b2a4a;color:#fff}
.c-foot{background:#08203a;color:#b9cee0}
.c-foot-in{max-width:1280px;margin:auto;padding:64px 24px 30px;display:grid;grid-template-columns:1.4fr 1fr 1fr 1fr;gap:36px}
.c-foot h4{color:#fff;margin:0 0 16px;font-size:14px;letter-spacing:.2em}
.c-foot a{display:block;color:#b9cee0;font-size:13px;padding:4px 0}
.c-foot img{height:26px;margin-top:14px}
.c-copy{border-top:1px solid rgba(255,255,255,.14);text-align:center;padding:18px;font-size:12px}
@media(max-width:900px){.c-nav{display:none}.c-hero img.bg{width:100%;opacity:.45;clip-path:none}.c-stats-in{grid-template-columns:1fr 1fr}.c-cat{grid-template-columns:1fr 1fr}.c-works{grid-template-columns:1fr}.c-flow{grid-template-columns:1fr 1fr}.c-two{grid-template-columns:1fr}.c-foot-in{grid-template-columns:1fr 1fr}.c-news a{flex-wrap:wrap;gap:8px}}
</style>
<div class="c-util"><div class="c-util-in"><span>創業30年｜地域密着の総合建設業</span><span>お電話でのご相談　<a href="tel:0300000000">03-0000-0000</a>（平日 8:30–17:30）</span></div></div>
<header class="c-head"><div class="c-head-in">
	<a class="c-logo" href="#"><span class="mark">青</span><span><b>青空建設</b><small>AOZORA CONSTRUCTION</small></span></a>
	<nav class="c-nav"><a href="#business">事業内容</a><a href="#works">施工実績</a><a href="#news">お知らせ</a><a href="#company">会社概要</a><a href="#faq">よくある質問</a></nav>
	<a class="c-est" href="#contact">無料見積もり</a>
</div></header>
<section class="c-hero">
	<img class="bg" src="<?php echo esc_url( $wb_img . '.jpg' ); ?>" alt="建設現場とクレーン">
	<div class="c-hero-in">
		<p class="en">BUILDING THE FUTURE</p>
		<h1>確かな技術で、<br>まちの<span>未来</span>を建てる。</h1>
		<p>住宅から店舗、公共工事まで。青空建設は設計・施工・アフターメンテナンスを一貫して担い、地域の暮らしと産業を支え続けます。</p>
		<div class="c-hero-btns"><a class="c-btn" href="#contact">無料で見積もりする</a><a class="c-btn line" href="#works">施工実績を見る</a></div>
	</div>
</section>
<div class="c-stats"><div class="c-stats-in">
	<div><b>30</b><span>創業年数（年）</span></div>
	<div><b>480+</b><span>施工実績（件）</span></div>
	<div><b>98%</b><span>お客様満足度</span></div>
	<div><b>24h</b><span>緊急対応受付</span></div>
</div></div>
<section class="c-wrap" id="business">
	<div class="c-sec-head rv"><div><p class="en">BUSINESS</p><h2>事業内容</h2></div><a href="#business">事業一覧 →</a></div>
	<div class="c-cat rv">
		<a href="#works"><img src="<?php echo esc_url( $wb_img . '-3.jpg' ); ?>" alt="新築工事"><span class="lb"><span>NEW BUILD</span><b>新築工事</b></span></a>
		<a href="#works"><img src="<?php echo esc_url( $wb_img . '-2.jpg' ); ?>" alt="リフォーム"><span class="lb"><span>RENOVATION</span><b>リフォーム・改修</b></span></a>
		<a href="#works"><img src="<?php echo esc_url( $wb_img . '-4.jpg' ); ?>" alt="店舗内装"><span class="lb"><span>INTERIOR</span><b>店舗内装工事</b></span></a>
		<a href="#works"><img src="<?php echo esc_url( $wb_img . '.jpg' ); ?>" alt="公共工事"><span class="lb"><span>PUBLIC</span><b>公共・土木工事</b></span></a>
	</div>
</section>
<section class="c-wrap" id="news" style="padding-top:0">
	<div class="c-sec-head rv"><div><p class="en">NEWS</p><h2>お知らせ</h2></div><a href="#news">一覧を見る →</a></div>
	<div class="c-news rv">
		<a href="#news"><time>2026.12.10</time><span class="c-tag y">お知らせ</span><span>年末年始の営業時間について</span></a>
		<a href="#news"><time>2026.11.28</time><span class="c-tag">実績</span><span>市立図書館 改修工事が竣工しました</span></a>
		<a href="#news"><time>2026.11.15</time><span class="c-tag">採用</span><span>2027年度 新卒・中途採用の受付を開始しました</span></a>
		<a href="#news"><time>2026.10.30</time><span class="c-tag y">お知らせ</span><span>地域清掃活動に参加しました</span></a>
	</div>
</section>
<section class="c-wrap" id="works" style="padding-top:0">
	<div class="c-sec-head rv"><div><p class="en">WORKS</p><h2>施工実績</h2></div><a href="#works">実績一覧 →</a></div>
	<div class="c-works">
		<article class="c-work rv"><div class="ph"><img src="<?php echo esc_url( $wb_img . '-3.jpg' ); ?>" alt="オフィスビル新築"><span>新築</span></div><div class="in"><h3>オフィスビル新築工事</h3><p>鉄骨造 8階建／延床 4,200㎡／工期 14ヶ月</p></div></article>
		<article class="c-work rv"><div class="ph"><img src="<?php echo esc_url( $wb_img . '-2.jpg' ); ?>" alt="住宅リフォーム"><span>リフォーム</span></div><div class="in"><h3>戸建てフルリフォーム</h3><p>木造2階建／耐震補強＋断熱改修／工期 3ヶ月</p></div></article>
		<article class="c-work rv"><div class="ph"><img src="<?php echo esc_url( $wb_img . '-4.jpg' ); ?>" alt="店舗内装"><span>内装</span></div><div class="in"><h3>飲食店 内装工事</h3><p>スケルトンから引渡しまで／工期 6週間</p></div></article>
	</div>
</section>
<section class="c-wrap" style="padding-top:0">
	<div class="c-sec-head rv"><div><p class="en">FLOW</p><h2>ご依頼の流れ</h2></div></div>
	<div class="c-flow rv">
		<div><b class="num">01</b><h3>ご相談・現地調査</h3><p>まずはお電話・フォームから。現地を拝見し、ご要望を伺います。</p></div>
		<div><b class="num">02</b><h3>プラン・お見積もり</h3><p>設計案と詳細見積もりを無料でご提示します。</p></div>
		<div><b class="num">03</b><h3>ご契約・施工</h3><p>工程表に基づき、安全第一で施工。進捗は写真でご報告します。</p></div>
		<div><b class="num">04</b><h3>引渡し・アフター</h3><p>検査後にお引渡し。定期点検と保証で長く見守ります。</p></div>
	</div>
</section>
<section class="c-wrap" id="company" style="padding-top:0">
	<div class="c-sec-head rv"><div><p class="en">COMPANY</p><h2>会社概要</h2></div></div>
	<div class="c-two">
		<table class="c-table rv">
			<tr><th>会社名</th><td>青空建設株式会社</td></tr>
			<tr><th>所在地</th><td>東京都千代田区丸の内0-0-0</td></tr>
			<tr><th>設立</th><td>1996年4月</td></tr>
			<tr><th>資本金</th><td>5,000万円</td></tr>
			<tr><th>事業内容</th><td>総合建設業（建築・土木・内装）</td></tr>
			<tr><th>許可番号</th><td>国土交通大臣許可（般-00）第00000号</td></tr>
		</table>
		<a class="c-recruit rv" href="#contact"><img src="<?php echo esc_url( $wb_img . '-4.jpg' ); ?>" alt="現場スタッフ"><span class="in"><span class="c-tag y">RECRUIT</span><h3>一緒に、まちをつくろう。</h3><span>施工管理・現場スタッフ募集中 →</span></span></a>
	</div>
</section>
<section class="c-wrap c-faq" id="faq" style="padding-top:0">
	<div class="c-sec-head rv"><div><p class="en">FAQ</p><h2>よくある質問</h2></div></div>
	<details class="rv"><summary>見積もりは無料ですか？</summary><p>はい、現地調査からお見積もりまで無料です。しつこい営業はいたしません。</p></details>
	<details class="rv"><summary>対応エリアはどこまでですか？</summary><p>本社から車で1時間圏内を中心に、内容により全国対応も可能です。</p></details>
	<details class="rv"><summary>工事中の近隣対応はどうなりますか？</summary><p>着工前に近隣へご挨拶に伺い、騒音・振動に配慮した工程で進めます。</p></details>
</section>
<section class="c-cta" id="contact">
	<div class="rv"><h2>まずは無料見積もりから。</h2>
	<p>※これはWeBlock制作のデモサイトです。</p>
	<a class="c-btn" href="<?php echo esc_url( $wb_contact ); ?>">制作のご相談</a></div>
</section>
<footer class="c-foot">
	<div class="c-foot-in">
		<div><h4>青空建設株式会社</h4><p style="font-size:13px">東京都千代田区丸の内0-0-0<br>TEL 03-0000-0000</p><p style="font-size:12px">開発・運営</p><a href="<?php echo esc_url( $wb_home ); ?>"><img src="<?php echo esc_url( $wb_logo_wh ); ?>" alt="WeBlock"></a></div>
		<div><h4>事業内容</h4><a href="#business">新築工事</a><a href="#business">リフォーム</a><a href="#business">店舗内装</a><a href="#business">公共工事</a></div>
		<div><h4>会社情報</h4><a href="#company">会社概要</a><a href="#works">施工実績</a><a href="#news">お知らせ</a><a href="#faq">よくある質問</a></div>
		<div><h4>サポート</h4><a href="#contact">無料見積もり</a><a href="#contact">採用情報</a><a href="#contact">プライバシーポリシー</a></div>
	</div>
	<p class="c-copy">© Aozora Construction（デモサイト）</p>
</footer>
<?php elseif ( 'sales' === $wb_demo_slug ) : ?>
<!-- ============ 営業 HP風 : SaaS/コンサル型コーポレート ============ -->
<style>
.demo-sales{background:#fbfdfc;color:#14231c;font-family:"Zen Kaku Gothic New",sans-serif;line-height:1.8;overflow-x:hidden}
.s-head{position:fixed;inset:14px 4vw auto;z-index:50;background:rgba(255,255,255,.88);backdrop-filter:blur(12px);border:1px solid #e2efe8;border-radius:999px;padding:10px 12px 10px 26px;display:flex;align-items:center;gap:30px;box-shadow:0 12px 34px rgba(4,80,55,.10)}
.s-logo{font-weight:900;color:#045c3f;font-size:18px;display:flex;gap:10px;align-items:center}
.s-logo i{width:30px;height:30px;border-radius:10px;background:linear-gradient(135deg,#059669,#34d399);display:grid;place-items:center;color:#fff;font-style:normal}
.s-nav{display:flex;gap:26px;margin-left:auto}.s-nav a{color:#2c4238;font-weight:700;font-size:14px}
.s-cta-sm{background:#059669;color:#fff!important;font-weight:900;padding:11px 26px;border-radius:999px}
.s-hero{position:relative;padding:170px 5vw 90px;background:radial-gradient(720px 460px at 88% 8%,#c9f2df,transparent 65%),radial-gradient(560px 420px at 4% 30%,#e4f6ec,transparent 60%)}
.s-hero-in{max-width:1240px;margin:auto;display:grid;grid-template-columns:1.02fr 1fr;gap:5vw;align-items:center}
.s-pill{display:inline-flex;gap:8px;align-items:center;background:#e7f7ef;color:#045c3f;font-weight:900;font-size:12px;padding:7px 16px;border-radius:999px}
.s-hero h1{font-size:clamp(38px,5.4vw,64px);line-height:1.32;margin:22px 0;font-weight:900}
.s-hero h1 mark{background:linear-gradient(transparent 62%,#a7e8c8 62%);color:inherit;padding:0 4px}
.s-hero p.lead{color:#476256;font-size:17px;max-width:520px}
.s-btns{display:flex;gap:14px;flex-wrap:wrap;margin-top:34px}
.s-btn{background:#059669;color:#fff;font-weight:900;padding:17px 40px;border-radius:999px;box-shadow:0 14px 30px rgba(5,150,105,.32);transition:.25s}
.s-btn:hover{transform:translateY(-3px)}
.s-btn.white{background:#fff;color:#045c3f;border:2px solid #cde9da;box-shadow:none}
.s-note{font-size:12px;color:#7d968a;margin-top:14px}
.s-visual{position:relative}
.s-visual>img{width:100%;height:520px;object-fit:cover;border-radius:44px 44px 44px 8px;box-shadow:0 34px 70px rgba(4,80,55,.25)}
.s-float{position:absolute;background:#fff;border-radius:20px;box-shadow:0 18px 44px rgba(4,80,55,.18);padding:16px 22px}
.s-float b{font-size:28px;color:#059669;font-family:Archivo,sans-serif}
.s-float span{display:block;font-size:11px;color:#7d968a;font-weight:700}
.s-float.a{left:-34px;bottom:56px}.s-float.b{right:-16px;top:36px}
.s-logos{max-width:1240px;margin:auto;padding:10px 5vw 70px;text-align:center}
.s-logos p{font-size:12px;letter-spacing:.3em;color:#8aa79a;font-weight:900}
.s-logos .row{display:flex;justify-content:center;gap:44px;flex-wrap:wrap;font-weight:900;color:#9db8ab;font-size:19px;margin-top:18px}
.s-sec{padding:100px 5vw}
.s-in{max-width:1240px;margin:auto}
.s-head2{text-align:center;max-width:760px;margin:0 auto 60px}
.s-head2 .en{color:#059669;font-weight:900;letter-spacing:.4em;font-size:12px}
.s-head2 h2{font-size:clamp(30px,4.4vw,46px);line-height:1.4;margin:14px 0}
.s-head2 p{color:#5c7569}
.s-pain{background:#0c2b21;color:#e9f6f0;border-radius:56px;margin:0 2.5vw}
.s-pain .s-head2 h2{color:#fff}.s-pain .s-head2 p{color:#a9c9ba}
.s-bubbles{display:grid;grid-template-columns:repeat(3,1fr);gap:22px}
.s-bubble{background:#123a2d;border:1px solid rgba(255,255,255,.1);border-radius:26px 26px 26px 6px;padding:28px}
.s-bubble b{color:#6ee7b7;display:block;margin-bottom:8px}
.s-arrow{text-align:center;font-size:30px;color:#34d399;margin:44px 0 0}
.s-alt{display:grid;grid-template-columns:1fr 1fr;gap:5vw;align-items:center;margin-bottom:90px}
.s-alt:last-child{margin-bottom:0}
.s-alt img{width:100%;height:400px;object-fit:cover;border-radius:36px}
.s-alt.rev img{order:2}
.s-num{font-family:Archivo,sans-serif;font-weight:900;color:#c9f2df;font-size:64px;line-height:1}
.s-alt h3{font-size:clamp(24px,3vw,34px);margin:8px 0 14px;line-height:1.45}
.s-alt p{color:#476256}
.s-check{list-style:none;padding:0;margin:20px 0 0}
.s-check li{padding:7px 0 7px 34px;position:relative;font-weight:700}
.s-check li:before{content:"✓";position:absolute;left:0;top:7px;width:22px;height:22px;border-radius:50%;background:#059669;color:#fff;display:grid;place-items:center;font-size:12px}
.s-results{background:linear-gradient(180deg,#eefaf3,#fff)}
.s-bars{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
.s-bar{background:#fff;border:1px solid #e2efe8;border-radius:28px;padding:32px}
.s-bar h3{margin:0 0 4px;font-size:17px}
.s-bar .big{font-size:46px;font-weight:900;color:#059669;font-family:Archivo,sans-serif}
.s-track{height:14px;background:#e7f7ef;border-radius:999px;overflow:hidden;margin:16px 0 8px}
.s-track i{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#059669,#34d399)}
.s-bar p{font-size:13px;color:#5c7569;margin:0}
.s-price{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;align-items:stretch}
.s-plan{background:#fff;border:2px solid #e2efe8;border-radius:32px;padding:38px 32px;display:flex;flex-direction:column}
.s-plan.hot{border-color:#059669;box-shadow:0 26px 56px rgba(5,150,105,.2);position:relative;transform:translateY(-14px)}
.s-plan .tag{position:absolute;top:-16px;left:50%;transform:translateX(-50%);background:#059669;color:#fff;font-size:12px;font-weight:900;padding:6px 20px;border-radius:999px;white-space:nowrap}
.s-plan h3{margin:0;font-size:19px}
.s-plan .yen{font-size:40px;font-weight:900;font-family:Archivo,sans-serif;margin:14px 0 2px}
.s-plan .yen small{font-size:14px;color:#7d968a}
.s-plan ul{list-style:none;padding:0;margin:22px 0 30px;flex:1}
.s-plan li{padding:8px 0;border-bottom:1px dashed #e2efe8;font-size:14px}
.s-plan a{text-align:center;font-weight:900;padding:15px;border-radius:999px;border:2px solid #059669;color:#045c3f}
.s-plan.hot a{background:#059669;color:#fff}
.s-voices{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
.s-voice{background:#fff;border:1px solid #e2efe8;border-radius:28px;padding:32px}
.s-voice .stars{color:#f59e0b;letter-spacing:3px}
.s-voice p{color:#33473e}
.s-who{display:flex;gap:14px;align-items:center;margin-top:20px}
.s-who i{width:48px;height:48px;border-radius:50%;background:linear-gradient(135deg,#059669,#34d399);color:#fff;display:grid;place-items:center;font-style:normal;font-weight:900}
.s-who b{display:block;font-size:14px}.s-who span{font-size:12px;color:#7d968a}
.s-cta{margin:0 2.5vw 100px;border-radius:56px;background:linear-gradient(120deg,#045c3f,#059669 60%,#10b981);color:#fff;text-align:center;padding:90px 6vw;position:relative;overflow:hidden}
.s-cta:before{content:"";position:absolute;width:520px;height:520px;border-radius:50%;background:rgba(255,255,255,.1);right:-160px;top:-220px}
.s-cta h2{font-size:clamp(30px,4.6vw,48px);margin:0 0 16px;position:relative}
.s-cta p{position:relative;color:#d7f3e5}
.s-cta .s-btn{background:#fff;color:#045c3f;position:relative;display:inline-block;margin-top:20px}
.s-foot{padding:70px 5vw 36px;background:#0c2b21;color:#a9c9ba}
.s-foot-in{max-width:1240px;margin:auto;display:grid;grid-template-columns:1.5fr 1fr 1fr 1fr;gap:36px}
.s-foot h4{color:#fff;margin:0 0 16px}
.s-foot a{display:block;color:#a9c9ba;font-size:13px;padding:4px 0}
.s-foot img{height:26px;margin-top:14px}
.s-copy{max-width:1240px;margin:44px auto 0;border-top:1px solid rgba(255,255,255,.12);padding-top:20px;font-size:12px;text-align:center}
@media(max-width:900px){.s-nav a:not(.s-cta-sm){display:none}.s-hero-in,.s-alt{grid-template-columns:1fr}.s-alt.rev img{order:0}.s-bubbles,.s-bars,.s-price,.s-voices{grid-template-columns:1fr}.s-plan.hot{transform:none}.s-visual>img{height:340px}.s-float.a{left:10px}.s-foot-in{grid-template-columns:1fr 1fr}}
</style>
<header class="s-head">
	<a class="s-logo" href="#"><i>↗</i>営業支援パートナーズ</a>
	<nav class="s-nav"><a href="#service">支援内容</a><a href="#results">導入実績</a><a href="#price">料金</a><a href="#voice">お客様の声</a><a class="s-cta-sm" href="#contact">無料相談</a></nav>
</header>
<section class="s-hero"><div class="s-hero-in">
	<div>
		<span class="s-pill">● 導入企業 320社突破</span>
		<h1>売れる仕組みを、<br><mark>現場から</mark>つくる。</h1>
		<p class="lead">営業戦略の設計から商談同行、チーム研修まで。属人化した営業を、誰でも成果が出る仕組みに変えます。まずは無料相談から。</p>
		<div class="s-btns"><a class="s-btn" href="#contact">無料相談を申し込む</a><a class="s-btn white" href="#results">導入実績を見る</a></div>
		<p class="s-note">※ 相談は無料・オンライン対応可。しつこい営業はいたしません。</p>
	</div>
	<div class="s-visual rv">
		<img src="<?php echo esc_url( $wb_img . '.jpg' ); ?>" alt="営業チームの商談風景">
		<div class="s-float a"><b>+32%</b><span>導入企業の売上平均</span></div>
		<div class="s-float b"><b>98%</b><span>継続率</span></div>
	</div>
</div></section>
<div class="s-logos rv"><p>TRUSTED BY</p><div class="row"><span>ABC商事</span><span>みらいフーズ</span><span>TechNova</span><span>さくら物流</span><span>HELIX</span><span>大和製作所</span></div></div>
<section class="s-sec s-pain">
	<div class="s-in">
	<div class="s-head2 rv"><p class="en">PROBLEM</p><h2>こんなお悩み、ありませんか？</h2><p>営業の成果が「人」に依存している組織ほど、成長の天井にぶつかります。</p></div>
	<div class="s-bubbles">
		<div class="s-bubble rv"><b>経営者・役員</b>トップセールスに依存していて、組織として売上が伸びない。</div>
		<div class="s-bubble rv"><b>営業マネージャー</b>メンバーの商談に同行する時間がなく、育成が進まない。</div>
		<div class="s-bubble rv"><b>営業担当</b>提案の型がなく、毎回ゼロから資料を作っている。</div>
	</div>
	<p class="s-arrow">↓ その悩み、仕組みで解決できます</p>
	</div>
</section>
<section class="s-sec" id="service"><div class="s-in">
	<div class="s-head2 rv"><p class="en">SERVICE</p><h2>支援内容</h2><p>戦略・現場・育成の3方向から、営業組織をまるごと強くします。</p></div>
	<div class="s-alt">
		<img class="rv" src="<?php echo esc_url( $wb_img . '-3.jpg' ); ?>" alt="営業戦略の設計">
		<div class="rv"><p class="s-num">01</p><h3>営業戦略の設計</h3><p>ターゲット選定から提案ストーリー、KPI設計まで。勝ちパターンを言語化し、組織の共通言語にします。</p><ul class="s-check"><li>顧客セグメントと優先順位の設計</li><li>提案資料・トークスクリプトの標準化</li><li>パイプライン管理の仕組みづくり</li></ul></div>
	</div>
	<div class="s-alt rev">
		<img class="rv" src="<?php echo esc_url( $wb_img . '-2.jpg' ); ?>" alt="商談同行">
		<div class="rv"><p class="s-num">02</p><h3>商談同行・クロージング支援</h3><p>経験豊富なコンサルタントが実際の商談に同行。成約率を上げながら、現場にノウハウを残します。</p><ul class="s-check"><li>重要商談への同行とフィードバック</li><li>失注分析と改善サイクルの構築</li><li>大型案件のクロージング支援</li></ul></div>
	</div>
	<div class="s-alt">
		<img class="rv" src="<?php echo esc_url( $wb_img . '-4.jpg' ); ?>" alt="営業研修">
		<div class="rv"><p class="s-num">03</p><h3>営業研修・マネジメント支援</h3><p>新人からマネージャーまで階層別に研修を実施。1on1の型づくりまで伴走します。</p><ul class="s-check"><li>階層別営業研修（新人／中堅／管理職）</li><li>ロールプレイングと評価基準の整備</li><li>マネージャー向け1on1支援</li></ul></div>
	</div>
</div></section>
<section class="s-sec s-results" id="results"><div class="s-in">
	<div class="s-head2 rv"><p class="en">RESULTS</p><h2>導入実績</h2><p>数字で見る、支援の成果。</p></div>
	<div class="s-bars">
		<div class="s-bar rv"><h3>売上成長率（導入1年）</h3><p class="big">+32%</p><div class="s-track"><i style="width:82%"></i></div><p>導入企業320社の平均値</p></div>
		<div class="s-bar rv"><h3>商談成約率</h3><p class="big">1.8倍</p><div class="s-track"><i style="width:68%"></i></div><p>提案標準化＋商談同行の効果</p></div>
		<div class="s-bar rv"><h3>新人の立ち上がり期間</h3><p class="big">-45%</p><div class="s-track"><i style="width:55%"></i></div><p>型の整備により早期戦力化</p></div>
	</div>
</div></section>
<section class="s-sec" id="price"><div class="s-in">
	<div class="s-head2 rv"><p class="en">PRICE</p><h2>料金プラン</h2><p>規模と課題に合わせて選べる3プラン。すべて月額・解約自由です。</p></div>
	<div class="s-price">
		<div class="s-plan rv"><h3>ライト</h3><p class="yen">¥98,000<small> /月〜</small></p><ul><li>営業戦略の壁打ち（月2回）</li><li>提案資料レビュー</li><li>チャット相談</li></ul><a href="#contact">相談する</a></div>
		<div class="s-plan hot rv"><span class="tag">人気 No.1</span><h3>スタンダード</h3><p class="yen">¥198,000<small> /月〜</small></p><ul><li>戦略設計＋KPI構築</li><li>商談同行（月4回）</li><li>営業研修（月1回）</li><li>チャット相談 無制限</li></ul><a href="#contact">相談する</a></div>
		<div class="s-plan rv"><h3>プレミアム</h3><p class="yen">¥398,000<small> /月〜</small></p><ul><li>スタンダードの全内容</li><li>商談同行 無制限</li><li>マネジメント支援</li><li>専任コンサルタント</li></ul><a href="#contact">相談する</a></div>
	</div>
</div></section>
<section class="s-sec" id="voice" style="padding-top:0"><div class="s-in">
	<div class="s-head2 rv"><p class="en">VOICE</p><h2>お客様の声</h2></div>
	<div class="s-voices">
		<div class="s-voice rv"><p class="stars">★★★★★</p><p>「属人化していた営業が仕組みになり、チーム全体の成約率が上がりました。」</p><div class="s-who"><i>A</i><span><b>製造業 営業部長</b><span>従業員120名</span></span></div></div>
		<div class="s-voice rv"><p class="stars">★★★★★</p><p>「商談同行のフィードバックが具体的で、新人の立ち上がりが格段に早くなりました。」</p><div class="s-who"><i>B</i><span><b>IT企業 代表</b><span>従業員35名</span></span></div></div>
		<div class="s-voice rv"><p class="stars">★★★★★</p><p>「半年で売上前年比+40%。投資対効果は十分すぎるほどでした。」</p><div class="s-who"><i>C</i><span><b>卸売業 取締役</b><span>従業員80名</span></span></div></div>
	</div>
</div></section>
<section class="s-cta" id="contact">
	<div class="rv"><h2>まずは無料相談から。</h2>
	<p>現状の課題を伺い、最適な支援プランをご提案します。<br>※これはWeBlock制作のデモサイトです。</p>
	<a class="s-btn" href="<?php echo esc_url( $wb_contact ); ?>">制作のご相談</a></div>
</section>
<footer class="s-foot">
	<div class="s-foot-in">
		<div><h4>営業支援パートナーズ</h4><p style="font-size:13px">売れる仕組みを、現場からつくる。</p><p style="font-size:12px">開発・運営</p><a href="<?php echo esc_url( $wb_home ); ?>"><img src="<?php echo esc_url( $wb_logo_wh ); ?>" alt="WeBlock"></a></div>
		<div><h4>サービス</h4><a href="#service">営業戦略の設計</a><a href="#service">商談同行</a><a href="#service">営業研修</a></div>
		<div><h4>会社情報</h4><a href="#results">導入実績</a><a href="#price">料金プラン</a><a href="#voice">お客様の声</a></div>
		<div><h4>サポート</h4><a href="#contact">無料相談</a><a href="#contact">よくある質問</a><a href="#contact">プライバシーポリシー</a></div>
	</div>
	<p class="s-copy">© Sales Support Partners（デモサイト）</p>
</footer>
<?php else : ?>
<!-- ============ Web制作 ギャラリー風 : 左サイドバー＋ダーク＋タイポグラフィ ============ -->
<style>
.demo-web{background:#0a0a12;color:#eceaf4;font-family:"Zen Kaku Gothic New",sans-serif;line-height:1.8}
.w-side{position:fixed;inset:0 auto 0 0;width:240px;z-index:50;border-right:1px solid rgba(255,255,255,.1);padding:36px 30px;display:flex;flex-direction:column;background:rgba(10,10,18,.9);backdrop-filter:blur(10px)}
.w-logo{font-family:Archivo,sans-serif;font-weight:900;font-size:22px;line-height:1.25;color:#fff}
.w-logo span{color:#a78bfa}
.w-logo small{display:block;font-size:9px;letter-spacing:.4em;color:#8b87a3;margin-top:6px}
.w-nav{margin-top:56px;display:flex;flex-direction:column;gap:6px}
.w-nav a{color:#b9b5cc;font-weight:700;padding:10px 14px;border-radius:12px;font-size:14px;display:flex;justify-content:space-between}
.w-nav a:hover,.w-nav a.on{background:rgba(167,139,250,.14);color:#fff}
.w-nav a i{font-style:normal;font-family:Archivo,sans-serif;font-size:11px;color:#a78bfa}
.w-side .w-cta{margin-top:auto;background:#7c3aed;color:#fff;text-align:center;font-weight:900;padding:15px;border-radius:14px}
.w-side .sns{display:flex;gap:10px;margin-top:18px}
.w-side .sns a{flex:1;text-align:center;border:1px solid rgba(255,255,255,.16);border-radius:10px;padding:7px 0;color:#b9b5cc;font-size:12px;font-weight:900}
.w-main{margin-left:240px}
.w-hero{position:relative;min-height:100svh;display:flex;flex-direction:column;justify-content:flex-end;overflow:hidden;padding:0 5vw 7vh}
.w-hero img.bg{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.55}
.w-hero:before{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(10,10,18,.35),transparent 40%,#0a0a12 96%),radial-gradient(700px 420px at 80% 20%,rgba(124,58,237,.45),transparent 65%)}
.w-hero-in{position:relative}
.w-hero .en{font-family:Archivo,sans-serif;letter-spacing:.5em;color:#c4b5fd;font-size:12px;font-weight:900}
.w-hero h1{color:#fff;font-size:clamp(44px,7.2vw,96px);line-height:1.18;margin:18px 0;font-weight:900}
.w-hero h1 .grad{background:linear-gradient(90deg,#a78bfa,#f472b6,#fbbf24);-webkit-background-clip:text;background-clip:text;color:transparent}
.w-hero p{max-width:560px;color:#cfcadd}
.w-btns{display:flex;gap:14px;flex-wrap:wrap;margin-top:34px}
.w-btn{background:#7c3aed;color:#fff;font-weight:900;padding:16px 40px;border-radius:999px;transition:.25s}
.w-btn:hover{background:#8b5cf6;transform:translateY(-2px)}
.w-btn.line{background:transparent;border:1px solid rgba(255,255,255,.4);color:#fff}
.w-marquee{overflow:hidden;border-block:1px solid rgba(255,255,255,.12);padding:16px 0;background:#0e0e1a}
.w-marquee .track{display:flex;gap:48px;width:max-content;animation:wscroll 26s linear infinite;font-family:Archivo,sans-serif;font-weight:900;letter-spacing:.25em;color:#6d6890;white-space:nowrap}
@keyframes wscroll{to{transform:translateX(-50%)}}
.w-sec{padding:110px 5vw}
.w-head2{display:flex;align-items:flex-end;gap:22px;margin-bottom:52px}
.w-head2 .no{font-family:Archivo,sans-serif;font-weight:900;color:#7c3aed;font-size:15px}
.w-head2 h2{margin:0;font-size:clamp(32px,4.6vw,52px);line-height:1.25}
.w-head2 h2 small{display:block;font-family:Archivo,sans-serif;font-size:11px;letter-spacing:.5em;color:#8b87a3}
.w-works{display:grid;grid-template-columns:repeat(12,1fr);gap:20px}
.w-work{position:relative;border-radius:22px;overflow:hidden;display:block;color:#fff}
.w-work img{width:100%;height:100%;object-fit:cover;transition:.6s}
.w-work:hover img{transform:scale(1.07)}
.w-work .cap{position:absolute;inset:auto 0 0;padding:64px 24px 20px;background:linear-gradient(transparent,rgba(6,6,12,.92))}
.w-work .cap b{font-size:19px;display:block}
.w-work .tags{display:flex;gap:8px;margin-bottom:8px;flex-wrap:wrap}
.w-work .tags span{font-size:10px;font-weight:900;letter-spacing:.15em;background:rgba(167,139,250,.25);border:1px solid rgba(167,139,250,.5);padding:3px 11px;border-radius:999px}
.w-work.a{grid-column:span 7;height:460px}.w-work.b{grid-column:span 5;height:460px}
.w-work.c{grid-column:span 4;height:330px}.w-work.d{grid-column:span 4;height:330px}.w-work.e{grid-column:span 4;height:330px}
.w-serv{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.w-card{border:1px solid rgba(255,255,255,.12);border-radius:24px;padding:36px 30px;background:linear-gradient(160deg,rgba(124,58,237,.14),transparent 55%);transition:.3s}
.w-card:hover{border-color:#7c3aed;transform:translateY(-6px)}
.w-card .ic{font-size:34px}
.w-card h3{font-size:21px;margin:16px 0 10px}
.w-card p{color:#b9b5cc;font-size:14px;margin:0}
.w-card .from{margin-top:20px;font-family:Archivo,sans-serif;font-weight:900;color:#c4b5fd}
.w-flow{position:relative;margin-left:12px;padding-left:44px;border-left:1px solid rgba(167,139,250,.4)}
.w-step{position:relative;padding-bottom:44px}
.w-step:last-child{padding-bottom:0}
.w-step:before{content:"";position:absolute;left:-53px;top:6px;width:17px;height:17px;border-radius:50%;background:#0a0a12;border:3px solid #7c3aed}
.w-step .no{font-family:Archivo,sans-serif;color:#a78bfa;font-weight:900;letter-spacing:.3em;font-size:12px}
.w-step h3{margin:6px 0;font-size:22px}
.w-step p{color:#b9b5cc;margin:0;max-width:640px}
.w-price{border-top:1px solid rgba(255,255,255,.14)}
.w-row{display:grid;grid-template-columns:1.2fr 2fr auto;gap:26px;align-items:center;padding:28px 6px;border-bottom:1px solid rgba(255,255,255,.14)}
.w-row h3{margin:0;font-size:20px}
.w-row p{margin:0;color:#b9b5cc;font-size:14px}
.w-row .yen{font-family:Archivo,sans-serif;font-weight:900;font-size:26px;color:#c4b5fd;white-space:nowrap}
.w-faq details{border:1px solid rgba(255,255,255,.12);border-radius:18px;margin-bottom:14px;background:#0e0e1a}
.w-faq summary{cursor:pointer;padding:20px 26px;font-weight:900;list-style:none}
.w-faq summary:before{content:"Q. ";color:#a78bfa}
.w-faq p{margin:0;padding:0 26px 22px;color:#b9b5cc}
.w-cta{text-align:center;padding:130px 5vw;background:radial-gradient(640px 380px at 50% 0%,rgba(124,58,237,.4),transparent 70%)}
.w-cta h2{font-size:clamp(34px,5.6vw,64px);line-height:1.3;margin:0 0 18px}
.w-cta p{color:#b9b5cc}
.w-foot{border-top:1px solid rgba(255,255,255,.12);padding:56px 5vw 36px}
.w-foot .big{font-family:Archivo,sans-serif;font-weight:900;font-size:clamp(34px,6vw,72px);line-height:1;color:rgba(255,255,255,.14)}
.w-foot-in{display:flex;justify-content:space-between;gap:30px;flex-wrap:wrap;margin-top:36px;color:#8b87a3;font-size:13px}
.w-foot img{height:26px}
@media(max-width:960px){
.w-side{inset:0 0 auto;width:auto;flex-direction:row;align-items:center;padding:14px 5vw;border-right:0;border-bottom:1px solid rgba(255,255,255,.1)}
.w-nav,.w-side .sns{display:none}.w-side .w-cta{margin:0 0 0 auto;padding:11px 22px}
.w-main{margin-left:0}.w-hero{padding-top:120px}
.w-work.a,.w-work.b,.w-work.c,.w-work.d,.w-work.e{grid-column:span 12;height:300px}
.w-serv{grid-template-columns:1fr}.w-row{grid-template-columns:1fr;gap:6px}
}
</style>
<aside class="w-side">
	<a class="w-logo" href="#">Web Studio<br><span>Nova</span><small>WEB DESIGN STUDIO</small></a>
	<nav class="w-nav">
		<a class="on" href="#works">制作実績 <i>01</i></a>
		<a href="#service">サービス <i>02</i></a>
		<a href="#flow">制作の流れ <i>03</i></a>
		<a href="#price">料金 <i>04</i></a>
		<a href="#faq">よくある質問 <i>05</i></a>
	</nav>
	<a class="w-cta" href="#contact">制作相談</a>
	<div class="sns"><a href="#contact">X</a><a href="#contact">IG</a><a href="#contact">note</a></div>
</aside>
<div class="w-main">
<section class="w-hero">
	<img class="bg" src="<?php echo esc_url( $wb_img . '.jpg' ); ?>" alt="Web制作のワークスペース">
	<div class="w-hero-in">
		<p class="en">WEB DESIGN / DEVELOPMENT / BRANDING</p>
		<h1>伝わるサイトを、<br><span class="grad">速く、美しく。</span></h1>
		<p>コーポレートサイトからLP、ECまで。デザインと実装をワンストップで担い、公開後の運用・改善まで伴走します。</p>
		<div class="w-btns"><a class="w-btn" href="#contact">制作を相談する</a><a class="w-btn line" href="#works">実績を見る</a></div>
	</div>
</section>
<div class="w-marquee"><div class="track"><span>CORPORATE SITE</span><span>LANDING PAGE</span><span>E-COMMERCE</span><span>BRANDING</span><span>UI DESIGN</span><span>SEO</span><span>CORPORATE SITE</span><span>LANDING PAGE</span><span>E-COMMERCE</span><span>BRANDING</span><span>UI DESIGN</span><span>SEO</span></div></div>
<section class="w-sec" id="works">
	<div class="w-head2 rv"><span class="no">01</span><h2><small>WORKS</small>制作実績</h2></div>
	<div class="w-works">
		<a class="w-work a rv" href="#works"><img src="<?php echo esc_url( $wb_img . '.jpg' ); ?>" alt="制作実績"><span class="cap"><span class="tags"><span>コーポレート</span><span>デザイン</span></span><b>IT企業 コーポレートサイト</b></span></a>
		<a class="w-work b rv" href="#works"><img src="<?php echo esc_url( $wb_img . '-3.jpg' ); ?>" alt="制作実績"><span class="cap"><span class="tags"><span>LP</span></span><b>新商品プロモーションLP</b></span></a>
		<a class="w-work c rv" href="#works"><img src="<?php echo esc_url( $wb_img . '-2.jpg' ); ?>" alt="制作実績"><span class="cap"><span class="tags"><span>EC</span></span><b>アパレルECサイト</b></span></a>
		<a class="w-work d rv" href="#works"><img src="<?php echo esc_url( $wb_img . '-4.jpg' ); ?>" alt="制作実績"><span class="cap"><span class="tags"><span>ブランディング</span></span><b>カフェ ブランドサイト</b></span></a>
		<a class="w-work e rv" href="#works"><img src="<?php echo esc_url( $wb_img . '-3.jpg' ); ?>" alt="制作実績" style="object-position:center 80%"><span class="cap"><span class="tags"><span>採用</span></span><b>採用サイト</b></span></a>
	</div>
</section>
<section class="w-sec" id="service" style="padding-top:0">
	<div class="w-head2 rv"><span class="no">02</span><h2><small>SERVICE</small>サービス</h2></div>
	<div class="w-serv">
		<div class="w-card rv"><p class="ic">◈</p><h3>コーポレートサイト制作</h3><p>企業の顔となるサイトを、戦略設計からデザイン・実装・CMS構築まで一貫制作。</p><p class="from">¥498,000〜</p></div>
		<div class="w-card rv"><p class="ic">◎</p><h3>LP・キャンペーンサイト</h3><p>CVRを意識した構成とデザインで、広告の受け皿として成果を出すLPを制作。</p><p class="from">¥198,000〜</p></div>
		<div class="w-card rv"><p class="ic">⬢</p><h3>ECサイト構築</h3><p>商品登録から決済、運用フローまで。売れる導線設計と見やすいデザインを両立。</p><p class="from">¥698,000〜</p></div>
	</div>
</section>
<section class="w-sec" id="flow" style="padding-top:0">
	<div class="w-head2 rv"><span class="no">03</span><h2><small>FLOW</small>制作の流れ</h2></div>
	<div class="w-flow rv">
		<div class="w-step"><p class="no">STEP 01</p><h3>ヒアリング・企画</h3><p>目的・ターゲット・競合を整理し、サイトの方向性と構成を決めます。</p></div>
		<div class="w-step"><p class="no">STEP 02</p><h3>デザイン</h3><p>トップページから順にデザインをご提案。修正を重ねて仕上げます。</p></div>
		<div class="w-step"><p class="no">STEP 03</p><h3>実装・CMS構築</h3><p>レスポンシブ対応と表示速度に配慮し、更新しやすい管理画面を構築します。</p></div>
		<div class="w-step"><p class="no">STEP 04</p><h3>公開・運用支援</h3><p>公開後もアクセス解析と改善提案で、成果が出続けるサイトへ育てます。</p></div>
	</div>
</section>
<section class="w-sec" id="price" style="padding-top:0">
	<div class="w-head2 rv"><span class="no">04</span><h2><small>PRICE</small>料金</h2></div>
	<div class="w-price rv">
		<div class="w-row"><h3>LP制作</h3><p>1ページ完結／デザイン＋実装／最短2週間</p><span class="yen">¥198,000〜</span></div>
		<div class="w-row"><h3>コーポレートサイト</h3><p>10ページ目安／CMS構築込み／最短1.5ヶ月</p><span class="yen">¥498,000〜</span></div>
		<div class="w-row"><h3>ECサイト</h3><p>決済連携／商品登録サポート／運用研修付き</p><span class="yen">¥698,000〜</span></div>
		<div class="w-row"><h3>運用・保守</h3><p>更新代行／バックアップ／月次レポート</p><span class="yen">¥29,800〜/月</span></div>
	</div>
</section>
<section class="w-sec w-faq" id="faq" style="padding-top:0">
	<div class="w-head2 rv"><span class="no">05</span><h2><small>FAQ</small>よくある質問</h2></div>
	<details class="rv"><summary>制作期間はどれくらいですか？</summary><p>LPで約2週間、コーポレートサイトで1.5〜2ヶ月が目安です。お急ぎの場合はご相談ください。</p></details>
	<details class="rv"><summary>写真や文章の用意がなくても大丈夫ですか？</summary><p>撮影・ライティングの手配も可能です。素材がない状態からでも制作できます。</p></details>
	<details class="rv"><summary>公開後の更新は自分でできますか？</summary><p>はい、管理画面から更新できる形でお渡しし、操作マニュアルもお付けします。</p></details>
</section>
<section class="w-cta" id="contact">
	<div class="rv"><p class="en" style="font-family:Archivo,sans-serif;letter-spacing:.5em;color:#c4b5fd;font-size:12px;font-weight:900">CONTACT</p>
	<h2>あなたのサイトを、<br>次のステージへ。</h2>
	<p>※これはWeBlock制作のデモサイトです。</p>
	<div class="w-btns" style="justify-content:center"><a class="w-btn" href="<?php echo esc_url( $wb_contact ); ?>">制作のご相談</a></div></div>
</section>
<footer class="w-foot">
	<p class="big">Web Studio Nova</p>
	<div class="w-foot-in">
		<span>© Web Studio Nova（デモサイト）</span>
		<span>開発・運営　<a href="<?php echo esc_url( $wb_home ); ?>"><img src="<?php echo esc_url( $wb_logo_wh ); ?>" alt="WeBlock" style="display:inline-block;vertical-align:middle"></a></span>
	</div>
</footer>
</div>
<?php endif; ?>
<script>
(function(){var els=document.querySelectorAll('.rv');if(!('IntersectionObserver' in window)){els.forEach(function(e){e.classList.add('on')});return;}
var io=new IntersectionObserver(function(es){es.forEach(function(en){if(en.isIntersecting){en.target.classList.add('on');io.unobserve(en.target);}})},{threshold:.12});
els.forEach(function(e){io.observe(e)});})();
</script>
<?php wp_footer(); ?>
</body>
</html>
