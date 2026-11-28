<?php
/**
 * Plugin Name: Brother Baseline
 * Description: Security defaults every Brother Creative site shares.
 * Version: 0.1.0
 * Author: Brother Creative Agency
 * Requires PHP: 8.2
 * Text Domain: brother-baseline
 *
 * @package Brother\Baseline
 */

declare(strict_types=1);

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
