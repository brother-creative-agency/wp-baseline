<?php

declare(strict_types=1);

namespace Brother\Baseline;

// Only the first five characters of the password's SHA-1 hash leave the server.
class PwnedPasswords {

	private const ENDPOINT = 'https://api.pwnedpasswords.com/range/';

	public function is_breached( string $password ): bool {
		$hash   = strtoupper( sha1( $password ) );
		$prefix = substr( $hash, 0, 5 );
		$body   = $this->fetch_range( $prefix );
		if ( null === $body ) {
			return false;
		}
		return self::range_contains( $body, substr( $hash, 5 ) );
	}

	public static function range_contains( string $body, string $suffix ): bool {
		$lines = preg_split( '/\R/', $body );
		if ( false === $lines ) {
			return false;
		}
		foreach ( $lines as $line ) {
			[ $candidate, $count ] = array_pad( explode( ':', trim( $line ), 2 ), 2, '0' );
			if ( strtoupper( $candidate ) === strtoupper( $suffix ) && (int) $count > 0 ) {
				return true;
			}
		}
		return false;
	}

	protected function fetch_range( string $prefix ): ?string {
		$response = wp_remote_get(
			self::ENDPOINT . $prefix,
			array(
				'timeout' => 3,
				'headers' => array( 'Add-Padding' => 'true' ),
			)
		);
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}
		return wp_remote_retrieve_body( $response );
	}
}
