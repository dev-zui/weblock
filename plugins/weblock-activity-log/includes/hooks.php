<?php
/**
 * WeBlock Activity Log — 記録対象フック。
 *
 * リビジョン・自動保存・内部投稿タイプは除外し、save_post と
 * transition_post_status のような同一操作の二重記録は抑制する。
 * パスワード等の機密は details に入れない。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WeBlock_Activity_Log_Hooks {

	/** @var array<int,array{old:string,new:string}> save_post で消費待ちの状態遷移。 */
	private static $transitions = array();

	/** @var array<int,bool> このリクエストで記録済みの投稿ID。 */
	private static $logged_posts = array();

	/** @var array<string,bool> このリクエストで記録済みの option 名。 */
	private static $logged_options = array();

	/** @var array<int,bool> このリクエストで記録済みのメニューID。 */
	private static $logged_menus = array();

	/**
	 * 全フック登録。
	 */
	public static function register() {
		// 認証。
		add_action( 'wp_login', array( __CLASS__, 'on_login' ), 10, 2 );
		add_action( 'wp_logout', array( __CLASS__, 'on_logout' ), 10, 1 );
		add_action( 'wp_login_failed', array( __CLASS__, 'on_login_failed' ), 10, 2 );

		// 投稿（メディア・メニュー項目・リビジョン等は各ハンドラで除外）。
		add_action( 'transition_post_status', array( __CLASS__, 'on_transition_post_status' ), 10, 3 );
		add_action( 'save_post', array( __CLASS__, 'on_save_post' ), 10, 3 );
		add_action( 'before_delete_post', array( __CLASS__, 'on_before_delete_post' ), 10, 2 );

		// メディア。
		add_action( 'add_attachment', array( __CLASS__, 'on_add_attachment' ) );
		add_action( 'edit_attachment', array( __CLASS__, 'on_edit_attachment' ) );
		add_action( 'delete_attachment', array( __CLASS__, 'on_delete_attachment' ) );

		// コメント。
		add_action( 'comment_post', array( __CLASS__, 'on_comment_post' ), 10, 3 );
		add_action( 'transition_comment_status', array( __CLASS__, 'on_transition_comment_status' ), 10, 3 );
		add_action( 'edit_comment', array( __CLASS__, 'on_edit_comment' ) );
		add_action( 'deleted_comment', array( __CLASS__, 'on_deleted_comment' ), 10, 2 );

		// ユーザー。
		add_action( 'user_register', array( __CLASS__, 'on_user_register' ) );
		add_action( 'profile_update', array( __CLASS__, 'on_profile_update' ), 10, 2 );
		add_action( 'deleted_user', array( __CLASS__, 'on_deleted_user' ), 10, 3 );
		add_action( 'set_user_role', array( __CLASS__, 'on_set_user_role' ), 10, 3 );
		add_action( 'add_user_role', array( __CLASS__, 'on_add_user_role' ), 10, 2 );
		add_action( 'remove_user_role', array( __CLASS__, 'on_remove_user_role' ), 10, 2 );

		// プラグイン・テーマ・本体。
		add_action( 'activated_plugin', array( __CLASS__, 'on_activated_plugin' ), 10, 2 );
		add_action( 'deactivated_plugin', array( __CLASS__, 'on_deactivated_plugin' ), 10, 2 );
		add_action( 'deleted_plugin', array( __CLASS__, 'on_deleted_plugin' ), 10, 2 );
		add_action( 'switch_theme', array( __CLASS__, 'on_switch_theme' ), 10, 3 );
		add_action( 'deleted_theme', array( __CLASS__, 'on_deleted_theme' ), 10, 2 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'on_upgrader_process_complete' ), 10, 2 );
		add_action( '_core_updated_successfully', array( __CLASS__, 'on_core_updated' ) );

		// 設定（ホワイトリストのみ）・ウィジェット。
		add_action( 'updated_option', array( __CLASS__, 'on_updated_option' ), 10, 3 );
		add_action( 'added_option', array( __CLASS__, 'on_added_option' ), 10, 2 );

		// メニュー・カスタマイザー。
		add_action( 'wp_create_nav_menu', array( __CLASS__, 'on_create_nav_menu' ), 10, 2 );
		add_action( 'wp_update_nav_menu', array( __CLASS__, 'on_update_nav_menu' ), 10, 2 );
		add_action( 'wp_delete_nav_menu', array( __CLASS__, 'on_delete_nav_menu' ) );
		add_action( 'customize_save_after', array( __CLASS__, 'on_customize_save' ) );

		// save_post を伴わない状態遷移（予約投稿の公開など）を最後に拾う。
		add_action( 'shutdown', array( __CLASS__, 'flush_transitions' ) );
	}

	/* ---------------------------------------------------------------
	 * 認証
	 * ------------------------------------------------------------- */

	/**
	 * @param string  $user_login ユーザー名。
	 * @param WP_User $user       ユーザー。
	 */
	public static function on_login( $user_login, $user ) {
		WeBlock_Activity_Log::record(
			'auth',
			'login',
			'user',
			$user instanceof WP_User ? (int) $user->ID : 0,
			(string) $user_login,
			array(),
			self::user_info( $user )
		);
	}

	/**
	 * @param int $user_id ログアウトしたユーザーID（WP 5.5+）。
	 */
	public static function on_logout( $user_id = 0 ) {
		$user = $user_id ? get_userdata( (int) $user_id ) : wp_get_current_user();
		WeBlock_Activity_Log::record(
			'auth',
			'logout',
			'user',
			$user instanceof WP_User ? (int) $user->ID : (int) $user_id,
			$user instanceof WP_User ? (string) $user->user_login : '',
			array(),
			self::user_info( $user )
		);
	}

	/**
	 * ログイン失敗。パスワードはフックに渡らないし、記録もしない。
	 * 実在ユーザーへの試行でも user_id は 0 とし、試行ユーザー名だけ残す
	 * （本人操作と誤認しないため）。
	 *
	 * @param string   $username 試行されたユーザー名。
	 * @param WP_Error $error    エラー。
	 */
	public static function on_login_failed( $username, $error = null ) {
		$details = array( 'attempted_username' => (string) $username );
		if ( $error instanceof WP_Error ) {
			$details['error_code'] = (string) $error->get_error_code();
		}
		WeBlock_Activity_Log::record(
			'auth',
			'login_failed',
			'user',
			0,
			(string) $username,
			$details,
			array(
				'id'    => 0,
				'login' => (string) $username,
				'role'  => '',
			)
		);
	}

	/**
	 * WP_User から記録用ユーザー情報を作る。
	 *
	 * @param mixed $user WP_User または false。
	 * @return array|null
	 */
	private static function user_info( $user ) {
		if ( ! $user instanceof WP_User || ! $user->exists() ) {
			return null;
		}
		return array(
			'id'    => (int) $user->ID,
			'login' => (string) $user->user_login,
			'role'  => ! empty( $user->roles ) ? (string) reset( $user->roles ) : '',
		);
	}

	/* ---------------------------------------------------------------
	 * 投稿
	 * ------------------------------------------------------------- */

	/**
	 * 記録対象外の投稿タイプ。
	 *
	 * @param string $post_type 投稿タイプ。
	 * @return bool
	 */
	private static function is_excluded_post_type( $post_type ) {
		return in_array(
			$post_type,
			array(
				'revision',
				'attachment',          // メディアとして別に記録する。
				'nav_menu_item',       // メニューとして別に記録する。
				'customize_changeset',
				'custom_css',
				'oembed_cache',
				'user_request',
				'wp_global_styles',
				'wp_navigation',
			),
			true
		);
	}

	/**
	 * 状態遷移を控えておき、直後の save_post で1件にまとめる。
	 * save_post が来なければ shutdown で記録する。
	 *
	 * @param string  $new_status 新状態。
	 * @param string  $old_status 旧状態。
	 * @param WP_Post $post       投稿。
	 */
	public static function on_transition_post_status( $new_status, $old_status, $post ) {
		if ( ! $post instanceof WP_Post || $new_status === $old_status ) {
			return;
		}
		if ( self::is_excluded_post_type( $post->post_type ) ) {
			return;
		}
		// 自動下書きの作成・継承状態は記録しない。
		if ( in_array( $new_status, array( 'auto-draft', 'inherit' ), true ) ) {
			return;
		}
		self::$transitions[ (int) $post->ID ] = array(
			'old' => (string) $old_status,
			'new' => (string) $new_status,
		);
	}

	/**
	 * 投稿の作成・更新・状態変更・ゴミ箱・復元。
	 *
	 * @param int     $post_id 投稿ID。
	 * @param WP_Post $post    投稿。
	 * @param bool    $update  更新なら true、新規なら false。
	 */
	public static function on_save_post( $post_id, $post, $update ) {
		$post_id = (int) $post_id;
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		// 自動保存・リビジョンは除外。
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( self::is_excluded_post_type( $post->post_type ) ) {
			return;
		}
		if ( in_array( $post->post_status, array( 'auto-draft', 'inherit' ), true ) ) {
			return;
		}
		// 同一リクエストで同じ投稿を複数回保存しても1件だけ（メタボックス保存等）。
		if ( isset( self::$logged_posts[ $post_id ] ) ) {
			return;
		}

		$transition = isset( self::$transitions[ $post_id ] ) ? self::$transitions[ $post_id ] : null;
		unset( self::$transitions[ $post_id ] );

		$action = self::post_action( $transition, (bool) $update );

		$details = array(
			'post_type'   => (string) $post->post_type,
			'status'      => (string) $post->post_status,
			'slug'        => (string) $post->post_name,
			'author_id'   => (int) $post->post_author,
		);
		if ( $transition ) {
			$details['status_from'] = $transition['old'];
			$details['status_to']   = $transition['new'];
		}

		self::$logged_posts[ $post_id ] = true;
		WeBlock_Activity_Log::record(
			'post',
			$action,
			(string) $post->post_type,
			$post_id,
			(string) $post->post_title,
			$details
		);
	}

	/**
	 * 遷移内容から操作種別を決める。
	 *
	 * @param array|null $transition old/new。
	 * @param bool       $update     save_post の更新フラグ。
	 * @return string
	 */
	private static function post_action( $transition, $update ) {
		if ( $transition ) {
			if ( in_array( $transition['old'], array( 'auto-draft', 'new', '' ), true ) ) {
				return 'post_created';
			}
			if ( 'trash' === $transition['new'] ) {
				return 'post_trashed';
			}
			if ( 'trash' === $transition['old'] ) {
				return 'post_restored';
			}
			return 'post_status_changed';
		}
		return $update ? 'post_updated' : 'post_created';
	}

	/**
	 * save_post を伴わなかった状態遷移（予約投稿の公開など）を記録する。
	 */
	public static function flush_transitions() {
		foreach ( self::$transitions as $post_id => $transition ) {
			if ( isset( self::$logged_posts[ $post_id ] ) ) {
				continue;
			}
			$post = get_post( $post_id );
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			self::$logged_posts[ $post_id ] = true;
			WeBlock_Activity_Log::record(
				'post',
				self::post_action( $transition, true ),
				(string) $post->post_type,
				(int) $post_id,
				(string) $post->post_title,
				array(
					'post_type'   => (string) $post->post_type,
					'status'      => (string) $post->post_status,
					'status_from' => $transition['old'],
					'status_to'   => $transition['new'],
					'slug'        => (string) $post->post_name,
					'author_id'   => (int) $post->post_author,
				)
			);
		}
		self::$transitions = array();
	}

	/**
	 * 投稿の完全削除（削除前にタイトルを取る）。
	 *
	 * @param int     $post_id 投稿ID。
	 * @param WP_Post $post    投稿（WP 5.5+）。
	 */
	public static function on_before_delete_post( $post_id, $post = null ) {
		if ( ! $post instanceof WP_Post ) {
			$post = get_post( $post_id );
		}
		if ( ! $post instanceof WP_Post || self::is_excluded_post_type( $post->post_type ) ) {
			return;
		}
		if ( wp_is_post_revision( (int) $post_id ) ) {
			return;
		}
		WeBlock_Activity_Log::record(
			'post',
			'post_deleted',
			(string) $post->post_type,
			(int) $post_id,
			(string) $post->post_title,
			array(
				'post_type' => (string) $post->post_type,
				'status'    => (string) $post->post_status,
				'slug'      => (string) $post->post_name,
				'author_id' => (int) $post->post_author,
			)
		);
	}

	/* ---------------------------------------------------------------
	 * メディア
	 * ------------------------------------------------------------- */

	/**
	 * @param int $attachment_id 添付ID。
	 */
	public static function on_add_attachment( $attachment_id ) {
		self::record_media( 'media_uploaded', (int) $attachment_id );
	}

	/**
	 * @param int $attachment_id 添付ID。
	 */
	public static function on_edit_attachment( $attachment_id ) {
		self::record_media( 'media_updated', (int) $attachment_id );
	}

	/**
	 * @param int $attachment_id 添付ID。
	 */
	public static function on_delete_attachment( $attachment_id ) {
		self::record_media( 'media_deleted', (int) $attachment_id );
	}

	/**
	 * @param string $action        操作キー。
	 * @param int    $attachment_id 添付ID。
	 */
	private static function record_media( $action, $attachment_id ) {
		$post  = get_post( $attachment_id );
		$title = $post instanceof WP_Post ? (string) $post->post_title : '';
		$file  = get_attached_file( $attachment_id );
		WeBlock_Activity_Log::record(
			'media',
			$action,
			'attachment',
			$attachment_id,
			$title,
			array(
				'mime_type' => (string) get_post_mime_type( $attachment_id ),
				'file_name' => $file ? basename( (string) $file ) : '',
			)
		);
	}

	/* ---------------------------------------------------------------
	 * コメント
	 * ------------------------------------------------------------- */

	/**
	 * 新規コメント。メールアドレス・IPは記録しない。
	 *
	 * @param int   $comment_id コメントID。
	 * @param mixed $approved   承認状態（1/0/'spam'）。
	 * @param array $data       コメントデータ。
	 */
	public static function on_comment_post( $comment_id, $approved, $data = array() ) {
		$comment = get_comment( $comment_id );
		if ( ! $comment instanceof WP_Comment ) {
			return;
		}
		$post_title = get_the_title( (int) $comment->comment_post_ID );
		WeBlock_Activity_Log::record(
			'comment',
			'comment_created',
			'comment',
			(int) $comment_id,
			is_string( $post_title ) ? $post_title : '',
			array(
				'post_id'      => (int) $comment->comment_post_ID,
				'status'       => self::comment_status_name( $comment->comment_approved ),
				'author_name'  => (string) $comment->comment_author,
				'author_user_id' => (int) $comment->user_id,
			)
		);
	}

	/**
	 * コメント承認・ゴミ箱・スパム等の状態変更。
	 * 新規投稿時の遷移（旧状態が空）は comment_post 側で記録済みなので除く。
	 *
	 * @param string     $new_status 新状態。
	 * @param string     $old_status 旧状態。
	 * @param WP_Comment $comment    コメント。
	 */
	public static function on_transition_comment_status( $new_status, $old_status, $comment ) {
		if ( ! $comment instanceof WP_Comment || $new_status === $old_status ) {
			return;
		}
		if ( '' === (string) $old_status ) {
			return;
		}
		$map = array(
			'approved'   => 'comment_approved',
			'trash'      => 'comment_trashed',
			'spam'       => 'comment_spam',
			'unapproved' => 'comment_status_changed',
		);
		$action     = isset( $map[ $new_status ] ) ? $map[ $new_status ] : 'comment_status_changed';
		$post_title = get_the_title( (int) $comment->comment_post_ID );
		WeBlock_Activity_Log::record(
			'comment',
			$action,
			'comment',
			(int) $comment->comment_ID,
			is_string( $post_title ) ? $post_title : '',
			array(
				'post_id'     => (int) $comment->comment_post_ID,
				'status_from' => (string) $old_status,
				'status_to'   => (string) $new_status,
				'author_name' => (string) $comment->comment_author,
			)
		);
	}

	/**
	 * @param int $comment_id コメントID。
	 */
	public static function on_edit_comment( $comment_id ) {
		$comment = get_comment( $comment_id );
		if ( ! $comment instanceof WP_Comment ) {
			return;
		}
		$post_title = get_the_title( (int) $comment->comment_post_ID );
		WeBlock_Activity_Log::record(
			'comment',
			'comment_updated',
			'comment',
			(int) $comment_id,
			is_string( $post_title ) ? $post_title : '',
			array(
				'post_id'     => (int) $comment->comment_post_ID,
				'status'      => self::comment_status_name( $comment->comment_approved ),
				'author_name' => (string) $comment->comment_author,
			)
		);
	}

	/**
	 * @param int             $comment_id コメントID。
	 * @param WP_Comment|null $comment    コメント（WP 5.5+）。
	 */
	public static function on_deleted_comment( $comment_id, $comment = null ) {
		$post_id    = $comment instanceof WP_Comment ? (int) $comment->comment_post_ID : 0;
		$post_title = $post_id ? get_the_title( $post_id ) : '';
		WeBlock_Activity_Log::record(
			'comment',
			'comment_deleted',
			'comment',
			(int) $comment_id,
			is_string( $post_title ) ? $post_title : '',
			array(
				'post_id'     => $post_id,
				'author_name' => $comment instanceof WP_Comment ? (string) $comment->comment_author : '',
			)
		);
	}

	/**
	 * comment_approved の値を状態名にする。
	 *
	 * @param mixed $approved 承認状態。
	 * @return string
	 */
	private static function comment_status_name( $approved ) {
		if ( '1' === (string) $approved || 1 === $approved ) {
			return 'approved';
		}
		if ( 'spam' === (string) $approved ) {
			return 'spam';
		}
		if ( 'trash' === (string) $approved ) {
			return 'trash';
		}
		return 'unapproved';
	}

	/* ---------------------------------------------------------------
	 * ユーザー
	 * ------------------------------------------------------------- */

	/**
	 * @param int $user_id ユーザーID。
	 */
	public static function on_user_register( $user_id ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user instanceof WP_User ) {
			return;
		}
		WeBlock_Activity_Log::record(
			'user',
			'user_created',
			'user',
			(int) $user_id,
			(string) $user->user_login,
			array(
				'email'        => (string) $user->user_email,
				'display_name' => (string) $user->display_name,
				'roles'        => array_values( (array) $user->roles ),
			)
		);
	}

	/**
	 * プロフィール更新。変更のあった項目だけ旧値／新値を残す。
	 * パスワードは比較も記録もしない。ロールだけの変更は
	 * user_role_changed 側で記録されるため、ここでは何もしない。
	 *
	 * @param int     $user_id       ユーザーID。
	 * @param WP_User $old_user_data 更新前のユーザー。
	 */
	public static function on_profile_update( $user_id, $old_user_data ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user instanceof WP_User || ! $old_user_data instanceof WP_User ) {
			return;
		}
		$fields  = array( 'user_email', 'display_name', 'user_url', 'first_name', 'last_name', 'nickname', 'description' );
		$changed = array();
		foreach ( $fields as $field ) {
			$old = isset( $old_user_data->$field ) ? (string) $old_user_data->$field : '';
			$new = isset( $user->$field ) ? (string) $user->$field : '';
			if ( $old !== $new ) {
				$changed[ $field ] = array(
					'from' => $old,
					'to'   => $new,
				);
			}
		}
		if ( ! $changed ) {
			return;
		}
		WeBlock_Activity_Log::record(
			'user',
			'user_updated',
			'user',
			(int) $user_id,
			(string) $user->user_login,
			array( 'changed' => $changed )
		);
	}

	/**
	 * @param int          $user_id  ユーザーID。
	 * @param int|null     $reassign 引き継ぎ先ユーザーID。
	 * @param WP_User|null $user     削除されたユーザー（WP 5.5+）。
	 */
	public static function on_deleted_user( $user_id, $reassign = null, $user = null ) {
		WeBlock_Activity_Log::record(
			'user',
			'user_deleted',
			'user',
			(int) $user_id,
			$user instanceof WP_User ? (string) $user->user_login : '',
			array(
				'email'       => $user instanceof WP_User ? (string) $user->user_email : '',
				'roles'       => $user instanceof WP_User ? array_values( (array) $user->roles ) : array(),
				'reassign_to' => $reassign ? (int) $reassign : 0,
			)
		);
	}

	/**
	 * @param int      $user_id   ユーザーID。
	 * @param string   $role      新ロール。
	 * @param string[] $old_roles 旧ロール一覧。
	 */
	public static function on_set_user_role( $user_id, $role, $old_roles ) {
		$user = get_userdata( (int) $user_id );
		WeBlock_Activity_Log::record(
			'user',
			'user_role_changed',
			'user',
			(int) $user_id,
			$user instanceof WP_User ? (string) $user->user_login : '',
			array(
				'roles_from' => array_values( (array) $old_roles ),
				'roles_to'   => array( (string) $role ),
			)
		);
	}

	/**
	 * @param int    $user_id ユーザーID。
	 * @param string $role    追加されたロール。
	 */
	public static function on_add_user_role( $user_id, $role ) {
		self::record_role_change( (int) $user_id, 'add', (string) $role );
	}

	/**
	 * @param int    $user_id ユーザーID。
	 * @param string $role    外されたロール。
	 */
	public static function on_remove_user_role( $user_id, $role ) {
		self::record_role_change( (int) $user_id, 'remove', (string) $role );
	}

	/**
	 * @param int    $user_id ユーザーID。
	 * @param string $change  add / remove。
	 * @param string $role    ロール。
	 */
	private static function record_role_change( $user_id, $change, $role ) {
		$user = get_userdata( $user_id );
		WeBlock_Activity_Log::record(
			'user',
			'user_role_changed',
			'user',
			$user_id,
			$user instanceof WP_User ? (string) $user->user_login : '',
			array(
				'change'        => $change,
				'role'          => $role,
				'roles_current' => $user instanceof WP_User ? array_values( (array) $user->roles ) : array(),
			)
		);
	}

	/* ---------------------------------------------------------------
	 * プラグイン・テーマ・WordPress本体
	 * ------------------------------------------------------------- */

	/**
	 * プラグイン更新の途中で自動的に無効化→有効化される分は、
	 * plugin_updated 側で記録されるため二重に残さない。
	 *
	 * @return bool
	 */
	private static function is_plugin_update_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 記録抑制の判定のみ。
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		return in_array( $action, array( 'update-plugin', 'update-selected', 'upgrade-plugin' ), true );
	}

	/**
	 * @param string $plugin       プラグインファイル（相対パス）。
	 * @param bool   $network_wide ネットワーク有効化か。
	 */
	public static function on_activated_plugin( $plugin, $network_wide = false ) {
		if ( self::is_plugin_update_request() ) {
			return;
		}
		self::record_plugin( 'plugin_activated', (string) $plugin, array( 'network_wide' => (bool) $network_wide ) );
	}

	/**
	 * @param string $plugin       プラグインファイル（相対パス）。
	 * @param bool   $network_wide ネットワーク無効化か。
	 */
	public static function on_deactivated_plugin( $plugin, $network_wide = false ) {
		if ( self::is_plugin_update_request() ) {
			return;
		}
		self::record_plugin( 'plugin_deactivated', (string) $plugin, array( 'network_wide' => (bool) $network_wide ) );
	}

	/**
	 * @param string $plugin  プラグインファイル（相対パス）。
	 * @param bool   $deleted 削除に成功したか。
	 */
	public static function on_deleted_plugin( $plugin, $deleted ) {
		if ( ! $deleted ) {
			return;
		}
		WeBlock_Activity_Log::record(
			'plugin_theme',
			'plugin_deleted',
			'plugin',
			0,
			(string) $plugin,
			array( 'plugin_file' => (string) $plugin )
		);
	}

	/**
	 * @param string $action 操作キー。
	 * @param string $plugin プラグインファイル（相対パス）。
	 * @param array  $extra  追加詳細。
	 */
	private static function record_plugin( $action, $plugin, $extra = array() ) {
		$name    = $plugin;
		$version = '';
		$path    = WP_PLUGIN_DIR . '/' . $plugin;
		if ( file_exists( $path ) ) {
			if ( ! function_exists( 'get_plugin_data' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$data    = get_plugin_data( $path, false, false );
			$name    = ! empty( $data['Name'] ) ? (string) $data['Name'] : $plugin;
			$version = isset( $data['Version'] ) ? (string) $data['Version'] : '';
		}
		WeBlock_Activity_Log::record(
			'plugin_theme',
			$action,
			'plugin',
			0,
			$name,
			array_merge(
				array(
					'plugin_file' => $plugin,
					'version'     => $version,
				),
				$extra
			)
		);
	}

	/**
	 * @param string   $new_name  新テーマ名。
	 * @param WP_Theme $new_theme 新テーマ。
	 * @param WP_Theme $old_theme 旧テーマ。
	 */
	public static function on_switch_theme( $new_name, $new_theme, $old_theme ) {
		WeBlock_Activity_Log::record(
			'plugin_theme',
			'theme_switched',
			'theme',
			0,
			(string) $new_name,
			array(
				'from' => $old_theme instanceof WP_Theme ? (string) $old_theme->get( 'Name' ) : '',
				'to'   => (string) $new_name,
				'stylesheet_from' => $old_theme instanceof WP_Theme ? (string) $old_theme->get_stylesheet() : '',
				'stylesheet_to'   => $new_theme instanceof WP_Theme ? (string) $new_theme->get_stylesheet() : '',
			)
		);
	}

	/**
	 * @param string $stylesheet テーマフォルダ名。
	 * @param bool   $deleted    削除に成功したか。
	 */
	public static function on_deleted_theme( $stylesheet, $deleted ) {
		if ( ! $deleted ) {
			return;
		}
		WeBlock_Activity_Log::record(
			'plugin_theme',
			'theme_deleted',
			'theme',
			0,
			(string) $stylesheet,
			array( 'stylesheet' => (string) $stylesheet )
		);
	}

	/**
	 * プラグイン／テーマのインストール・更新（自動更新含む）。
	 * 本体更新は _core_updated_successfully 側で記録するためここでは除く。
	 *
	 * @param WP_Upgrader $upgrader   アップグレーダー。
	 * @param array       $hook_extra 種別・操作・対象。
	 */
	public static function on_upgrader_process_complete( $upgrader, $hook_extra ) {
		if ( ! is_array( $hook_extra ) || empty( $hook_extra['type'] ) || empty( $hook_extra['action'] ) ) {
			return;
		}
		$type   = (string) $hook_extra['type'];
		$action = (string) $hook_extra['action']; // install / update。
		if ( ! in_array( $action, array( 'install', 'update' ), true ) ) {
			return;
		}

		if ( 'plugin' === $type ) {
			$plugins = array();
			if ( ! empty( $hook_extra['plugin'] ) ) {
				$plugins[] = (string) $hook_extra['plugin'];
			}
			if ( ! empty( $hook_extra['plugins'] ) && is_array( $hook_extra['plugins'] ) ) {
				$plugins = array_merge( $plugins, array_map( 'strval', $hook_extra['plugins'] ) );
			}
			foreach ( array_unique( $plugins ) as $plugin ) {
				self::record_plugin( 'install' === $action ? 'plugin_installed' : 'plugin_updated', $plugin );
			}
		} elseif ( 'theme' === $type ) {
			$themes = array();
			if ( ! empty( $hook_extra['theme'] ) ) {
				$themes[] = (string) $hook_extra['theme'];
			}
			if ( ! empty( $hook_extra['themes'] ) && is_array( $hook_extra['themes'] ) ) {
				$themes = array_merge( $themes, array_map( 'strval', $hook_extra['themes'] ) );
			}
			foreach ( array_unique( $themes ) as $stylesheet ) {
				$theme   = wp_get_theme( $stylesheet );
				$name    = $theme->exists() ? (string) $theme->get( 'Name' ) : $stylesheet;
				$version = $theme->exists() ? (string) $theme->get( 'Version' ) : '';
				WeBlock_Activity_Log::record(
					'plugin_theme',
					'install' === $action ? 'theme_installed' : 'theme_updated',
					'theme',
					0,
					$name,
					array(
						'stylesheet' => $stylesheet,
						'version'    => $version,
					)
				);
			}
		}
		// type=core / translation はここでは記録しない。
	}

	/**
	 * @param string $new_version 更新後のWPバージョン。
	 */
	public static function on_core_updated( $new_version ) {
		WeBlock_Activity_Log::record(
			'plugin_theme',
			'core_updated',
			'core',
			0,
			'WordPress ' . (string) $new_version,
			array( 'wp_version' => (string) $new_version )
		);
	}

	/* ---------------------------------------------------------------
	 * 設定変更（ホワイトリスト）・ウィジェット
	 * ------------------------------------------------------------- */

	/**
	 * 記録する option のホワイトリスト。
	 * 全optionは記録しない（transient等で溢れるため）。
	 *
	 * @return string[]
	 */
	private static function option_whitelist() {
		return array(
			'blogname',
			'blogdescription',
			'admin_email',
			'siteurl',
			'home',
			'permalink_structure',
			'users_can_register',
			'default_role',
			'timezone_string',
			'gmt_offset',
			'date_format',
			'time_format',
			'start_of_week',
			'posts_per_page',
			'blog_public',
			'default_category',
			'default_post_format',
			'default_comment_status',
			'default_ping_status',
			'comment_moderation',
			'comment_registration',
			'thread_comments',
			'page_comments',
			'uploads_use_yearmonth_folders',
			'thumbnail_size_w',
			'thumbnail_size_h',
			'medium_size_w',
			'medium_size_h',
			'large_size_w',
			'large_size_h',
			'show_on_front',
			'page_on_front',
			'page_for_posts',
			'WPLANG',
			WeBlock_Activity_Log::OPTION, // 本プラグイン自身の設定変更も監査対象にする。
		);
	}

	/**
	 * @param string $option option名。
	 * @param mixed  $old    旧値。
	 * @param mixed  $new    新値。
	 */
	public static function on_updated_option( $option, $old, $new ) {
		self::handle_option_change( (string) $option, $old, $new );
	}

	/**
	 * @param string $option option名。
	 * @param mixed  $value  値。
	 */
	public static function on_added_option( $option, $value ) {
		self::handle_option_change( (string) $option, null, $value );
	}

	/**
	 * option変更の振り分け。ウィジェット系は menu カテゴリ、
	 * theme_mods_* は変更キーだけ、ホワイトリストは旧値／新値（長さ制限あり）。
	 *
	 * @param string $option option名。
	 * @param mixed  $old    旧値。
	 * @param mixed  $new    新値。
	 */
	private static function handle_option_change( $option, $old, $new ) {
		// 同一リクエストで同じoptionが何度も更新されても1件だけ。
		if ( isset( self::$logged_options[ $option ] ) ) {
			return;
		}

		// ウィジェット配置・各ウィジェット設定。
		if ( 'sidebars_widgets' === $option || 0 === strpos( $option, 'widget_' ) ) {
			self::$logged_options[ $option ] = true;
			WeBlock_Activity_Log::record(
				'menu',
				'widget_changed',
				'widget',
				0,
				$option,
				array( 'option' => $option )
			);
			return;
		}

		// テーマ設定。カスタマイザー保存時は customizer_saved 側でまとめて記録する。
		if ( 0 === strpos( $option, 'theme_mods_' ) ) {
			if ( self::is_customizer_save_request() ) {
				return;
			}
			self::$logged_options[ $option ] = true;
			WeBlock_Activity_Log::record(
				'settings',
				'settings_changed',
				'option',
				0,
				$option,
				array(
					'option'       => $option,
					'changed_keys' => self::changed_keys( $old, $new ),
				)
			);
			return;
		}

		if ( ! in_array( $option, self::option_whitelist(), true ) ) {
			return;
		}
		self::$logged_options[ $option ] = true;
		WeBlock_Activity_Log::record(
			'settings',
			'settings_changed',
			'option',
			0,
			$option,
			array(
				'option' => $option,
				'from'   => self::option_value_summary( $old ),
				'to'     => self::option_value_summary( $new ),
			)
		);
	}

	/**
	 * カスタマイザー保存リクエストかどうか。
	 *
	 * @return bool
	 */
	private static function is_customizer_save_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 記録抑制の判定のみ。
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		return 'customize_save' === $action || doing_action( 'customize_save_after' );
	}

	/**
	 * 配列同士で値が変わったトップレベルキー一覧（最大20件）。
	 *
	 * @param mixed $old 旧値。
	 * @param mixed $new 新値。
	 * @return string[]
	 */
	private static function changed_keys( $old, $new ) {
		$old = is_array( $old ) ? $old : array();
		$new = is_array( $new ) ? $new : array();
		$keys = array();
		foreach ( array_unique( array_merge( array_keys( $old ), array_keys( $new ) ) ) as $key ) {
			$old_value = isset( $old[ $key ] ) ? $old[ $key ] : null;
			$new_value = isset( $new[ $key ] ) ? $new[ $key ] : null;
			if ( $old_value !== $new_value ) {
				$keys[] = (string) $key;
			}
			if ( count( $keys ) >= 20 ) {
				break;
			}
		}
		return $keys;
	}

	/**
	 * option値の要約（スカラーはそのまま、配列はJSON化して切り詰め）。
	 *
	 * @param mixed $value 値。
	 * @return string
	 */
	private static function option_value_summary( $value ) {
		if ( null === $value ) {
			return '';
		}
		if ( is_bool( $value ) ) {
			return $value ? '1' : '0';
		}
		if ( is_scalar( $value ) ) {
			$str = (string) $value;
		} else {
			$str = (string) wp_json_encode( $value, JSON_UNESCAPED_UNICODE );
		}
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $str ) > 200 ) {
			$str = mb_substr( $str, 0, 200 ) . '…';
		} elseif ( strlen( $str ) > 200 ) {
			$str = substr( $str, 0, 200 ) . '…';
		}
		return $str;
	}

	/* ---------------------------------------------------------------
	 * メニュー・カスタマイザー
	 * ------------------------------------------------------------- */

	/**
	 * @param int   $menu_id   メニューID。
	 * @param array $menu_data メニューデータ。
	 */
	public static function on_create_nav_menu( $menu_id, $menu_data = array() ) {
		self::record_menu( 'menu_created', (int) $menu_id );
	}

	/**
	 * メニュー更新。項目の追加・並び替え・位置変更もここに集約される
	 * （nav_menu_item 投稿自体は投稿カテゴリで記録しない）。
	 *
	 * @param int   $menu_id   メニューID。
	 * @param array $menu_data メニューデータ。
	 */
	public static function on_update_nav_menu( $menu_id, $menu_data = array() ) {
		$menu_id = (int) $menu_id;
		// 位置変更などで同一リクエスト内に複数回呼ばれても1件だけ。
		if ( isset( self::$logged_menus[ $menu_id ] ) ) {
			return;
		}
		self::$logged_menus[ $menu_id ] = true;
		self::record_menu( 'menu_updated', $menu_id );
	}

	/**
	 * @param int $menu_id メニューID（削除後なので名前は取れない場合がある）。
	 */
	public static function on_delete_nav_menu( $menu_id ) {
		self::record_menu( 'menu_deleted', (int) $menu_id );
	}

	/**
	 * @param string $action  操作キー。
	 * @param int    $menu_id メニューID。
	 */
	private static function record_menu( $action, $menu_id ) {
		$menu = wp_get_nav_menu_object( $menu_id );
		$name = $menu ? (string) $menu->name : '';
		WeBlock_Activity_Log::record(
			'menu',
			$action,
			'nav_menu',
			$menu_id,
			$name,
			array(
				'menu_id'   => $menu_id,
				'menu_name' => $name,
				'locations' => array_keys( array_filter( (array) get_nav_menu_locations(), function ( $id ) use ( $menu_id ) {
					return (int) $id === $menu_id;
				} ) ),
			)
		);
	}

	/**
	 * カスタマイザー保存。変更された設定IDだけを残し、値は記録しない
	 * （APIキー等の設定値が混ざる可能性があるため）。
	 *
	 * @param WP_Customize_Manager $manager カスタマイザーマネージャー。
	 */
	public static function on_customize_save( $manager ) {
		$setting_ids = array();
		if ( $manager instanceof WP_Customize_Manager ) {
			$values = $manager->unsanitized_post_values();
			if ( is_array( $values ) ) {
				foreach ( array_keys( $values ) as $key ) {
					$key = (string) $key;
					if ( in_array( $key, array( 'customize_messenger_channel', 'customize_changeset_uuid' ), true ) ) {
						continue;
					}
					$setting_ids[] = $key;
					if ( count( $setting_ids ) >= 50 ) {
						break;
					}
				}
			}
		}
		$theme = wp_get_theme();
		WeBlock_Activity_Log::record(
			'menu',
			'customizer_saved',
			'customizer',
			0,
			$theme->exists() ? (string) $theme->get( 'Name' ) : '',
			array(
				'stylesheet'  => get_stylesheet(),
				'setting_ids' => $setting_ids,
			)
		);
	}
}
