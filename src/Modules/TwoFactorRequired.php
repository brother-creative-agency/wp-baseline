<?php

declare(strict_types=1);

namespace Brother\Baseline\Modules;

use Brother\Baseline\Module;
use WP_User;

final class TwoFactorRequired implements Module {

	public const ROLES = array( 'administrator' );

	public function id(): string {
		return 'two-factor-required';
	}

	public function register(): void {
		add_action( 'admin_init', array( $this, 'enforce' ) );
		add_action( 'admin_notices', array( $this, 'notice' ) );
	}

	public function enforce(): void {
		if ( ! $this->applies() ) {
			return;
		}
		$user = wp_get_current_user();
		if ( ! $this->required_for( $user ) || $this->uses_two_factor( $user ) || $this->on_profile_screen() ) {
			return;
		}
		wp_safe_redirect( admin_url( 'profile.php#two-factor-options' ) );
		exit;
	}

	public function notice(): void {
		$user = wp_get_current_user();
		if ( ! $this->required_for( $user ) ) {
			return;
		}
		if ( ! $this->plugin_active() ) {
			$this->print_notice( __( 'Two-factor login is required for administrators, but the Two Factor plugin isn\'t active. Ask your developer to install it.', 'brother-baseline' ) );
			return;
		}
		if ( ! $this->uses_two_factor( $user ) ) {
			$this->print_notice( __( 'Set up two-factor login below before using the rest of the admin. Choose an authenticator app and save your backup codes.', 'brother-baseline' ) );
		}
	}

	public function required_for( WP_User $user ): bool {
		return $user->exists() && array() !== array_intersect( self::ROLES, $user->roles );
	}

	private function applies(): bool {
		return $this->plugin_active() && ! wp_doing_ajax() && ! wp_doing_cron() && ! ( defined( 'WP_CLI' ) && WP_CLI );
	}

	private function plugin_active(): bool {
		return class_exists( 'Two_Factor_Core' );
	}

	private function uses_two_factor( WP_User $user ): bool {
		return $this->plugin_active() && \Two_Factor_Core::is_user_using_two_factor( $user->ID );
	}

	private function on_profile_screen(): bool {
		global $pagenow;
		return 'profile.php' === $pagenow;
	}

	private function print_notice( string $message ): void {
		printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( $message ) );
	}
}
