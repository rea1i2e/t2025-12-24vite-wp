<?php

declare(strict_types=1);
defined('ABSPATH') || exit;

/**
 * WordPressバージョン情報の削除
 *
 * `<head>` タグ内に出力されるWordPressのバージョン情報を削除する
 * これにより、攻撃者がWordPressのバージョンを特定しにくくなり、
 * 脆弱性を狙った攻撃を防ぐ
 *
 * @see https://digitalnavi.net/wordpress/6921/
 */
remove_action('wp_head', 'wp_generator');

/**
 * ユーザー名（slug）を一般の訪問者に見せない（4経路）
 *
 * 1. REST API の users（/wp-json/wp/v2/users とその個別・/me 以外）:
 *    他人の投稿を編集できる権限（edit_others_posts）がなければ出さない。
 * 2. 投稿者アーカイブ（/?author=N・/author/ユーザー名/）: 404 にする。
 *    ?author=N が /author/ユーザー名/ へ転送され、ユーザー名が分かるのも止める。
 * 3. wp-sitemap.xml の users（/wp-sitemap-users-1.xml）: 出さない。
 * 4. oEmbed: 応答の author_name・author_url を出さない。
 *
 * @see ナレッジ wiki/wordpress-security-baseline.md
 */
function ty_restrict_rest_users(array $endpoints): array
{
	if (current_user_can('edit_others_posts')) {
		return $endpoints;
	}
	foreach (array_keys($endpoints) as $ty_route) {
		if (preg_match('~^/wp/v2/users(/|$)~', (string) $ty_route) && !str_starts_with((string) $ty_route, '/wp/v2/users/me')) {
			unset($endpoints[$ty_route]);
		}
	}
	return $endpoints;
}
add_filter('rest_endpoints', 'ty_restrict_rest_users');

function ty_block_author_archive(): void
{
	if (is_author() || (isset($_GET['author']) && $_GET['author'] !== '')) {
		global $wp_query;
		$wp_query->set_404();
		status_header(404);
		nocache_headers();
		include get_query_template('404');
		exit;
	}
}
add_action('template_redirect', 'ty_block_author_archive', 0);

/** ?author=N を /author/ユーザー名/ へ転送するカノニカル処理を止める（ユーザー名が URL に出るため） */
function ty_no_author_canonical($redirect_url)
{
	if (is_author() || (isset($_GET['author']) && $_GET['author'] !== '')) {
		return false;
	}
	return $redirect_url;
}
add_filter('redirect_canonical', 'ty_no_author_canonical');

function ty_remove_users_sitemap($provider, string $name)
{
	return $name === 'users' ? false : $provider;
}
add_filter('wp_sitemaps_add_provider', 'ty_remove_users_sitemap', 10, 2);

/**
 * users プロバイダを外したあと、WP 本体の render_sitemaps は !provider で return するだけで
 * 404 にしない（WP 7.0）。直 URL が front の HTML 200 になるため、明示的に 404 にする。
 */
function ty_404_users_sitemap(): void
{
	if (get_query_var('sitemap') !== 'users') {
		return;
	}
	global $wp_query;
	$wp_query->set_404();
	status_header(404);
	nocache_headers();
	include get_query_template('404');
	exit;
}
add_action('template_redirect', 'ty_404_users_sitemap', 11);

/**
 * @param array<string, mixed> $data
 * @return array<string, mixed>
 */
function ty_strip_oembed_author(array $data): array
{
	unset($data['author_name'], $data['author_url']);
	return $data;
}
add_filter('oembed_response_data', 'ty_strip_oembed_author', 10, 2);
