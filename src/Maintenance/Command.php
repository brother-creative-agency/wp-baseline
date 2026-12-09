<?php
/**
 * `wp <project> maintenance`: lists, runs and undoes the project's maintenance
 * tasks.
 *
 * A run refuses production unless --production is given, turns mail and
 * outgoing HTTP off, writes what it replaced to an undo file in the private
 * folder and records that it ran, so it can't run twice by accident.
 *
 * @package Brother\Baseline
 */

namespace Brother\Baseline\Maintenance;

use WP_CLI;

final class Command {

	public const RUNS_OPTION = 'brother_baseline_maintenance_runs';

	public function __construct(
		private readonly string $dir,
		private readonly Store $store
	) {
	}

	/**
	 * Lists the maintenance tasks and when each ran here.
	 *
	 * @subcommand list
	 */
	public function list_tasks(): void {
		$runs  = $this->runs();
		$items = array();
		foreach ( $this->names() as $name ) {
			$ran     = $runs[ $name ]['ran_at'] ?? '';
			$items[] = array(
				'name'        => $name,
				'ran'         => is_string( $ran ) && '' !== $ran ? $ran : 'no',
				'description' => $this->task( $name )->description(),
			);
		}
		WP_CLI\Utils\format_items( 'table', $items, array( 'name', 'ran', 'description' ) );
	}

	/**
	 * Runs a maintenance task.
	 *
	 * ## OPTIONS
	 *
	 * <name>
	 * : The task's file name, without .php.
	 *
	 * [--dry-run]
	 * : Say what would change and change nothing.
	 *
	 * [--production]
	 * : Required to run on production.
	 *
	 * @param list<string>               $args
	 * @param array<string, string|bool> $assoc_args
	 */
	public function run( array $args, array $assoc_args ): void {
		$name    = $args[0];
		$dry_run = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );
		$this->guard_production( $assoc_args );
		$task = $this->task( $name );

		$runs = $this->runs();
		if ( isset( $runs[ $name ] ) ) {
			WP_CLI::error( sprintf( '%s already ran here on %s. Undo it first to run it again.', $name, self::text( $runs[ $name ]['ran_at'] ?? '' ) ) );
		}

		$this->quiet( $task );
		$run = new Run( $this->store, $dry_run, self::logger() );
		try {
			$task->run( $run );
		} catch ( \Throwable $error ) {
			$file = $dry_run ? '' : $this->write_undo( $name, $run->undo_log() );
			WP_CLI::error( sprintf( '%s stopped: %s%s', $name, $error->getMessage(), '' === $file ? '' : " What it changed is in {$file}; undo it with `undo {$name} --file={$file}`." ) );
		}

