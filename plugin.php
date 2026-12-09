<?php
/**
 * Plugin Name: Brother Baseline
 * Description: Defaults every Brother Creative site shares: security modules and the maintenance task runner.
 * Version: 0.2.0
 * Author: Brother Creative Agency
 * License: GPL-2.0-or-later
 * Requires PHP: 8.2
 * Text Domain: brother-baseline
 *
 * @package Brother\Baseline
 */

namespace Brother\Baseline;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = __NAMESPACE__ . '\\';
		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}
		$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

( new Plugin() )->bootstrap();
