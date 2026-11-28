<?php

declare(strict_types=1);

namespace Brother\Baseline\Modules;

use Brother\Baseline\Module;

final class CodeEditingLocked implements Module {

	public function id(): string {
		return 'code-editing-locked';
	}

	public function register(): void {
		if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
			define( 'DISALLOW_FILE_EDIT', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- core's own constant, set on purpose.
		}
		if ( 'production' === wp_get_environment_type() && ! defined( 'DISALLOW_FILE_MODS' ) ) {
			define( 'DISALLOW_FILE_MODS', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- core's own constant, set on purpose.
		}
		add_action( 'admin_notices', array( $this, 'notice' ) );
	}

	public function notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || 'plugins' !== $screen->id || wp_is_file_mod_allowed( 'brother_baseline_notice' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p>%s</p></div>',
			esc_html__( 'Plugins on this site are installed and updated by your developer, so the site always matches its tested code.', 'brother-baseline' )
		);
	}
}
