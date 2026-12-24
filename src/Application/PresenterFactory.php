<?php declare(strict_types=1);

/**
 * This file is part of the Nette Framework (https://nette.org)
 * Copyright (c) 2004 David Grudl (https://davidgrudl.com)
 */

namespace Nette\Application;

use Nette;
use function count, is_array, is_string, strlen;


/**
 * Default presenter loader.
 */
class PresenterFactory implements IPresenterFactory
{
	/** @var array<string, array{string, string, string}>  module => splited mask */
	private array $mapping = [
		'*' => ['App\Presentation\\', '*\\', '**Presenter'],
		'Nette' => ['NetteModule\\', '*\\', '*Presenter'],
	];

	/** @var array<string, string> */
	private array $aliases = [];

	/** @var array<string, class-string<IPresenter>> */
	private array $cache = [];

	/** @var \Closure(class-string<IPresenter>): IPresenter */
	private \Closure $factory;


	/**
	 * @param  ?callable(class-string<IPresenter>): IPresenter  $factory
	 */
	public function __construct(?callable $factory = null)
	{
		$this->factory = $factory
			? $factory(...)
			: fn(string $class): IPresenter => new $class;
	}


	/**
	 * Creates new presenter instance.
	 */
	public function createPresenter(string $name): IPresenter
	{
		return ($this->factory)($this->getPresenterClass($name));
	}


	/**
	 * Generates and checks presenter class name.
	 * @return class-string<IPresenter>
	 * @throws InvalidPresenterException
	 */
	public function getPresenterClass(string &$name): string
	{
		if (isset($this->cache[$name])) {
			return $this->cache[$name];
		}

		$class = $this->formatPresenterClass($name);
		if (!class_exists($class)) {
			throw new InvalidPresenterException("Cannot load presenter '$name', class '$class' was not found.");
		}

		$reflection = new \ReflectionClass($class);
		$class = $reflection->getName();
		if (!is_subclass_of($class, IPresenter::class)) {
			throw new InvalidPresenterException("Cannot load presenter '$name', class '$class' is not Nette\\Application\\IPresenter implementor.");
		} elseif ($reflection->isAbstract()) {
			throw new InvalidPresenterException("Cannot load presenter '$name', class '$class' is abstract.");
		}

		return $this->cache[$name] = $class;
	}


	/**
	 * Sets mapping as pairs [module => mask]
	 * @param array<string, string|array{string, string, string}>  $mapping
	 */
	public function setMapping(array $mapping): static
	{
		foreach ($mapping as $module => $mask) {
			if (is_string($mask)) {
				if (!preg_match('#^\\\?([\w\\\]*\\\)?(\w*\*\w*?\\\)?([\w\\\]*\*\*?\w*)$#D', $mask, $m)) {
					throw new Nette\InvalidStateException("Invalid mapping mask '$mask'.");
				}

				$this->mapping[$module] = [$m[1], $m[2] ?: '*Module\\', $m[3]];

			} elseif (is_array($mask) && count($mask) === 3) {
				$this->mapping[$module] = [$mask[0] ? $mask[0] . '\\' : '', $mask[1] . '\\', $mask[2]];
			} else {
				throw new Nette\InvalidStateException("Invalid mapping mask for module $module.");
			}
		}

		return $this;
	}


	/**
	 * Formats presenter class name from its name.
	 * @internal
	 */
	public function formatPresenterClass(string $presenter): string
	{
		if (!Nette\Utils\Strings::match($presenter, '#^[a-zA-Z\x7f-\xff][a-zA-Z0-9\x7f-\xff:]*$#D')) {
			throw new InvalidPresenterException("Presenter name must be alphanumeric string, '$presenter' is invalid.");
		}

		$mapping = $this->mapping['*'];
		$prefix = '';
		foreach ($this->mapping as $module => $mask) { // the longest module prefix wins
			$module .= ':';
			if (strlen($module) > strlen($prefix) && str_starts_with($presenter, $module)) {
				$mapping = $mask;
				$prefix = $module;
			}
		}

		$parts = explode(':', substr($presenter, strlen($prefix)));
		for ($i = 0; $part = $parts[$i] ?? null; $i++) {
			$mapping[0] .= strtr($mapping[isset($parts[$i + 1]) ? 1 : 2], ['**' => "$part\\$part", '*' => $part]);
		}

		return $mapping[0];
	}


	/**
	 * Sets pairs [alias => destination]
	 * @param array<string, string>  $aliases
	 */
	public function setAliases(array $aliases): static
	{
		$this->aliases = $aliases;
		return $this;
	}


	/**
	 * Returns the destination registered under the given alias, or throws if not found.
	 */
	public function getAlias(string $alias): string
	{
		return $this->aliases[$alias] ?? throw new Nette\InvalidStateException("Link alias '$alias' was not found.");
	}
}
