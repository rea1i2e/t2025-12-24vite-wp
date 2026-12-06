<?php

declare(strict_types=1);
defined('ABSPATH') || exit;

/**
 * Vite ヘルパー
 *
 * =========================================
 * 使い方（例）
 * =========================================
 *
 * ▼ フォントのURL解決（preload用など）
 *   ty_vite_asset_url('src/assets/fonts/NotoSansJP-VF.woff2')
 *
 * ▼ 画像のURL解決
 *   ty_theme_image_url('demo/dummy1.jpg')
 *   ※開発中、本番の判定とパスの解決はこのファイルで行う
 *   ※img, pictureタグの出力は、func-images.phpで扱う
 * 
 * ▼ JS/CSS の enqueue（通常は func-vite-assets.php で自動実行）
 *   ty_enqueue_vite_script_entry('src/assets/js/main.js', 'ty');
 *   ty_enqueue_vite_style_entry('src/assets/sass/style.scss', 'ty');
 */

/**
 * Vite が書き出す hot ファイル（テーマ直下 vite.hot）。
 * 1行目: https?://localhost:PORT / 2行目: 書き出した dev サーバーの PID（PHP では使わない）。
 * 固定 5173 の誤判定を避けるため、hot があるときだけその URL を使う。
 */
function ty_vite_hot_path(): string
{
	return rtrim(get_stylesheet_directory(), '/') . '/vite.hot';
}

/**
 * hot ファイルから dev server URL を読む。不正・不在なら空文字。
 */
function ty_vite_hot_url(): string
{
	$path = ty_vite_hot_path();
	if (!is_readable($path)) {
		return '';
	}

	$raw = file_get_contents($path);
	if ($raw === false) {
		return '';
	}

	// 2行目以降（PID など）は無視して 1行目だけを URL として扱う
	$lines = preg_split('/\R/', $raw);
	$url = is_array($lines) ? trim((string) ($lines[0] ?? '')) : '';
	if ($url === '') {
		return '';
	}

	// localhost / 127.0.0.1 のみ許可（任意ポート）
	if (!preg_match('#^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/?$#i', $url)) {
		return '';
	}

	return rtrim($url, '/');
}

/**
 * このテーマ用の Vite URL を解決する。
 * 優先: vite.hot →（任意）wp-config 等の TY_VITE_DEV_SERVER → なし（prod）
 * 既定の 5173 ハードコードはしない（他案件の Vite 誤判定を避ける）。
 */
function ty_vite_resolve_dev_server(): string
{
	static $resolved = null;
	if (is_string($resolved)) {
		return $resolved;
	}

	$hot = ty_vite_hot_url();
	if ($hot !== '') {
		$resolved = $hot;
		return $resolved;
	}

	if (defined('TY_VITE_DEV_SERVER') && is_string(TY_VITE_DEV_SERVER) && TY_VITE_DEV_SERVER !== '') {
		$resolved = rtrim(TY_VITE_DEV_SERVER, '/');
		return $resolved;
	}

	$resolved = '';
	return $resolved;
}

// 開発中かどうかを判定（このテーマの hot または明示定数 + 到達確認）
function ty_vite_is_dev(): bool
{
	$dev_server = ty_vite_resolve_dev_server();
	if ($dev_server === '') {
		return false;
	}

	$health_url = $dev_server . '/@vite/client';
	// HEAD は Vite の仮想モジュール (/@vite/client) で 404 になることがあるため GET で確認する
	$response = wp_remote_get($health_url, ['timeout' => 0.25, 'sslverify' => false]);
	// 他案件の Vite がポートを占有して 404 を返す場合がある。2xx のみ開発中とみなす
	$code = (int) wp_remote_retrieve_response_code($response);
	return !is_wp_error($response) && $code >= 200 && $code < 300;
}

// Vite dev server のベースURLを返す（末尾スラッシュなし）
function ty_vite_dev_server(): string
{
	return ty_vite_resolve_dev_server();
}

// dist ディレクトリのURLを返す
function ty_vite_dist_url(): string
{
	return rtrim(get_stylesheet_directory_uri(), '/') . '/dist';
}

// dist ディレクトリの実ファイルパスを返す
function ty_vite_dist_path(): string
{
	return rtrim(get_stylesheet_directory(), '/') . '/dist';
}

// Vite の manifest.json の実ファイルパスを返す（出力先の差分を吸収）
function ty_vite_manifest_path(): string
{
	$path = ty_vite_dist_path() . '/.vite/manifest.json';
	if (file_exists($path)) return $path;
	return ty_vite_dist_path() . '/manifest.json';
}

