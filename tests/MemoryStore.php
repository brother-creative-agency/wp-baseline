<?php

namespace Brother\Baseline\Tests;

use Brother\Baseline\Maintenance\Store;

final class MemoryStore implements Store {

	/** @var array<int, array<string, mixed>> */
	public array $posts = array();

	/** @var array<int, array<string, list<mixed>>> */
	public array $meta = array();

	/** @var array<string, mixed> */
	public array $options = array();

	private int $next_id = 100;

	public function post( int $id, array $fields ): ?array {
		return isset( $this->posts[ $id ] ) ? array_intersect_key( $this->posts[ $id ], array_flip( $fields ) ) : null;
	}

	public function update_post( int $id, array $fields ): void {
		$this->posts[ $id ] = $fields + $this->posts[ $id ];
	}

	public function insert_post( array $fields ): int {
		$id                 = $this->next_id++;
		$this->posts[ $id ] = $fields;
		return $id;
	}

	public function delete_post( int $id ): void {
		unset( $this->posts[ $id ], $this->meta[ $id ] );
	}

	public function meta( int $post_id, string $key ): ?array {
		return $this->meta[ $post_id ][ $key ] ?? null;
	}

	public function set_meta( int $post_id, string $key, array $values ): void {
		$this->meta[ $post_id ][ $key ] = $values;
	}

	public function delete_meta( int $post_id, string $key ): void {
		unset( $this->meta[ $post_id ][ $key ] );
	}

	public function option( string $name ): array {
		return array_key_exists( $name, $this->options ) ? array( true, $this->options[ $name ] ) : array( false, null );
	}

	public function set_option( string $name, mixed $value ): void {
		$this->options[ $name ] = $value;
	}

	public function delete_option( string $name ): void {
		unset( $this->options[ $name ] );
	}

	public function attach_file( string $path, int $parent_id, string $title ): int {
		return $this->insert_post(
			array(
				'post_type'   => 'attachment',
				'post_title'  => $title,
				'post_parent' => $parent_id,
			)
		);
	}
}
