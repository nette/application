<?php declare(strict_types=1);

/**
 * Test: NetteModule\MicroPresenter
 */

use Nette\Application\Request;
use Nette\Http;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


#[AllowDynamicProperties]
class UserTemplate extends Nette\Bridges\ApplicationLatte\Template
{
	public string $user;


	public function __construct()
	{
		parent::__construct(new Latte\Engine);
	}


	public function setParameters(array $params): static
	{
		return Nette\Utils\Arrays::toObject($params, $this);
	}
}


function renderResponse(Nette\Application\Responses\TextResponse $response)
{
	ob_start();
	try {
		$response->send(new Http\Request(new Http\UrlScript), new Http\Response(null));
		return ob_get_clean();
	} catch (Throwable $e) {
		ob_end_clean();
		throw $e;
	}
}


function createContainer()
{
	$latteFactory = Mockery::mock(Nette\Bridges\ApplicationLatte\LatteFactory::class);
	$latteFactory->shouldReceive('create')->andReturn(new Latte\Engine);
	$container = Mockery::mock(Nette\DI\Container::class);
	$container->shouldReceive('getByType')->with(Nette\Bridges\ApplicationLatte\LatteFactory::class)->andReturn($latteFactory);
	return $container;
}


test('textResponse with direct output', function () {
	$presenter = new NetteModule\MicroPresenter(createContainer());
	$response = $presenter->run(new Request('Nette:Micro', 'GET', [
		'callback' => fn() => 'test',
	]));

	Assert::type(Nette\Application\Responses\TextResponse::class, $response);
	Assert::same('test', renderResponse($response));
});


test('parameter passing to callback', function () {
	$presenter = new NetteModule\MicroPresenter(createContainer());
	$response = $presenter->run(new Request('Nette:Micro', 'GET', [
		'callback' => fn($param) => $param,
		'param' => 'test',
	]));

	Assert::type(Nette\Application\Responses\TextResponse::class, $response);
	Assert::same('test', renderResponse($response));
});


test('latte template evaluation', function () {
	$presenter = new NetteModule\MicroPresenter(createContainer());
	$response = $presenter->run(new Request('Nette:Micro', 'GET', [
		'callback' => fn() => '{=date(Y)}',
	]));

	Assert::type(Nette\Application\Responses\TextResponse::class, $response);
	Assert::same(date('Y'), renderResponse($response));
});


test('template file with parameters', function () {
	$presenter = new NetteModule\MicroPresenter(createContainer());
	$response = $presenter->run(new Request('Nette:Micro', 'GET', [
		'callback' => fn() => [new SplFileInfo(Tester\FileMock::create('{$param}')), []],
		'param' => 'test',
	]));

	Assert::type(Nette\Application\Responses\TextResponse::class, $response);
	Assert::same('test', renderResponse($response));
});


test('request parameters do not set $this, Latte internals and default variables', function () {
	$presenter = new NetteModule\MicroPresenter(httpRequest: new Http\Request(new Http\UrlScript('https://nette.org/www/', '/www/')));
	$template = null;
	$response = $presenter->run(new Request('Nette:Micro', 'GET', [
		'callback' => function ($presenter) use (&$template) {
			$template = $presenter->createTemplate(null, fn() => new Latte\Engine);
			return $template->setFile(Tester\FileMock::create('{$param} {$basePath} {foreach [1, 2] as $i}{$i}{sep},{/sep}{/foreach}'));
		},
		'param' => 'test',
		'this' => 'x',
		'ʟ_it' => 'x',
		'presenter' => 'x',
		'control' => 'x',
		'user' => 'x',
		'baseUrl' => ['x'],
		'basePath' => ['x'],
		'flashes' => ['x'],
	]));

	Assert::type(Nette\Application\Responses\TextResponse::class, $response);
	Assert::same('test /www 1,2', renderResponse($response));

	$params = $template->getParameters();
	Assert::same($presenter, $params['presenter']);
	Assert::same('https://nette.org/www', $params['baseUrl']);
	Assert::same([], $params['flashes']);
	Assert::hasNotKey('this', $params);
	Assert::hasNotKey('ʟ_it', $params);
	Assert::hasNotKey('control', $params);
	Assert::hasNotKey('user', $params);
});


test('request parameters do not set {parameters} by position', function () {
	$presenter = new NetteModule\MicroPresenter;
	$response = $presenter->run(new Request('Nette:Micro', 'GET', [
		'callback' => function ($presenter) {
			$template = $presenter->createTemplate(null, fn() => new Latte\Engine);
			$template->title = 'title';
			return $template->setFile(Tester\FileMock::create('{parameters $param, $title}{$param} {$title}'));
		},
		'param' => 'test',
		0 => 'x',
		1 => 'x',
	]));

	Assert::type(Nette\Application\Responses\TextResponse::class, $response);
	Assert::same('test title', renderResponse($response));
});


test('request parameters set properties of custom template class', function () {
	$presenter = new NetteModule\MicroPresenter;
	$template = null;
	$presenter->run(new Request('Nette:Micro', 'GET', [
		'callback' => function ($presenter) use (&$template) {
			return $template = $presenter->createTemplate(UserTemplate::class, fn() => new Latte\Engine);
		},
		'user' => 'john',
		'this' => 'x',
	]));

	Assert::type(UserTemplate::class, $template);
	Assert::same('john', $template->user);
	Assert::hasNotKey('this', $template->getParameters());
});


test('manual template creation', function () {
	$presenter = new NetteModule\MicroPresenter;

	$response = $presenter->run(new Request('Nette:Micro', 'GET', [
		'callback' => function ($presenter) {
			$template = $presenter->createTemplate(null, fn() => new Latte\Engine);
			$template->getLatte()->setLoader(new Latte\Loaders\StringLoader);
			$template->setFile('test');

			return $template;
		},
	]));

	Assert::type(Nette\Application\Responses\TextResponse::class, $response);
	Assert::same('test', renderResponse($response));
});


test('template file loader with parameters', function () {
	$presenter = new NetteModule\MicroPresenter;

	$response = $presenter->run(new Request('Nette:Micro', 'GET', [
		'callback' => function ($presenter) {
			$template = $presenter->createTemplate(null, fn() => new Latte\Engine);
			$template->getLatte()->setLoader(new Latte\Loaders\FileLoader);
			$template->setFile(Tester\FileMock::create('{$param}'));
			$template->setParameters(['param' => 'test']);

			return $template;
		},
	]));

	Assert::type(Nette\Application\Responses\TextResponse::class, $response);
	Assert::same('test', renderResponse($response));
});


test('missing template file handling', function () {
	$filename = 'notfound.latte';
	Assert::exception(function () use ($filename) {
		$presenter = new NetteModule\MicroPresenter;

		$response = $presenter->run(new Request('Nette:Micro', 'GET', [
			'callback' => function ($presenter) use ($filename) {
				$template = $presenter->createTemplate(null, fn() => new Latte\Engine);
				$template->getLatte()->setLoader(new Latte\Loaders\FileLoader);
				$template->setFile($filename);
				$template->setParameters(['param' => 'test']);

				return $template;
			},
		]));

		renderResponse($response);
	}, RuntimeException::class, "Missing template file '$filename'.");
});
