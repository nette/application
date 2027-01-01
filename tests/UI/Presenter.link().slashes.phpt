<?php

/**
 * Test: Nette\Application\UI\Presenter::link() and a path starting with two slashes.
 */

declare(strict_types=1);

use Nette\Application;
use Nette\Http;
use Tester\Assert;


require __DIR__ . '/../bootstrap.php';


class TestPresenter extends Application\UI\Presenter
{
	protected function startup(): void
	{
		parent::startup();
		Assert::same('/login', $this->link('default', ['path' => 'login']));
		Assert::same('/%5Cexample.com', $this->link('default', ['path' => '\example.com']));

		// the path would lead to another host
		Assert::same('http://localhost//example.com/login', $this->link('default', ['path' => '/example.com/login']));
		Assert::same('http://localhost///example.com/login', $this->link('default', ['path' => '//example.com/login']));
		$this->terminate();
	}


	public function actionDefault($path)
	{
	}
}


$presenterFactory = Mockery::mock(Application\IPresenterFactory::class);
$presenterFactory->shouldReceive('getPresenterClass')->andReturn('TestPresenter');

$router = new Application\Routers\RouteList;
$router->addRoute('<path .*>', 'Test:default');

$presenter = new TestPresenter;
$presenter->injectPrimary(
	null,
	$presenterFactory,
	$router,
	new Http\Request(new Http\UrlScript('http://localhost/', '/')),
	new Http\Response
);
$presenter->invalidLinkMode = TestPresenter::InvalidLinkException;
$presenter->autoCanonicalize = false;
$presenter->run(new Application\Request('Test', Http\Request::GET, ['path' => '']));
