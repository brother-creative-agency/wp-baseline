<?php

namespace Brother\Baseline\Tests;

use Brother\Baseline\Maintenance\Run;
use PHPUnit\Framework\TestCase;

final class MaintenanceRunTest extends TestCase {

	public function test_a_dry_run_changes_nothing(): void {
		$store  = $this->store();
		$before = clone $store;
		$run    = new Run( $store, true );

		$this->change_everything( $run );

		$this->assertEquals( $before, $store );
		$this->assertSame( array(), $run->undo_log() );
		$this->assertStringStartsWith( 'Would update post 1', $run->lines()[0] );
	}

	public function test_undo_puts_back_everything_a_run_changed(): void {
		$store  = $this->store();
		$before = clone $store;
		$run    = new Run( $store, false );

		$this->change_everything( $run );
		$this->assertSame( 'New', $store->posts[1]['post_content'] );
		$this->assertCount( 3, $store->posts );

		$undo = json_decode( (string) json_encode( $run->undo_log() ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- no WordPress in unit tests; the undo file goes through JSON.
		$this->assertIsArray( $undo );
		/** @var list<array<string, mixed>> $undo */
		( new Run( $store, false ) )->undo( $undo );

		$this->assertEquals( $before->posts, $store->posts );
		$this->assertEquals( $before->meta, $store->meta );
		$this->assertEquals( $before->options, $store->options );
	}

	public function test_updating_a_missing_post_stops_the_run(): void {
		$this->expectException( \RuntimeException::class );
		( new Run( $this->store(), false ) )->update_post( 99, array( 'post_content' => 'New' ) );
	}

	private function change_everything( Run $run ): void {
		$run->update_post(
			1,
			array(
				'post_content' => 'New',
				'post_status'  => 'draft',
			)
		);
		$run->set_meta( 1, 'theme', 'v2' );
		$run->set_meta( 1, 'subnav', 'none' );
		$run->delete_meta( 1, 'legacy' );
		$run->set_option( 'flag', 'on' );
		$run->delete_option( 'old' );
		$run->set_meta( $run->attach_file( '/tmp/photo.webp', 1, 'Photo' ), 'seed_file', 'photo.webp' );
		$run->create_post( array( 'post_title' => 'Draft' ) );
	}

	private function store(): MemoryStore {
		$store           = new MemoryStore();
		$store->posts[1] = array(
			'post_content' => 'Old',
			'post_status'  => 'publish',
			'post_title'   => 'About',
		);
		$store->meta[1]  = array(
			'subnav' => array( 'auto' ),
			'legacy' => array( 'a', 'b' ),
		);
		$store->options  = array( 'old' => array( 'kept' => true ) );
		return $store;
	}
}
