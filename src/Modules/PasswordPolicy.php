<?php

declare(strict_types=1);

namespace Brother\Baseline\Modules;

use Brother\Baseline\Module;
use Brother\Baseline\PwnedPasswords;
use WP_Error;

final class PasswordPolicy implements Module {

	public const MINIMUM_LENGTH = 12;

	public function __construct( private readonly PwnedPasswords $pwned ) {
	}

	public function id(): string {
		return 'password-policy';
	}

	public function register(): void {
		add_action( 'user_profile_update_errors', array( $this, 'check_profile' ), 10, 1 );
		add_action( 'validate_password_reset', array( $this, 'check_reset' ), 10, 1 );
	}

	public function check_profile( WP_Error $errors ): void {
		$this->check( $errors, $this->submitted( 'pass1' ) );
	}

	public function check_reset( WP_Error $errors ): void {
		$this->check( $errors, $this->submitted( 'pass1' ) );
	}

	public function problem( string $password ): ?string {
		if ( mb_strlen( $password ) < self::MINIMUM_LENGTH ) {
			return sprintf(
				/* translators: %d: minimum number of characters. */
				__( 'Passwords need at least %d characters.', 'brother-baseline' ),
				self::MINIMUM_LENGTH
			);
		}
		if ( $this->pwned->is_breached( $password ) ) {
			return __( 'This password has appeared in a data breach. Please choose a different one.', 'brother-baseline' );
		}
		return null;
	}

	private function check( WP_Error $errors, string $password ): void {
		if ( '' === $password ) {
			return;
		}
		$problem = $this->problem( $password );
		if ( null !== $problem ) {
			$errors->add( 'brother_baseline_password', $problem );
		}
	}

	private function submitted( string $field ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- core checks the nonce first; a password is checked exactly as typed.
		$value = isset( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : '';
		return is_string( $value ) ? $value : '';
	}
}
