<?php

declare(strict_types=1);

namespace Brother\Baseline;

use Brother\Baseline\Modules\CodeEditingLocked;
use Brother\Baseline\Modules\PasswordPolicy;
use Brother\Baseline\Modules\TwoFactorRequired;
use Brother\Baseline\Modules\UserEnumerationBlocked;
use Brother\Baseline\Modules\XmlRpcOff;

final class Plugin {

	/**
	 * @return list<Module>
	 */
	public function modules(): array {
		return array(
			new PasswordPolicy( new PwnedPasswords() ),
			new TwoFactorRequired(),
			new XmlRpcOff(),
			new UserEnumerationBlocked(),
			new CodeEditingLocked(),
		);
	}

	public function bootstrap(): void {
		foreach ( $this->modules() as $module ) {
			if ( $this->enabled( $module ) ) {
				$module->register();
			}
		}
	}

	private function enabled( Module $module ): bool {
		return (bool) apply_filters( 'brother_baseline_module_enabled', true, $module->id() );
	}
}
