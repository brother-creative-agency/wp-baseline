<?php

namespace Brother\Baseline;

interface Module {

	public function id(): string;

	public function register(): void;
}
