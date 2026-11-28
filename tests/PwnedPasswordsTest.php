<?php

declare(strict_types=1);

namespace Brother\Baseline\Tests;

use Brother\Baseline\PwnedPasswords;
use PHPUnit\Framework\TestCase;

final class PwnedPasswordsTest extends TestCase {

	public function test_finds_a_listed_suffix(): void {
		$body = "0018A45C4D1DEF81644B54AB7F969B88D65:1\r\n1E4C9B93F3F0682250B6CF8331B7EE68FD8:3861493\r\n";
		$this->assertTrue( PwnedPasswords::range_contains( $body, '1e4c9b93f3f0682250b6cf8331b7ee68fd8' ) );
	}

	public function test_ignores_padding_entries_with_zero_count(): void {
		$body = "1E4C9B93F3F0682250B6CF8331B7EE68FD8:0\r\n";
		$this->assertFalse( PwnedPasswords::range_contains( $body, '1E4C9B93F3F0682250B6CF8331B7EE68FD8' ) );
	}

	public function test_misses_an_unlisted_suffix(): void {
		$body = "0018A45C4D1DEF81644B54AB7F969B88D65:1\r\n";
		$this->assertFalse( PwnedPasswords::range_contains( $body, '1E4C9B93F3F0682250B6CF8331B7EE68FD8' ) );
	}
}