		if ( $dry_run ) {
			WP_CLI::success( sprintf( 'Dry run of %s; nothing changed.', $name ) );
			return;
		}
		$file          = $this->write_undo( $name, $run->undo_log() );
		$runs[ $name ] = array(
			'ran_at'    => gmdate( 'Y-m-d H:i' ) . ' UTC',
			'undo_file' => $file,
		);
		$this->store->set_option( self::RUNS_OPTION, $runs );
		WP_CLI::success( sprintf( 'Ran %s. Undo file: %s', $name, $file ) );
	}

	/**
	 * Puts back everything a maintenance task changed.
	 *
	 * ## OPTIONS
	 *
	 * <name>
	 * : The task's file name, without .php.
	 *
	 * [--file=<file>]
	 * : An undo file, for a run that stopped part way.
	 *
	 * [--dry-run]
	 * : Say what would change and change nothing.
	 *
	 * [--production]
	 * : Required to undo on production.
	 *
	 * @param list<string>               $args
	 * @param array<string, string|bool> $assoc_args
	 */
	public function undo( array $args, array $assoc_args ): void {
		$name    = $args[0];
		$dry_run = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );
		$this->guard_production( $assoc_args );
		$runs = $this->runs();
		$file = self::text( $assoc_args['file'] ?? ( $runs[ $name ]['undo_file'] ?? '' ) );
		if ( '' === $file ) {
			WP_CLI::error( sprintf( '%s has no recorded run here.', $name ) );
		}
		$json = is_readable( $file ) ? file_get_contents( $file ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
		$undo = false === $json ? null : json_decode( $json, true );
		if ( ! is_array( $undo ) || ! array_is_list( $undo ) ) {
			WP_CLI::error( sprintf( 'Cannot read the undo file %s.', $file ) );
		}

		$run = new Run( $this->store, $dry_run, self::logger() );
		/** @var list<array<string, mixed>> $undo */
		$run->undo( $undo );
		if ( $dry_run ) {
			WP_CLI::success( sprintf( 'Dry run of undoing %s; nothing changed.', $name ) );
			return;
		}
		unset( $runs[ $name ] );
		$this->store->set_option( self::RUNS_OPTION, $runs );
		WP_CLI::success( sprintf( 'Undid %s.', $name ) );
	}

	/**
	 * @return \Closure(string): void
	 */
	private static function logger(): \Closure {
		return static function ( string $line ): void {
			WP_CLI::log( $line );
		};
	}

	private static function guard_folder( string $dir ): void {
		$guards = array(
			'index.php' => "<?php\n// Silence is golden.\n",
			'.htaccess' => "Require all denied\n",
		);
		foreach ( $guards as $guard => $contents ) {
			if ( ! file_exists( "{$dir}/{$guard}" ) ) {
				file_put_contents( "{$dir}/{$guard}", $contents ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- private folder, CLI only.
			}
		}
	}

	private static function text( mixed $value ): string {
		return is_string( $value ) ? $value : '';
	}

	/**
	 * @param array<string, string|bool> $assoc_args
	 */
	private function guard_production( array $assoc_args ): void {
		if ( 'production' === wp_get_environment_type() && ! WP_CLI\Utils\get_flag_value( $assoc_args, 'production', false ) ) {
			WP_CLI::error( 'This is production. Rehearse on staging, then add --production.' );
		}
	}

	private function quiet( Task $task ): void {
		add_filter( 'pre_wp_mail', '__return_false' );
		if ( ! $task->allows_http() ) {
			add_filter(
				'pre_http_request',
				static fn () => new \WP_Error( 'brother_baseline_maintenance', 'Outgoing HTTP is off while a maintenance task runs.' )
			);
		}
		do_action( 'brother_baseline_maintenance_started', $task );
	}

	private function task( string $name ): Task {
		if ( 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}-[a-z0-9-]+$/', $name ) || ! is_readable( "{$this->dir}/{$name}.php" ) ) {
			WP_CLI::error( sprintf( 'No maintenance task named %s.', $name ) );
		}
		$task = require "{$this->dir}/{$name}.php";
		if ( ! $task instanceof Task ) {
			WP_CLI::error( sprintf( '%s.php must return a maintenance Task.', $name ) );
			exit( 1 );
		}
		return $task;
	}

	/**
	 * @return list<string>
	 */
	private function names(): array {
		$files = glob( "{$this->dir}/[0-9][0-9][0-9][0-9]-*.php" );
		return array_map( static fn ( string $file ): string => basename( $file, '.php' ), false === $files ? array() : $files );
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function runs(): array {
		[ , $runs ] = $this->store->option( self::RUNS_OPTION );
		$valid      = array();
		foreach ( is_array( $runs ) ? $runs : array() as $name => $run ) {
			if ( is_string( $name ) && is_array( $run ) ) {
				$valid[ $name ] = array_filter( $run, 'is_string', ARRAY_FILTER_USE_KEY );
			}
		}
		return $valid;
	}

	/**
	 * @param list<array<string, mixed>> $undo
	 */
	private function write_undo( string $name, array $undo ): string {
		$dir = self::text( apply_filters( 'brother_baseline_private_dir', ABSPATH . '_wpeprivate/undo' ) );
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			WP_CLI::error( sprintf( 'Cannot create %s for the undo file.', $dir ) );
		}
		$dir = untrailingslashit( $dir );
		self::guard_folder( $dir );

		// Undo files hold old content and meta. WP Engine never serves _wpeprivate, but other
		// hosts might serve this folder, so the name can't be guessed and only the owner reads it.
		$file = sprintf( '%s/maintenance-%s-%s-%s.json', $dir, $name, gmdate( 'Ymd-His' ), wp_generate_password( 12, false ) );
		if ( false === file_put_contents( $file, (string) wp_json_encode( $undo, JSON_PRETTY_PRINT ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- private folder, CLI only.
			WP_CLI::error( sprintf( 'Cannot write the undo file %s.', $file ) );
		}
		chmod( $file, 0600 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- private folder, CLI only.
		return $file;
	}
}
