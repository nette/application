<?php declare(strict_types=1);

namespace Nette\Application\Attributes;

use Attribute;


/**
 * Restricts access to actions, signals, or entire presenter. Can enforce HTTP methods (GET, POST, etc.),
 * limit to specific actions, allow only forwarded requests, enforce or bypass same-origin policy (CSRF protection),
 * require AJAX calls, let in only a logged-in user, or only a user allowed the given resource (User::isAllowed());
 * a case of an enum as the resource needs nette/security 4.
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class Requires
{
	/** @var ?list<string> */
	public ?array $methods = null;

	/** @var ?list<string> */
	public ?array $actions = null;


	/**
	 * @param  list<string>|string|null  $methods
	 * @param  list<string>|string|null  $actions
	 */
	public function __construct(
		string|array|null $methods = null,
		string|array|null $actions = null,
		public ?bool $forward = null,
		public ?bool $sameOrigin = null,
		public ?bool $ajax = null,
		public string|\UnitEnum|null $allowed = null,
		public ?bool $loggedIn = null,
	) {
		$this->methods = $methods === null ? null : array_map(strtoupper(...), (array) $methods);
		$this->actions = $actions === null ? null : (array) $actions;
	}
}
