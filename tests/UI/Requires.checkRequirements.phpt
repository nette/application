<?php declare(strict_types=1);

/**
 * Test: checkRequirements() is called before the attribute #[Requires] is evaluated
 */

use Nette\{Application, Http};
use Nette\Application\Attributes\Requires;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


abstract class LoggingPresenter extends Nette\Application\UI\Presenter
{
	public array $checked = [];


	public function checkRequirements(ReflectionClass|ReflectionMethod $element): void
	{
		$this->checked[] = $element->getName();
		parent::checkRequirements($element);
	}
}


#[Requires(methods: 'POST')]
class GuardedPresenter extends LoggingPresenter
{
}


class GuardedMethodsPresenter extends LoggingPresenter
{
	#[Requires(methods: 'POST')]
	public function actionEdit(): void
	{
	}
}


function runPresenter(LoggingPresenter $presenter): void
{
	$presenter->injectPrimary(
		new Http\Request(new Http\UrlScript('http://localhost/')),
		new Http\Response,
		new Application\PresenterFactory,
		new Application\Routers\SimpleRouter,
	);
	$presenter->autoCanonicalize = false;
	$presenter->run(new Application\Request('Test', Http\Request::Get, ['action' => 'edit']));
}


test('a presenter', function () {
	$presenter = new GuardedPresenter;
	Assert::exception(
		fn() => runPresenter($presenter),
		Application\BadRequestException::class,
		'Method GET is not allowed by GuardedPresenter',
	);
	Assert::same(['GuardedPresenter'], $presenter->checked);
});


test('an action', function () {
	$presenter = new GuardedMethodsPresenter;
	Assert::exception(
		fn() => runPresenter($presenter),
		Application\BadRequestException::class,
		'Method GET is not allowed by %a%actionEdit()',
	);
	Assert::same(['GuardedMethodsPresenter', 'actionEdit'], $presenter->checked);
});
