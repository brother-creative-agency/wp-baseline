<?php

declare(strict_types=1);

namespace Brother\Baseline\Modules;

use Brother\Baseline\Module;
use WP;

final class UserEnumerationBlocked implements Module {

	public function id(): string {
		return 'user-enumeration-blocked';
	}

	public function register(): void {
		add_action( 'parse_request', array( $this, 'block_author_query' ) );
		add_filter( 'rest_endpoints', array( $this, 'hide_user_endpoints' ) );
		add_filter( 'wp_sitemaps_add_provider', array( $this, 'drop_user_sitemap' ), 10, 2 );
	}

	public function block_author_query( WP $wp ): void {
		if ( is_admin() || is_user_logged_in() || ! isset( $wp->query_vars['author'] ) ) {
			return;
		}
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}

	/**
	 * @param array<string, mixed> $endpoints
	 * @return array<string, mixed>
	 */
	public function hide_user_endpoints( array $endpoints ): array {
		if ( is_user_logged_in() ) {
			return $endpoints;
		}
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		return $endpoints;
	}

	public function drop_user_sitemap( mixed $provider, string $name ): mixed {
		return 'users' === $name ? false : $provider;
	}
}
