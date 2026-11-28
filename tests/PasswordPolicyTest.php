<?php

declare(strict_types=1);

namespace Brother\Baseline\Tests;

use Brother\Baseline\Modules\PasswordPolicy;
use Brother\Baseline\PwnedPasswords;
use PHPUnit\Framework\TestCase;

final class PasswordPolicyTest extends TestCase {

	public function test_rejects_short_passwords(): void {
		$this->assertNotNull( $this->policy( false )->problem( 'short-pass1' ) );
	}

	public function test_rejects_breached_passwords(): void {
		$this->assertNotNull( $this->policy( true )->problem( 'long enough password' ) );
	}

	public function test_accepts_long_unbreached_passwords(): void {
		$this->assertNull( $this->policy( false )->problem( 'long enough password' ) );
	}

	private function policy( bool $breached ): PasswordPolicy {
		$pwned = new class( $breached ) extends PwnedPasswords {

			public function __construct( private readonly bool $breached ) {
			}

			public function is_breached( string $password ): bool {
				return $this->breached;
			}
		};
		return new PasswordPolicy( $pwned );
	}
}
