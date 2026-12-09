# Brother Baseline

Defaults every Brother Creative site shares, as one must-use plugin: security
modules and the maintenance task runner. Fixed here once and released, never
edited in a project.

## Modules

| ID | What it does | Standard |
| --- | --- | --- |
| `password-policy` | Passwords need 12 characters and are rejected if Have I Been Pwned lists them; only the first five characters of the SHA-1 hash are sent. If the check can't be reached, the password is allowed. | SEC-03 |
| `xml-rpc-off` | XML-RPC and pingback headers off. | SEC-06 |
| `user-enumeration-blocked` | `?author=` and the REST users endpoint closed to visitors; no users sitemap. | SEC-03 |
| `code-editing-locked` | `DISALLOW_FILE_EDIT` everywhere and `DISALLOW_FILE_MODS` on production, unless `wp-config.php` sets them. | ENG-01 |
| `maintenance-tasks` | `wp <project> maintenance list`, `run` and `undo` for the project's dated content changes: dry runs, undo files, a run record, production refused without a flag, mail and outgoing calls off while running. See below. | ENG-14 |

## Install on a site

In the site's `composer.json`:

```json
{
  "require": { "brother/wp-baseline": "^0.2" },
  "extra": {
    "installer-paths": {
      "wp-content/mu-plugins/brother-baseline/": ["brother/wp-baseline"]
    }
  }
}
```

It comes from Packagist, so `ddev deploy` needs no credentials for it. Then
`wp-content/mu-plugins/brother-loader.php` requires
`brother-baseline/plugin.php` (WordPress doesn't load subfolders on its own),
and git ignores `wp-content/mu-plugins/brother-baseline/`.

## Maintenance tasks (`maintenance-tasks`)

Content changes (seeds, backfills, imports, bulk edits) run by a person
(ENG-14). The project's core plugin registers its folder:

```php
\Brother\Baseline\Maintenance\Maintenance::register( 'acme', __DIR__ . '/maintenance' );
```

Each task is one dated file, `maintenance/2026-12-09-seed-about-page.php`, that
returns a task:

```php
return new class() extends \Brother\Baseline\Maintenance\Task {
	public function description(): string {
		return 'Rebuilds the About page from blocks.';
	}

	public function run( \Brother\Baseline\Maintenance\Run $run ): void {
		$run->update_post( 24, array( 'post_content' => '...' ) );
		$run->set_meta( 24, '_acme_layout', 'v2' );
	}
};
```

A task reads WordPress directly and writes only through `$run`:
`update_post`, `create_post`, `attach_file`, `set_meta`, `delete_meta`,
`set_option`, `delete_option`. That gives every task a dry run and an undo.

```sh
wp acme maintenance list
wp acme maintenance run 2026-12-09-seed-about-page --dry-run
wp acme maintenance run 2026-12-09-seed-about-page
wp acme maintenance undo 2026-12-09-seed-about-page
```

- Production is refused unless `--production` is given.
- Mail and outgoing HTTP are off while a task runs, so nothing reaches a
  payment provider, a mail service or a webhook. A task that must call out
  returns true from `allows_http()`. Projects can turn more off on the
  `brother_baseline_maintenance_started` action.
- What each write replaced goes to an undo file,
  `_wpeprivate/undo/maintenance-<task>-<time>-<random>.json`, readable by its
  owner only, in a folder with deny-all `index.php` and `.htaccess` (the
  `brother_baseline_private_dir` filter moves it). `ddev prune` deletes it
  after two weeks.
- A run is recorded in the `brother_baseline_maintenance_runs` option, so a
  task can't run twice by accident; undo it to run it again. A run that
  stops part way still writes its undo file, and `undo <task> --file=<file>`
  puts it back.

## Turning a module off

Only with a filter in the project's `<project>-core` plugin, and the reason in
`client.yml`:

```php
add_filter(
	'brother_baseline_module_enabled',
	static fn ( bool $enabled, string $id ): bool => 'xml-rpc-off' === $id ? false : $enabled,
	10,
	2
);
```

## Working on it

```sh
composer install
composer check
```

`composer check` runs PHPCS (WordPress Coding Standards), PHPStan at `max` and
PHPUnit. CI runs the same on every pull request. Release by tagging a version
(`v0.1.0`); sites update through Dependabot.
