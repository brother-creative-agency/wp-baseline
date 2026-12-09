<?php
/**
 * One run of a maintenance task. Every write goes through here: on a dry run
 * it is only described, and on a real run what it replaced is kept, so the
 * run can be undone without restoring a backup.
 *
 * @package Brother\Baseline
 */

namespace Brother\Baseline\Maintenance;

final class Run {

	/**
	 * What each write replaced, oldest first.
	 *
	 * @var list<array<string, mixed>>
	 */
	private array $undo = array();

	/**
	 * @var list<string>
	 */
	private array $lines = array();

	/**
	 * @param \Closure(string): void|null $logger
	 */
	public function __construct(
		private readonly Store $store,
		private readonly bool $dry_run,
		private readonly ?\Closure $logger = null
	) {
	}

	public function dry_run(): bool {
		return $this->dry_run;
	}

	public function log( string $line ): void {
		$this->lines[] = $line;
		if ( null !== $this->logger ) {
			( $this->logger )( $line );
		}
	}

	/**
	 * @return list<string>
	 */
	public function lines(): array {
		return $this->lines;
	}

	/**
	 * @param array<string, mixed> $fields Post fields, as wp_update_post takes them.
	 */
	public function update_post( int $id, array $fields ): void {
		$before = $this->store->post( $id, array_keys( $fields ) );
		if ( null === $before ) {
			throw new \RuntimeException( sprintf( 'There is no post %d to update.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI text.
		}
		$this->log( sprintf( '%s post %d: %s', $this->verb( 'Update' ), $id, implode( ', ', array_keys( $fields ) ) ) );
		if ( $this->dry_run ) {
			return;
		}
		$this->store->update_post( $id, $fields );
		$this->undo[] = array(
			'op'     => 'post',
			'id'     => $id,
			'fields' => $before,
		);
	}

	/**
	 * @param array<string, mixed> $fields Post fields, as wp_insert_post takes them.
	 * @return int The new post's ID, or 0 on a dry run.
	 */
	public function create_post( array $fields ): int {
		$title = is_string( $fields['post_title'] ?? null ) ? $fields['post_title'] : '';
		$this->log( sprintf( '%s post "%s"', $this->verb( 'Create' ), $title ) );
		if ( $this->dry_run ) {
			return 0;
		}
		$id           = $this->store->insert_post( $fields );
		$this->undo[] = array(
			'op' => 'created',
			'id' => $id,
		);
		return $id;
	}

	/**
	 * Adds a file from disk to the media library.
	 *
	 * @return int The attachment's ID, or 0 on a dry run.
	 */
	public function attach_file( string $path, int $parent_id, string $title ): int {
		$this->log( sprintf( '%s photo %s', $this->verb( 'Add' ), basename( $path ) ) );
		if ( $this->dry_run ) {
			return 0;
		}
		$id           = $this->store->attach_file( $path, $parent_id, $title );
		$this->undo[] = array(
			'op' => 'created',
			'id' => $id,
		);
		return $id;
	}

	public function set_meta( int $post_id, string $key, mixed $value ): void {
		$this->change_meta( $post_id, $key, array( $value ) );
	}

	public function delete_meta( int $post_id, string $key ): void {
		$this->change_meta( $post_id, $key, null );
	}

	public function set_option( string $name, mixed $value ): void {
		$this->change_option( $name, true, $value );
	}

	public function delete_option( string $name ): void {
		$this->change_option( $name, false, null );
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	public function undo_log(): array {
		return $this->undo;
	}

	/**
	 * Puts back what a run replaced, newest first.
	 *
	 * @param list<array<string, mixed>> $undo
	 */
	public function undo( array $undo ): void {
		foreach ( array_reverse( $undo ) as $step ) {
			$id = is_int( $step['id'] ?? null ) ? $step['id'] : 0;
			switch ( $step['op'] ?? '' ) {
				case 'post':
					$fields = array();
					foreach ( is_array( $step['fields'] ?? null ) ? $step['fields'] : array() as $field => $value ) {
						if ( is_string( $field ) ) {
							$fields[ $field ] = $value;
						}
					}
					$this->log( sprintf( '%s post %d', $this->verb( 'Restore' ), $id ) );
					if ( ! $this->dry_run ) {
						$this->store->update_post( $id, $fields );
					}
					break;
				case 'created':
					$this->log( sprintf( '%s post %d', $this->verb( 'Delete' ), $id ) );
					if ( ! $this->dry_run ) {
						$this->store->delete_post( $id );
					}
					break;
				case 'meta':
					$this->restore_meta( $id, is_string( $step['key'] ?? null ) ? $step['key'] : '', $step['values'] ?? null );
					break;
				case 'option':
					$this->restore_option( is_string( $step['name'] ?? null ) ? $step['name'] : '', true === ( $step['exists'] ?? false ), $step['value'] ?? null );
					break;
			}
		}
	}

	/**
	 * @param list<mixed>|null $values Null deletes the key.
	 */
	private function change_meta( int $post_id, string $key, ?array $values ): void {
		$this->log( sprintf( '%s %s on post %d', $this->verb( null === $values ? 'Delete' : 'Set' ), $key, $post_id ) );
		if ( $this->dry_run ) {
			return;
		}
		$before = $this->store->meta( $post_id, $key );
		$this->write_meta( $post_id, $key, $values );
		$this->undo[] = array(
			'op'     => 'meta',
			'id'     => $post_id,
			'key'    => $key,
			'values' => $before,
		);
	}

	private function restore_meta( int $post_id, string $key, mixed $values ): void {
		$this->log( sprintf( '%s %s on post %d', $this->verb( 'Restore' ), $key, $post_id ) );
		if ( ! $this->dry_run ) {
			$this->write_meta( $post_id, $key, is_array( $values ) ? array_values( $values ) : null );
		}
	}

	/**
	 * @param list<mixed>|null $values
	 */
	private function write_meta( int $post_id, string $key, ?array $values ): void {
		if ( null === $values ) {
			$this->store->delete_meta( $post_id, $key );
		} else {
			$this->store->set_meta( $post_id, $key, $values );
		}
	}

	private function change_option( string $name, bool $exists, mixed $value ): void {
		$this->log( sprintf( '%s option %s', $this->verb( $exists ? 'Set' : 'Delete' ), $name ) );
		if ( $this->dry_run ) {
			return;
		}
		[ $existed, $before ] = $this->store->option( $name );
		$this->write_option( $name, $exists, $value );
		$this->undo[] = array(
			'op'     => 'option',
			'name'   => $name,
			'exists' => $existed,
			'value'  => $before,
		);
	}

	private function restore_option( string $name, bool $exists, mixed $value ): void {
		$this->log( sprintf( '%s option %s', $this->verb( 'Restore' ), $name ) );
		if ( ! $this->dry_run ) {
			$this->write_option( $name, $exists, $value );
		}
	}

	private function write_option( string $name, bool $exists, mixed $value ): void {
		if ( $exists ) {
			$this->store->set_option( $name, $value );
		} else {
			$this->store->delete_option( $name );
		}
	}

	private function verb( string $verb ): string {
		return $this->dry_run ? 'Would ' . strtolower( $verb ) : $verb;
	}
}