// Vite の manifest.json を読み込み、エントリキー -> メタ情報配列を返す（1リクエスト内キャッシュ）
function ty_vite_manifest_map(): array
{
	static $cache = null;
	if (is_array($cache)) return $cache;

	$manifest_path = ty_vite_manifest_path();
	if (!file_exists($manifest_path)) {
		$cache = [];
		return $cache;
	}

	$raw = file_get_contents($manifest_path);
	if ($raw === false) {
		$cache = [];
		return $cache;
	}

	$manifest = json_decode($raw, true);
	if (!is_array($manifest)) {
		$cache = [];
		return $cache;
	}

	$cache = $manifest;
	return $cache;
}

// manifest.json を使って任意アセットのURLを解決する（dev/prod を吸収）
function ty_vite_asset_url(string $entry): string
{
	$entry = ltrim($entry, '/');

	if (ty_vite_is_dev()) {
		return ty_vite_dev_server() . '/' . $entry;
	}

	$manifest = ty_vite_manifest_map();
	if (!isset($manifest[$entry]) || !is_array($manifest[$entry])) return '';

	$data = $manifest[$entry];
	if (!isset($data['file']) || !is_string($data['file'])) return '';

	return ty_vite_dist_url() . '/' . ltrim($data['file'], '/');
}

// theme-assets.json の実ファイルパスを返す
function ty_vite_theme_assets_path(): string
{
	return ty_vite_dist_path() . '/theme-assets.json';
}

// theme-build-config.json の実ファイルパスを返す（ビルド時の imageAltFormats 等）
function ty_vite_theme_build_config_path(): string
{
	return ty_vite_dist_path() . '/theme-build-config.json';
}

// theme-build-config.json を読み込む（1リクエスト内キャッシュ）
function ty_vite_theme_build_config(): array
{
	static $cache = null;
	if (is_array($cache)) {
		return $cache;
	}

	$config_path = ty_vite_theme_build_config_path();
	if (!file_exists($config_path)) {
		$cache = [];
		return $cache;
	}

	$raw = file_get_contents($config_path);
	if ($raw === false) {
		$cache = [];
		return $cache;
	}

	$decoded = json_decode($raw, true);
	$cache = is_array($decoded) ? $decoded : [];
	return $cache;
}

// theme-assets.json を読み込み、srcパス -> エントリ（文字列または array file, width?, height?）のマッピングを返す（1リクエスト内キャッシュ）
function ty_vite_theme_assets_map(): array
{
	static $cache = null;
	if (is_array($cache)) return $cache;

	$mapPath = ty_vite_theme_assets_path();
	if (!file_exists($mapPath)) {
		$cache = [];
		return $cache;
	}

	$raw = file_get_contents($mapPath);
	if ($raw === false) {
		$cache = [];
		return $cache;
	}

	$map = json_decode($raw, true);
	if (!is_array($map)) {
		$cache = [];
		return $cache;
	}

	$out = [];
	foreach ($map as $k => $v) {
		if (!is_string($k)) continue;
		// 値は文字列（従来の dist 相対パス）または配列 { file, width?, height? } のいずれか
		if (is_string($v) || (is_array($v) && isset($v['file']) && is_string($v['file']))) {
			$out[$k] = $v;
		}
	}

	$cache = $out;
	return $cache;
}

// theme-assets マップから dist 相対パス（文字列）を返す。エントリが無いか不正なら空文字。
function ty_vite_theme_asset_dist_rel(string $srcPath): string
{
	$srcPath = ltrim($srcPath, '/');
	$map = ty_vite_theme_assets_map();
	if (!isset($map[$srcPath])) return '';

	$v = $map[$srcPath];
	if (is_string($v)) return $v;
	if (is_array($v) && isset($v['file']) && is_string($v['file'])) {
		return $v['file'];
	}
	return '';
}

// テーマアセットの URL を解決する（PHP 側でビルド後のファイル名を知る必要がある場合用）
function ty_theme_asset_url(string $srcPath): string
{
	$srcPath = ltrim($srcPath, '/');

	if (ty_vite_is_dev()) {
		return ty_vite_dev_server() . '/' . $srcPath;
	}

	$rel = ty_vite_theme_asset_dist_rel($srcPath);
	if ($rel === '') return '';

	return ty_vite_dist_url() . '/' . ltrim($rel, '/');
}

// `src/assets/images/**` 配下のテーマ画像 URL を解決する
function ty_theme_image_url(string $pathUnderImages): string
{
	$pathUnderImages = ltrim($pathUnderImages, '/');
	return ty_theme_asset_url('src/assets/images/' . $pathUnderImages);
}

