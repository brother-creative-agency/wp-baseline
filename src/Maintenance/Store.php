<?php
/**
 * The writes a maintenance task can make. WordPressStore is the real one; the
 * tests use an in-memory one.
 *
 * @package Brother\Baseline
 */

namespace Brother\Baseline\Maintenance;

interface Store {

	/**
	 * @param list<string> $fields
	 * @return array<string, mixed>|null Null when there is no such post.
	 */
	public function post( int $id, array $fields ): ?array;

	/**
	 * @param array<string, mixed> $fields
	 */
	public function update_post( int $id, array $fields ): void;

	/**
	 * @param array<string, mixed> $fields
	 */
	public function insert_post( array $fields ): int;

	/**
	 * Deletes for good, skipping the trash; attachments take their files.
	 */
	public function delete_post( int $id ): void;

	/**
	 * @return list<mixed>|null Null when the key isn't set.
	 */
	public function meta( int $post_id, string $key ): ?array;

	/**
	 * Replaces every value of the key.
	 *
	 * @param list<mixed> $values
	 */
	public function set_meta( int $post_id, string $key, array $values ): void;

	public function delete_meta( int $post_id, string $key ): void;

	/**
	 * @return array{0: bool, 1: mixed} Whether the option exists, and its value.
	 */
	public function option( string $name ): array;

	public function set_option( string $name, mixed $value ): void;

	public function delete_option( string $name ): void;

	public function attach_file( string $path, int $parent_id, string $title ): int;
}
