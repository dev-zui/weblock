<?php
/**
 * WeBlock CMS - upload-and-go CMS (PHP only, no database).
 * Data is stored in data/site.json, uploads in uploads/.
 */
session_start();
define( 'WBCMS_DIR', __DIR__ );
define( 'WBCMS_DATA', WBCMS_DIR . '/data/site.json' );

function wbcms_default_data() {
	return array(
		'setup_done' => false,
		'site_name'  => 'マイサイト',
		'tagline'    => 'キャッチコピーを入力してください',
		'admin_pass' => '',
		'frame'      => 'simple',
		'accent'     => '#c80100',
		'footer'     => '© マイサイト',
		'pages'      => array(
			array(
				'id' => 'home', 'slug' => '', 'title' => 'トップページ', 'menu' => true,
				'sections' => array(
					array( 'type' => 'hero', 'title' => 'ようこそ', 'text' => 'サイトの紹介文をここに入力します。', 'image' => '', 'button_label' => '詳しく見る', 'button_url' => '#about' ),
					array( 'type' => 'text', 'title' => '私たちについて', 'text' => "本文をここに入力します。\n改行もそのまま表示されます。", 'image' => '' ),
					array( 'type' => 'cards', 'title' => 'サービス', 'items' => "サービス1|説明文を入力します\nサービス2|説明文を入力します\nサービス3|説明文を入力します" ),
					array( 'type' => 'news', 'title' => 'お知らせ', 'count' => 3 ),
					array( 'type' => 'faq', 'title' => 'よくある質問', 'items' => "質問1|回答を入力します\n質問2|回答を入力します" ),
					array( 'type' => 'form', 'title' => 'お問い合わせ' ),
				),
			),
		),
		'news'     => array(
			array( 'id' => 'n1', 'title' => 'サイトを公開しました', 'body' => 'ホームページを公開しました。今後ともよろしくお願いいたします。', 'date' => date( 'Y-m-d' ) ),
		),
		'messages' => array(),
	);
}

function wbcms_load() {
	if ( ! file_exists( WBCMS_DATA ) ) {
		$data = wbcms_default_data();
		wbcms_save( $data );
		return $data;
	}
	$data = json_decode( file_get_contents( WBCMS_DATA ), true );
	return is_array( $data ) ? array_merge( wbcms_default_data(), $data ) : wbcms_default_data();
}

function wbcms_save( $data ) {
	if ( ! is_dir( WBCMS_DIR . '/data' ) ) {
		mkdir( WBCMS_DIR . '/data', 0755, true );
	}
	file_put_contents( WBCMS_DATA, json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ), LOCK_EX );
}

function h( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
}

function wbcms_frames() {
	return array(
		'simple'   => 'シンプル（白・中央）',
		'business' => 'ビジネス（濃紺ヘッダー）',
		'cafe'     => 'カフェ（温かいベージュ）',
		'modern'   => 'モダン（黒・大見出し）',
		'fresh'    => 'フレッシュ（グリーン）',
		'minimal'  => 'ミニマル（余白多め）',
	);
}

$data   = wbcms_load();
$action = $_GET['action'] ?? '';
$is_admin = ! empty( $_SESSION['wbcms_admin'] );

