<?php
/**
 * Maintenance writes through the WordPress APIs.
 *
 * @package Brother\Baseline
 */

namespace Brother\Baseline\Maintenance;

final class WordPressStore implements Store {

	public function post( int $id, array $fields ): ?array {
		$post = get_post( $id, ARRAY_A );
		if ( ! is_array( $post ) ) {
			return null;
		}
		return array_intersect_key( $post, array_flip( $fields ) );
	}

	/**
	 * wp_update_post, wp_insert_post and the meta functions all unslash what
	 * they're given, which would strip the backslashes from block JSON; so
	 * every value is slashed first.
	 */
	public function update_post( int $id, array $fields ): void {
		$result = wp_update_post( wp_slash( array( 'ID' => $id ) + $fields ), true ); // @phpstan-ignore argument.type (the task's fields; WordPress checks them)
		if ( is_wp_error( $result ) ) {
			throw new \RuntimeException( $result->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI text.
		}
	}

	public function insert_post( array $fields ): int {
		$result = wp_insert_post( wp_slash( $fields ), true ); // @phpstan-ignore argument.type (the task's fields; WordPress checks them)
		if ( is_wp_error( $result ) ) {
			throw new \RuntimeException( $result->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI text.
		}
		return $result;
	}

	public function delete_post( int $id ): void {
		if ( 'attachment' === get_post_type( $id ) ) {
			wp_delete_attachment( $id, true );
		} else {
			wp_delete_post( $id, true );
		}
	}

	public function meta( int $post_id, string $key ): ?array {
		if ( ! metadata_exists( 'post', $post_id, $key ) ) {
			return null;
		}
		$values = get_post_meta( $post_id, $key, false );
		return is_array( $values ) ? array_values( $values ) : array();
	}

	public function set_meta( int $post_id, string $key, array $values ): void {
		delete_post_meta( $post_id, $key );
		foreach ( $values as $value ) {
			add_post_meta( $post_id, $key, wp_slash( $value ) );
		}
	}

	public function delete_meta( int $post_id, string $key ): void {
		delete_post_meta( $post_id, $key );
	}

	public function option( string $name ): array {
		$missing = new \stdClass();
		$value   = get_option( $name, $missing );
		return $value === $missing ? array( false, null ) : array( true, $value );
	}

	public function set_option( string $name, mixed $value ): void {
		update_option( $name, $value );
	}

	public function delete_option( string $name ): void {
		delete_option( $name );
	}

	public function attach_file( string $path, int $parent_id, string $title ): int {
		if ( ! is_readable( $path ) ) {
			throw new \RuntimeException( sprintf( 'Cannot read %s.', $path ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI text.
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// Sideloading moves its file, so it gets a copy and the task keeps the original.
		$copy = wp_tempnam( basename( $path ) );
		copy( $path, $copy );
		$id = media_handle_sideload(
			array(
				'name'     => basename( $path ),
				'tmp_name' => $copy,
			),
			$parent_id,
			$title
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $copy );
			throw new \RuntimeException( $id->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI text.
		}
		return $id;
	}
}
