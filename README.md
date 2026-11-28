# Brother Baseline

Security defaults every Brother Creative site shares, as one must-use plugin
(ENG-15). Fixed here once and released, never edited in a project.

## Modules

| ID | What it does | Standard |
| --- | --- | --- |
| `password-policy` | Passwords need 12 characters and are rejected if Have I Been Pwned lists them; only the first five characters of the SHA-1 hash are sent. If the check can't be reached, the password is allowed. | SEC-03 |
| `two-factor-required` | Administrators must set up the Two Factor plugin (authenticator app and backup codes) before using the admin. Warns if the plugin is missing. | SEC-03 |
| `xml-rpc-off` | XML-RPC and pingback headers off. | SEC-06 |
| `user-enumeration-blocked` | `?author=` and the REST users endpoint closed to visitors; no users sitemap. | SEC-03 |
| `code-editing-locked` | `DISALLOW_FILE_EDIT` everywhere and `DISALLOW_FILE_MODS` on production, unless `wp-config.php` sets them. | ENG-01 |

## Install on a site

In the site's `composer.json`:

```json
{
  "repositories": [
    { "type": "vcs", "url": "git@github.com:brother-creative-agency/wp-baseline.git" }
  ],
  "require": { "brother/wp-baseline": "^0.1" },
  "extra": {
    "installer-paths": {
      "wp-content/mu-plugins/{$name}/": ["type:wordpress-muplugin"]
    }
  }
}
```

Then `wp-content/mu-plugins/brother-loader.php` requires
`brother-baseline/plugin.php` (WordPress doesn't load subfolders on its own).
The site also needs the Two Factor plugin from WPackagist
(`wpackagist-plugin/two-factor`).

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
