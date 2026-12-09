<?php
/**
 * Registers `wp <project> maintenance` for a project's maintenance folder.
 * Called from the project's core plugin:
 *
 *     \Brother\Baseline\Maintenance\Maintenance::register( 'acme', __DIR__ . '/maintenance' );
 *
 * @package Brother\Baseline
 */

namespace Brother\Baseline\Maintenance;

final class Maintenance {

	public static function register( string $project, string $dir ): void {
		if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! class_exists( \WP_CLI::class ) ) {
			return;
		}
		if ( ! apply_filters( 'brother_baseline_module_enabled', true, 'maintenance-tasks' ) ) {
			return;
		}
		\WP_CLI::add_command( "{$project} maintenance", new Command( $dir, new WordPressStore() ) );
	}
}
