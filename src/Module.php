<?php
namespace StrategyLab\Toolkit;

defined( 'ABSPATH' ) || exit;

/** Base class for everything in /modules. See README.md for a full example. */
abstract class Module {

	/** @var string Folder name, set by the loader. */
	public $id = '';

	abstract public function title(): string;

	/** Register hooks here. Runs on plugins_loaded, only while the module is on. */
	abstract public function boot(): void;

	public function description(): string {
		return '';
	}

	public function group(): string {
		return 'General';
	}

	/**
	 * Settings, keyed by name. Each field accepts:
	 * type (checkbox|text|textarea|url|email|number|select|multi), label, help,
	 * default, options (select/multi), client (true = the client may edit it).
	 */
	public function fields(): array {
		return array();
	}

	/** @return mixed */
	final protected function get( string $key ) {
		return Settings::value( $this, $key );
	}
}
