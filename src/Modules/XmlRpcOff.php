<?php

declare(strict_types=1);

namespace Brother\Baseline\Modules;

use Brother\Baseline\Module;

final class XmlRpcOff implements Module {

	public function id(): string {
		return 'xml-rpc-off';
	}

	public function register(): void {
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'xmlrpc_methods', '__return_empty_array' );
		add_filter( 'wp_headers', array( $this, 'remove_pingback_header' ) );
		remove_action( 'wp_head', 'rsd_link' );
	}

	/**
	 * @param array<string, string> $headers
	 * @return array<string, string>
	 */
	public function remove_pingback_header( array $headers ): array {
		unset( $headers['X-Pingback'] );
		return $headers;
	}
}