// theme-assets.json に含まれる画像寸法を返す。無い場合は width/height を null で返す（getimagesize フォールバック用）
function ty_theme_image_dimensions(string $pathUnderImages): array
{
	$pathUnderImages = ltrim($pathUnderImages, '/');
	$key = 'src/assets/images/' . $pathUnderImages;
	$map = ty_vite_theme_assets_map();
	if (!isset($map[$key]) || !is_array($map[$key])) {
		return ['width' => null, 'height' => null];
	}
	$v = $map[$key];
	$w = isset($v['width']) && is_numeric($v['width']) ? (int) $v['width'] : null;
	$h = isset($v['height']) && is_numeric($v['height']) ? (int) $v['height'] : null;
	return ['width' => $w, 'height' => $h];
}

// wp_enqueue_* の第4引数（ver）。useFileHash 時はファイル名でキャッシュ破棄するため null、それ以外は filemtime
function ty_vite_enqueue_version(string $file_path): ?string
{
	$cfg = ty_vite_theme_build_config();
	if (!empty($cfg['useFileHash'])) {
		return null;
	}

	return file_exists($file_path) ? (string) filemtime($file_path) : null;
}

// Vite クライアントを enqueue（dev のみ）
function ty_enqueue_vite_client(string $handle = 'ty'): void
{
	if (!ty_vite_is_dev()) return;

	$dev = ty_vite_dev_server();
	wp_enqueue_script(
		$handle . '-vite-client',
		$dev . '/@vite/client',
		[],
		null,
		['in_footer' => false]
	);
	wp_script_add_data($handle . '-vite-client', 'type', 'module');
}

// Vite のモジュールエントリ（JS）を enqueue（dev/prod）
function ty_enqueue_vite_script_entry(string $entry, string $handle = 'ty'): void
{
	if (ty_vite_is_dev()) {
		ty_enqueue_vite_client($handle);
		$dev = ty_vite_dev_server();

		wp_enqueue_script(
			$handle . '-vite-entry',
			$dev . '/' . ltrim($entry, '/'),
			[],
			null,
			['in_footer' => false]
		);
		wp_script_add_data($handle . '-vite-entry', 'type', 'module');
		return;
	}

	$manifest_path = ty_vite_manifest_path();
	if (!file_exists($manifest_path)) {
		return;
	}

	$manifest_raw = file_get_contents($manifest_path);
	if ($manifest_raw === false) return;

	$manifest = json_decode($manifest_raw, true);
	if (!is_array($manifest) || !isset($manifest[$entry]) || !is_array($manifest[$entry])) {
		return;
	}

	$dist_url = ty_vite_dist_url();
	$entry_data = $manifest[$entry];

	// JS エントリから import される CSS（例: ライブラリCSS）
	if (isset($entry_data['css']) && is_array($entry_data['css'])) {
		foreach ($entry_data['css'] as $i => $css_file) {
			if (!is_string($css_file)) continue;
			$css_path = ty_vite_dist_path() . '/' . ltrim($css_file, '/');
			wp_enqueue_style(
				$handle . '-script-style-' . $i,
				$dist_url . '/' . ltrim($css_file, '/'),
				[],
				ty_vite_enqueue_version($css_path)
			);
		}
	}

	// JS 本体
	if (!isset($entry_data['file']) || !is_string($entry_data['file'])) return;
	$js_path = ty_vite_dist_path() . '/' . ltrim($entry_data['file'], '/');
	wp_enqueue_script(
		$handle . '-script',
		$dist_url . '/' . ltrim($entry_data['file'], '/'),
		[],
		ty_vite_enqueue_version($js_path),
		['in_footer' => false]
	);
	wp_script_add_data($handle . '-script', 'type', 'module');
}

// Vite のスタイルエントリ（CSS）を enqueue（dev/prod）
function ty_enqueue_vite_style_entry(string $entry, string $handle = 'ty'): void
{
	if (ty_vite_is_dev()) {
		ty_enqueue_vite_client($handle);
		$dev = ty_vite_dev_server();
		wp_enqueue_style(
			$handle . '-vite-style',
			$dev . '/' . ltrim($entry, '/'),
			[],
			null
		);
		return;
	}

	$manifest_path = ty_vite_manifest_path();
	if (!file_exists($manifest_path)) return;

	$manifest_raw = file_get_contents($manifest_path);
	if ($manifest_raw === false) return;

	$manifest = json_decode($manifest_raw, true);
	if (!is_array($manifest) || !isset($manifest[$entry]) || !is_array($manifest[$entry])) return;

	$dist_url = ty_vite_dist_url();
	$entry_data = $manifest[$entry];

	if (!isset($entry_data['file']) || !is_string($entry_data['file'])) return;
	$css_path = ty_vite_dist_path() . '/' . ltrim($entry_data['file'], '/');
	wp_enqueue_style(
		$handle . '-style',
		$dist_url . '/' . ltrim($entry_data['file'], '/'),
		[],
		ty_vite_enqueue_version($css_path)
	);
}