/* ---------- Setup ---------- */
if ( ! $data['setup_done'] ) {
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		$data['site_name']  = trim( $_POST['site_name'] ?? 'マイサイト' );
		$data['tagline']    = trim( $_POST['tagline'] ?? '' );
		$data['admin_pass'] = password_hash( $_POST['password'] ?? 'admin', PASSWORD_DEFAULT );
		$data['footer']     = '© ' . $data['site_name'];
		$data['setup_done'] = true;
		wbcms_save( $data );
		$_SESSION['wbcms_admin'] = true;
		header( 'Location: ?action=admin' );
		exit;
	}
	?>
	<!DOCTYPE html><html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
	<title>WeBlock CMS セットアップ</title><style>
	body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:40px 16px;color:#16181d}
	.box{max-width:480px;margin:auto;background:#fff;border-radius:18px;padding:36px;box-shadow:0 16px 40px rgba(0,0,0,.1)}
	h1{font-size:24px;margin:0 0 8px}label{display:block;font-weight:700;margin:18px 0 6px}
	input{width:100%;box-sizing:border-box;font-size:16px;padding:12px;border:1px solid #c9d1dc;border-radius:10px}
	button{width:100%;margin-top:24px;background:#c80100;color:#fff;border:none;border-radius:999px;padding:14px;font-size:16px;font-weight:800;cursor:pointer}
	</style></head><body><div class="box">
	<h1>WeBlock CMS セットアップ</h1>
	<p>サーバーへのアップロードが完了しました。サイト名と管理パスワードを設定するだけで公開できます。データベースは不要です。</p>
	<form method="post">
		<label>サイト名</label><input name="site_name" required placeholder="例：青空カフェ">
		<label>キャッチコピー</label><input name="tagline" placeholder="例：ほっとする時間を、あなたに">
		<label>管理パスワード</label><input type="password" name="password" required minlength="8" placeholder="8文字以上">
		<button type="submit">サイトを作成する</button>
	</form></div></body></html>
	<?php
	exit;
}

/* ---------- Login / logout ---------- */
if ( 'logout' === $action ) {
	session_destroy();
	header( 'Location: ./' );
	exit;
}
if ( 'login' === $action ) {
	$error = '';
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		if ( password_verify( $_POST['password'] ?? '', $data['admin_pass'] ) ) {
			$_SESSION['wbcms_admin'] = true;
			header( 'Location: ?action=admin' );
			exit;
		}
		$error = 'パスワードが正しくありません。';
	}
	?>
	<!DOCTYPE html><html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
	<title>ログイン | <?php echo h( $data['site_name'] ); ?></title><style>
	body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:40px 16px;color:#16181d}
	.box{max-width:420px;margin:auto;background:#fff;border-radius:18px;padding:36px;box-shadow:0 16px 40px rgba(0,0,0,.1)}
	input{width:100%;box-sizing:border-box;font-size:16px;padding:12px;border:1px solid #c9d1dc;border-radius:10px;margin-top:8px}
	button{width:100%;margin-top:20px;background:#c80100;color:#fff;border:none;border-radius:999px;padding:14px;font-size:16px;font-weight:800;cursor:pointer}
	.err{color:#c80100;font-weight:700}
	</style></head><body><div class="box">
	<h1 style="font-size:22px">管理画面ログイン</h1>
	<?php if ( $error ) : ?><p class="err"><?php echo h( $error ); ?></p><?php endif; ?>
	<form method="post"><label>管理パスワード<input type="password" name="password" required></label>
	<button type="submit">ログイン</button></form>
	<p><a href="./">サイトに戻る</a></p></div></body></html>
	<?php
	exit;
}

/* ---------- Contact form submit ---------- */
if ( 'contact' === $action && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
	if ( empty( $_POST['website'] ) ) { // honeypot
		$data['messages'][] = array(
			'id'    => uniqid( 'm' ),
			'name'  => trim( $_POST['name'] ?? '' ),
			'email' => trim( $_POST['email'] ?? '' ),
			'body'  => trim( $_POST['body'] ?? '' ),
			'date'  => date( 'Y-m-d H:i' ),
		);
		wbcms_save( $data );
	}
	header( 'Location: ./?sent=1' );
	exit;
}

/* ---------- Admin ---------- */
if ( 'admin' === $action ) {
	if ( ! $is_admin ) {
		header( 'Location: ?action=login' );
		exit;
	}
	$tab = $_GET['tab'] ?? 'pages';
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		$do = $_POST['do'] ?? '';
		if ( 'settings' === $do ) {
			$data['site_name'] = trim( $_POST['site_name'] ?? $data['site_name'] );
			$data['tagline']   = trim( $_POST['tagline'] ?? '' );
			$data['frame']     = array_key_exists( $_POST['frame'] ?? '', wbcms_frames() ) ? $_POST['frame'] : 'simple';
			$data['accent']    = preg_match( '/^#[0-9a-f]{6}$/i', $_POST['accent'] ?? '' ) ? $_POST['accent'] : '#c80100';
			$data['footer']    = trim( $_POST['footer'] ?? '' );
			if ( ! empty( $_POST['new_password'] ) && strlen( $_POST['new_password'] ) >= 8 ) {
				$data['admin_pass'] = password_hash( $_POST['new_password'], PASSWORD_DEFAULT );
			}
		} elseif ( 'page_save' === $do ) {
			$pid = $_POST['page_id'] ?? '';
			foreach ( $data['pages'] as $i => $page ) {
				if ( $page['id'] === $pid ) {
					$data['pages'][ $i ]['title'] = trim( $_POST['title'] ?? $page['title'] );
					$data['pages'][ $i ]['slug']  = preg_replace( '/[^a-z0-9\-]/', '', strtolower( trim( $_POST['slug'] ?? '' ) ) );
					$data['pages'][ $i ]['menu']  = ! empty( $_POST['menu'] );
					$sections = array();
					foreach ( (array) ( $_POST['sections'] ?? array() ) as $sec ) {
						if ( ! empty( $sec['delete'] ) ) {
							continue;
						}
						$sections[] = array(
							'type'         => $sec['type'] ?? 'text',
							'title'        => trim( $sec['title'] ?? '' ),
							'text'         => trim( $sec['text'] ?? '' ),
							'image'        => trim( $sec['image'] ?? '' ),
							'items'        => trim( $sec['items'] ?? '' ),
							'button_label' => trim( $sec['button_label'] ?? '' ),
							'button_url'   => trim( $sec['button_url'] ?? '' ),
							'count'        => (int) ( $sec['count'] ?? 3 ),
						);
					}
					if ( ! empty( $_POST['add_section'] ) ) {
						$sections[] = array( 'type' => $_POST['add_section'], 'title' => '新しいセクション', 'text' => '', 'image' => '', 'items' => '', 'button_label' => '', 'button_url' => '', 'count' => 3 );
					}
					$data['pages'][ $i ]['sections'] = $sections;
				}
			}
		} elseif ( 'page_add' === $do ) {
			$data['pages'][] = array(
				'id' => uniqid( 'p' ), 'slug' => 'page-' . count( $data['pages'] ),
				'title' => '新しいページ', 'menu' => true,
				'sections' => array( array( 'type' => 'text', 'title' => '見出し', 'text' => '本文を入力します。', 'image' => '' ) ),
			);
		} elseif ( 'page_delete' === $do ) {
			$data['pages'] = array_values( array_filter( $data['pages'], function ( $p ) {
				return $p['id'] !== ( $_POST['page_id'] ?? '' ) || '' === $p['slug'];
			} ) );
		} elseif ( 'news_save' === $do ) {
			$nid = $_POST['news_id'] ?? '';
			if ( $nid ) {
				foreach ( $data['news'] as $i => $n ) {
					if ( $n['id'] === $nid ) {
						$data['news'][ $i ]['title'] = trim( $_POST['title'] ?? '' );
						$data['news'][ $i ]['body']  = trim( $_POST['body'] ?? '' );
						$data['news'][ $i ]['date']  = trim( $_POST['date'] ?? date( 'Y-m-d' ) );
					}
				}
			} else {
				array_unshift( $data['news'], array(
					'id' => uniqid( 'n' ), 'title' => trim( $_POST['title'] ?? '' ),
					'body' => trim( $_POST['body'] ?? '' ), 'date' => trim( $_POST['date'] ?? date( 'Y-m-d' ) ),
				) );
			}
		} elseif ( 'news_delete' === $do ) {
			$data['news'] = array_values( array_filter( $data['news'], function ( $n ) {
				return $n['id'] !== ( $_POST['news_id'] ?? '' );
			} ) );
		} elseif ( 'message_delete' === $do ) {
			$data['messages'] = array_values( array_filter( $data['messages'], function ( $m ) {
				return $m['id'] !== ( $_POST['message_id'] ?? '' );
			} ) );
		} elseif ( 'upload' === $do && ! empty( $_FILES['image']['name'] ) ) {
			$ext = strtolower( pathinfo( $_FILES['image']['name'], PATHINFO_EXTENSION ) );
			if ( in_array( $ext, array( 'jpg', 'jpeg', 'png', 'gif', 'webp' ), true ) && $_FILES['image']['size'] <= 5 * 1024 * 1024 ) {
				if ( ! is_dir( WBCMS_DIR . '/uploads' ) ) {
					mkdir( WBCMS_DIR . '/uploads', 0755, true );
				}
				$name = date( 'YmdHis' ) . '-' . bin2hex( random_bytes( 3 ) ) . '.' . $ext;
				move_uploaded_file( $_FILES['image']['tmp_name'], WBCMS_DIR . '/uploads/' . $name );
			}
		}
		wbcms_save( $data );
		header( 'Location: ?action=admin&tab=' . urlencode( $tab ) . ( isset( $_GET['page'] ) ? '&page=' . urlencode( $_GET['page'] ) : '' ) . '&saved=1' );
		exit;
	}
	$uploads = array();
	if ( is_dir( WBCMS_DIR . '/uploads' ) ) {
		foreach ( scandir( WBCMS_DIR . '/uploads' ) as $f ) {
			if ( '.' !== $f[0] ) {
				$uploads[] = 'uploads/' . $f;
			}
		}
	}
	?>
	<!DOCTYPE html><html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
	<title>管理画面 | <?php echo h( $data['site_name'] ); ?></title><style>
	body{font-family:sans-serif;background:#f4f6f8;margin:0;color:#16181d;line-height:1.7}
	header{background:#16181d;color:#fff;padding:14px 24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
	header a{color:#fff}
	nav{display:flex;gap:8px;flex-wrap:wrap;padding:16px 24px 0}
	nav a{padding:8px 18px;border-radius:999px;background:#fff;color:#16181d;text-decoration:none;font-weight:700;border:1px solid #dde3ea}
	nav a.on{background:#c80100;color:#fff;border-color:#c80100}
	main{max-width:900px;margin:20px auto;padding:0 16px 60px}
	.card{background:#fff;border-radius:16px;padding:24px;margin-bottom:18px;box-shadow:0 4px 18px rgba(0,0,0,.05)}
	label{display:block;font-weight:700;margin:14px 0 6px}
	input,textarea,select{width:100%;box-sizing:border-box;font-size:16px;padding:11px;border:1px solid #c9d1dc;border-radius:10px}
	input[type=checkbox]{width:auto}input[type=color]{width:80px;height:44px;padding:4px}
	button,.btn{display:inline-block;background:#c80100;color:#fff;border:none;border-radius:999px;padding:11px 26px;font-size:16px;font-weight:800;cursor:pointer;text-decoration:none;margin-top:16px}
	.btn--ghost{background:#fff;color:#16181d;border:1px solid #c9d1dc}
	.sec{border:1px solid #e3e7ee;border-radius:14px;padding:18px;margin:14px 0}
	.sec h3{margin:0 0 4px}
	.saved{background:#e7f7ee;border:1px solid #9adbb5;padding:12px 18px;border-radius:12px;font-weight:700}
	table{width:100%;border-collapse:collapse}td,th{border-bottom:1px solid #e3e7ee;padding:10px;text-align:left}
	img.thumb{width:120px;height:80px;object-fit:cover;border-radius:10px}
	</style></head><body>
	<header><strong><?php echo h( $data['site_name'] ); ?> 管理画面</strong>
	<span><a href="./" target="_blank">サイトを見る</a>　<a href="?action=logout">ログアウト</a></span></header>
	<nav>
		<?php foreach ( array( 'pages' => 'ページ', 'news' => 'お知らせ', 'messages' => '受信箱（' . count( $data['messages'] ) . '）', 'media' => '画像', 'settings' => 'デザイン・設定' ) as $k => $label ) : ?>
			<a href="?action=admin&tab=<?php echo $k; ?>" class="<?php echo $tab === $k ? 'on' : ''; ?>"><?php echo h( $label ); ?></a>
		<?php endforeach; ?>
	</nav>
	<main>
	<?php if ( isset( $_GET['saved'] ) ) : ?><p class="saved">保存しました。</p><?php endif; ?>

	<?php if ( 'pages' === $tab && ! isset( $_GET['page'] ) ) : ?>
		<div class="card"><h2>ページ一覧</h2>
		<table><tr><th>タイトル</th><th>URL</th><th></th></tr>
		<?php foreach ( $data['pages'] as $page ) : ?>
			<tr><td><?php echo h( $page['title'] ); ?></td><td><?php echo '' === $page['slug'] ? '/' : '/?p=' . h( $page['slug'] ); ?></td>
			<td><a class="btn btn--ghost" style="margin:0;padding:6px 18px" href="?action=admin&tab=pages&page=<?php echo h( $page['id'] ); ?>">編集</a></td></tr>
		<?php endforeach; ?></table>
		<form method="post"><input type="hidden" name="do" value="page_add"><button type="submit">＋ ページを追加</button></form>
		</div>
	<?php endif; ?>

	<?php if ( 'pages' === $tab && isset( $_GET['page'] ) ) :
		$page = null;
		foreach ( $data['pages'] as $p ) {
			if ( $p['id'] === $_GET['page'] ) {
				$page = $p;
			}
		}
		if ( $page ) :
			$type_labels = array( 'hero' => 'メインビジュアル', 'text' => '見出し＋本文', 'image' => '画像', 'cards' => 'カード一覧', 'faq' => 'よくある質問', 'news' => 'お知らせ一覧', 'form' => 'お問い合わせフォーム', 'cta' => 'CTAバナー' );
		?>
		<div class="card"><h2>ページ編集：<?php echo h( $page['title'] ); ?></h2>
		<form method="post">
			<input type="hidden" name="do" value="page_save">
			<input type="hidden" name="page_id" value="<?php echo h( $page['id'] ); ?>">
			<label>ページタイトル</label><input name="title" value="<?php echo h( $page['title'] ); ?>">
			<label>URL（英数字とハイフン。トップページは空欄）</label><input name="slug" value="<?php echo h( $page['slug'] ); ?>">
			<label><input type="checkbox" name="menu" value="1" <?php checked( ! empty( $page['menu'] ) ); ?>> メニューに表示する</label>
			<h3 style="margin-top:28px">セクション</h3>
			<?php foreach ( $page['sections'] as $i => $sec ) : ?>
				<div class="sec">
					<h3><?php echo h( $type_labels[ $sec['type'] ] ?? $sec['type'] ); ?></h3>
					<input type="hidden" name="sections[<?php echo $i; ?>][type]" value="<?php echo h( $sec['type'] ); ?>">
					<label>見出し</label><input name="sections[<?php echo $i; ?>][title]" value="<?php echo h( $sec['title'] ?? '' ); ?>">
					<?php if ( in_array( $sec['type'], array( 'hero', 'text', 'cta' ), true ) ) : ?>
						<label>本文</label><textarea name="sections[<?php echo $i; ?>][text]" rows="4"><?php echo h( $sec['text'] ?? '' ); ?></textarea>
					<?php endif; ?>
					<?php if ( in_array( $sec['type'], array( 'hero', 'text', 'image' ), true ) ) : ?>
						<label>画像URL（「画像」タブでアップロードしたパス）</label><input name="sections[<?php echo $i; ?>][image]" value="<?php echo h( $sec['image'] ?? '' ); ?>">
					<?php endif; ?>
					<?php if ( in_array( $sec['type'], array( 'cards', 'faq' ), true ) ) : ?>
						<label>項目（1行に「タイトル|説明」）</label><textarea name="sections[<?php echo $i; ?>][items]" rows="5"><?php echo h( $sec['items'] ?? '' ); ?></textarea>
					<?php endif; ?>
					<?php if ( in_array( $sec['type'], array( 'hero', 'cta' ), true ) ) : ?>
						<label>ボタン文言</label><input name="sections[<?php echo $i; ?>][button_label]" value="<?php echo h( $sec['button_label'] ?? '' ); ?>">
						<label>ボタンURL</label><input name="sections[<?php echo $i; ?>][button_url]" value="<?php echo h( $sec['button_url'] ?? '' ); ?>">
					<?php endif; ?>
					<?php if ( 'news' === $sec['type'] ) : ?>
						<label>表示件数</label><input type="number" name="sections[<?php echo $i; ?>][count]" value="<?php echo h( $sec['count'] ?? 3 ); ?>">
					<?php endif; ?>
					<label><input type="checkbox" name="sections[<?php echo $i; ?>][delete]" value="1"> このセクションを削除する</label>
				</div>
			<?php endforeach; ?>
			<label>セクションを追加</label>
			<select name="add_section">
				<option value="">追加しない</option>
				<?php foreach ( $type_labels as $k => $label ) : ?><option value="<?php echo $k; ?>"><?php echo h( $label ); ?></option><?php endforeach; ?>
			</select>
			<button type="submit">保存する</button>
		</form>
		<?php if ( '' !== $page['slug'] ) : ?>
		<form method="post" onsubmit="return confirm('このページを削除しますか？')">
			<input type="hidden" name="do" value="page_delete">
			<input type="hidden" name="page_id" value="<?php echo h( $page['id'] ); ?>">
			<button type="submit" class="btn btn--ghost">ページを削除</button>
		</form>
		<?php endif; ?>
		</div>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( 'news' === $tab ) : ?>
		<div class="card"><h2>お知らせを追加</h2>
		<form method="post"><input type="hidden" name="do" value="news_save">
			<label>タイトル</label><input name="title" required>
			<label>日付</label><input type="date" name="date" value="<?php echo date( 'Y-m-d' ); ?>">
			<label>本文</label><textarea name="body" rows="4"></textarea>
			<button type="submit">追加する</button></form></div>
		<?php foreach ( $data['news'] as $n ) : ?>
		<div class="card">
			<form method="post"><input type="hidden" name="do" value="news_save"><input type="hidden" name="news_id" value="<?php echo h( $n['id'] ); ?>">
				<label>タイトル</label><input name="title" value="<?php echo h( $n['title'] ); ?>">
				<label>日付</label><input type="date" name="date" value="<?php echo h( $n['date'] ); ?>">
				<label>本文</label><textarea name="body" rows="3"><?php echo h( $n['body'] ); ?></textarea>
				<button type="submit">保存する</button></form>
			<form method="post" onsubmit="return confirm('削除しますか？')"><input type="hidden" name="do" value="news_delete"><input type="hidden" name="news_id" value="<?php echo h( $n['id'] ); ?>">
				<button type="submit" class="btn btn--ghost">削除</button></form>
		</div>
		<?php endforeach; ?>
	<?php endif; ?>

	<?php if ( 'messages' === $tab ) : ?>
		<div class="card"><h2>お問い合わせ受信箱</h2>
		<?php if ( ! $data['messages'] ) : ?><p>まだありません。</p><?php endif; ?>
		<?php foreach ( array_reverse( $data['messages'] ) as $m ) : ?>
			<div class="sec"><strong><?php echo h( $m['name'] ); ?></strong>（<?php echo h( $m['email'] ); ?>）<?php echo h( $m['date'] ); ?>
			<p><?php echo nl2br( h( $m['body'] ) ); ?></p>
			<form method="post"><input type="hidden" name="do" value="message_delete"><input type="hidden" name="message_id" value="<?php echo h( $m['id'] ); ?>">
			<button type="submit" class="btn btn--ghost" style="margin:0;padding:6px 18px">削除</button></form></div>
		<?php endforeach; ?></div>
	<?php endif; ?>

	<?php if ( 'media' === $tab ) : ?>
		<div class="card"><h2>画像アップロード</h2>
		<form method="post" enctype="multipart/form-data"><input type="hidden" name="do" value="upload">
			<label>画像ファイル（5MB以下）</label><input type="file" name="image" accept="image/*" required>
			<button type="submit">アップロード</button></form>
		<p>アップロード後、パスをコピーしてセクションの「画像URL」に貼ってください。</p>
		<?php foreach ( $uploads as $u ) : ?>
			<p><img class="thumb" src="<?php echo h( $u ); ?>" alt=""> <code><?php echo h( $u ); ?></code></p>
		<?php endforeach; ?></div>
	<?php endif; ?>

	<?php if ( 'settings' === $tab ) : ?>
		<div class="card"><h2>デザイン・設定</h2>
		<form method="post"><input type="hidden" name="do" value="settings">
			<label>サイト名</label><input name="site_name" value="<?php echo h( $data['site_name'] ); ?>">
			<label>キャッチコピー</label><input name="tagline" value="<?php echo h( $data['tagline'] ); ?>">
			<label>デザインフレーム（中身はそのまま着せ替え）</label>
			<select name="frame">
				<?php foreach ( wbcms_frames() as $k => $label ) : ?>
					<option value="<?php echo $k; ?>" <?php selected( $data['frame'], $k ); ?>><?php echo h( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<label>テーマカラー</label><input type="color" name="accent" value="<?php echo h( $data['accent'] ); ?>">
			<label>フッター文言</label><input name="footer" value="<?php echo h( $data['footer'] ); ?>">
			<label>新しい管理パスワード（変更する場合のみ・8文字以上）</label><input type="password" name="new_password">
			<button type="submit">保存する</button></form></div>
	<?php endif; ?>
	</main></body></html>
	<?php
	exit;
}

function checked( $v ) {
	if ( $v ) {
		echo 'checked';
	}
}
function selected( $a, $b ) {
	if ( $a === $b ) {
		echo 'selected';
	}
}

/* ---------- Front-end ---------- */
$slug = $_GET['p'] ?? '';
$page = null;
foreach ( $data['pages'] as $p ) {
	if ( $p['slug'] === $slug ) {
		$page = $p;
	}
}
if ( ! $page ) {
	$page = $data['pages'][0];
}
$frame  = $data['frame'];
$accent = $data['accent'];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo h( '' === $page['slug'] ? $data['site_name'] : $page['title'] . ' | ' . $data['site_name'] ); ?></title>
<meta name="description" content="<?php echo h( $data['tagline'] ); ?>">
<style>
:root{--accent:<?php echo h( $accent ); ?>}
*{box-sizing:border-box}body{margin:0;font-family:"Hiragino Kaku Gothic ProN","Noto Sans JP",sans-serif;color:#16181d;line-height:1.8}
a{color:var(--accent)}
header.site{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:18px 5vw;flex-wrap:wrap}
.logo{font-size:22px;font-weight:900;text-decoration:none;color:inherit}
nav.menu{display:flex;gap:22px;flex-wrap:wrap}
nav.menu a{text-decoration:none;color:inherit;font-weight:700}
section{padding:64px 5vw}
.wrap{max-width:1000px;margin:auto}
h1{font-size:clamp(32px,5vw,52px);line-height:1.3;margin:0 0 16px}
h2{font-size:clamp(24px,3.4vw,34px);margin:0 0 20px;line-height:1.4}
.hero{text-align:center;padding:96px 5vw}
.hero img{max-width:100%;border-radius:20px;margin-top:32px}
.btn{display:inline-block;background:var(--accent);color:#fff!important;text-decoration:none;font-weight:800;border-radius:999px;padding:14px 36px;margin-top:20px}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px}
.card{border:1px solid #e3e7ee;border-radius:18px;padding:28px;background:#fff}
.card h3{margin:0 0 8px}
.faq details{border-bottom:1px solid #e3e7ee;padding:16px 4px}
.faq summary{font-weight:800;cursor:pointer}
.news-item{display:flex;gap:20px;padding:14px 4px;border-bottom:1px solid #e3e7ee;flex-wrap:wrap}
.cta{background:var(--accent);color:#fff;text-align:center;border-radius:24px;padding:56px 24px}
.cta .btn{background:#fff;color:var(--accent)!important}
form.contact label{display:block;font-weight:700;margin:16px 0 6px}
form.contact input,form.contact textarea{width:100%;font-size:16px;padding:12px;border:1px solid #c9d1dc;border-radius:10px}
form.contact button{background:var(--accent);color:#fff;border:none;border-radius:999px;padding:14px 40px;font-size:16px;font-weight:800;cursor:pointer;margin-top:20px}
footer.site{padding:40px 5vw;text-align:center;border-top:1px solid #e3e7ee;color:#5b6472}
img.full{width:100%;border-radius:20px}
.sent{background:#e7f7ee;border:1px solid #9adbb5;padding:14px 20px;border-radius:12px;font-weight:700;margin:20px 5vw 0}
/* frames */
body.frame-business header.site{background:#0b2a4a;color:#fff}
body.frame-business .hero{background:linear-gradient(135deg,#0b2a4a,#14508c);color:#fff}
body.frame-cafe{background:#faf5ec}body.frame-cafe header.site{background:#fff8ee}
body.frame-cafe .card{background:#fffdf8;border-color:#eadfc8}
body.frame-modern{background:#0a0a12;color:#eceaf4}body.frame-modern header.site{color:#fff}
body.frame-modern .card{background:#14141f;border-color:#26263a;color:#eceaf4}
body.frame-modern footer.site{border-color:#26263a;color:#9a97ad}
body.frame-fresh header.site{background:#e9f7ef}body.frame-fresh .hero{background:#e9f7ef}
body.frame-minimal section{padding:96px 5vw}body.frame-minimal h2{font-weight:500;letter-spacing:.08em}
</style>
</head>
<body class="frame-<?php echo h( $frame ); ?>">
<header class="site">
	<a class="logo" href="./"><?php echo h( $data['site_name'] ); ?></a>
	<nav class="menu">
		<?php foreach ( $data['pages'] as $p ) : if ( empty( $p['menu'] ) ) continue; ?>
			<a href="<?php echo '' === $p['slug'] ? './' : '?p=' . h( $p['slug'] ); ?>"><?php echo h( '' === $p['slug'] ? 'ホーム' : $p['title'] ); ?></a>
		<?php endforeach; ?>
	</nav>
</header>
<?php if ( isset( $_GET['sent'] ) ) : ?><p class="sent">お問い合わせありがとうございました。内容を確認のうえ、ご連絡いたします。</p><?php endif; ?>
<main>
<?php foreach ( $page['sections'] as $sec ) : ?>
	<?php if ( 'hero' === $sec['type'] ) : ?>
		<section class="hero"><div class="wrap">
			<h1><?php echo h( $sec['title'] ); ?></h1>
			<p><?php echo nl2br( h( $sec['text'] ?? '' ) ); ?></p>
			<?php if ( ! empty( $sec['button_label'] ) ) : ?><a class="btn" href="<?php echo h( $sec['button_url'] ?: '#' ); ?>"><?php echo h( $sec['button_label'] ); ?></a><?php endif; ?>
			<?php if ( ! empty( $sec['image'] ) ) : ?><br><img src="<?php echo h( $sec['image'] ); ?>" alt=""><?php endif; ?>
		</div></section>
	<?php elseif ( 'text' === $sec['type'] ) : ?>
		<section><div class="wrap">
			<h2><?php echo h( $sec['title'] ); ?></h2>
			<p><?php echo nl2br( h( $sec['text'] ?? '' ) ); ?></p>
			<?php if ( ! empty( $sec['image'] ) ) : ?><img class="full" src="<?php echo h( $sec['image'] ); ?>" alt=""><?php endif; ?>
		</div></section>
	<?php elseif ( 'image' === $sec['type'] ) : ?>
		<section><div class="wrap">
			<?php if ( $sec['title'] ) : ?><h2><?php echo h( $sec['title'] ); ?></h2><?php endif; ?>
			<?php if ( ! empty( $sec['image'] ) ) : ?><img class="full" src="<?php echo h( $sec['image'] ); ?>" alt=""><?php endif; ?>
		</div></section>
	<?php elseif ( 'cards' === $sec['type'] ) : ?>
		<section><div class="wrap">
			<h2><?php echo h( $sec['title'] ); ?></h2>
			<div class="cards">
			<?php foreach ( array_filter( explode( "\n", $sec['items'] ?? '' ) ) as $line ) :
				$parts = explode( '|', $line, 2 ); ?>
				<div class="card"><h3><?php echo h( trim( $parts[0] ) ); ?></h3><p><?php echo h( trim( $parts[1] ?? '' ) ); ?></p></div>
			<?php endforeach; ?>
			</div>
		</div></section>
	<?php elseif ( 'faq' === $sec['type'] ) : ?>
		<section class="faq"><div class="wrap">
			<h2><?php echo h( $sec['title'] ); ?></h2>
			<?php foreach ( array_filter( explode( "\n", $sec['items'] ?? '' ) ) as $line ) :
				$parts = explode( '|', $line, 2 ); ?>
				<details><summary><?php echo h( trim( $parts[0] ) ); ?></summary><p><?php echo h( trim( $parts[1] ?? '' ) ); ?></p></details>
			<?php endforeach; ?>
		</div></section>
	<?php elseif ( 'news' === $sec['type'] ) : ?>
		<section><div class="wrap">
			<h2><?php echo h( $sec['title'] ); ?></h2>
			<?php foreach ( array_slice( $data['news'], 0, max( 1, (int) ( $sec['count'] ?? 3 ) ) ) as $n ) : ?>
				<div class="news-item"><time><?php echo h( $n['date'] ); ?></time><strong><?php echo h( $n['title'] ); ?></strong><span><?php echo h( $n['body'] ); ?></span></div>
			<?php endforeach; ?>
		</div></section>
	<?php elseif ( 'cta' === $sec['type'] ) : ?>
		<section><div class="wrap"><div class="cta">
			<h2><?php echo h( $sec['title'] ); ?></h2>
			<p><?php echo nl2br( h( $sec['text'] ?? '' ) ); ?></p>
			<?php if ( ! empty( $sec['button_label'] ) ) : ?><a class="btn" href="<?php echo h( $sec['button_url'] ?: '#' ); ?>"><?php echo h( $sec['button_label'] ); ?></a><?php endif; ?>
		</div></div></section>
	<?php elseif ( 'form' === $sec['type'] ) : ?>
		<section><div class="wrap">
			<h2><?php echo h( $sec['title'] ); ?></h2>
			<form class="contact" method="post" action="?action=contact">
				<input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
				<label>お名前<input name="name" required></label>
				<label>メールアドレス<input type="email" name="email" required></label>
				<label>お問い合わせ内容<textarea name="body" rows="5" required></textarea></label>
				<button type="submit">送信する</button>
			</form>
		</div></section>
	<?php endif; ?>
<?php endforeach; ?>
</main>
<footer class="site">
	<p><?php echo h( $data['footer'] ); ?></p>
	<p><a href="?action=login">管理画面</a></p>
</footer>
</body>
</html>
