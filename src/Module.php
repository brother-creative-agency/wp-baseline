<?php

declare(strict_types=1);

namespace Brother\Baseline;

interface Module {

	public function id(): string;

	public function register(): void;
}
