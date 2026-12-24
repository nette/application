<?php declare(strict_types=1);

/**
 * Test: Nette\Application\PresenterFactory.
 */

use Nette\Application\PresenterFactory;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('complex mapping with multiple wildcards', function () {
	$factory = new PresenterFactory;

	$factory->setMapping([
		'Foo2' => 'App2\*\*Presenter',
		'Foo3' => 'My\App\*Mod\*Presenter',
	]);

	Assert::same('App\Presentation\Foo\FooPresenter', $factory->formatPresenterClass('Foo'));
	Assert::same('App\Presentation\Foo\Bar\BarPresenter', $factory->formatPresenterClass('Foo:Bar'));
	Assert::same('App\Presentation\Foo\Bar\Baz\BazPresenter', $factory->formatPresenterClass('Foo:Bar:Baz'));

	Assert::same('App\Presentation\Foo2\Foo2Presenter', $factory->formatPresenterClass('Foo2'));
	Assert::same('App2\BarPresenter', $factory->formatPresenterClass('Foo2:Bar'));
	Assert::same('App2\Bar\BazPresenter', $factory->formatPresenterClass('Foo2:Bar:Baz'));

	Assert::same('My\App\BarPresenter', $factory->formatPresenterClass('Foo3:Bar'));
	Assert::same('My\App\BarMod\BazPresenter', $factory->formatPresenterClass('Foo3:Bar:Baz'));

	Assert::same('NetteModule\FooPresenter', $factory->formatPresenterClass('Nette:Foo'));
});


test('simple wildcard mapping', function () {
	$factory = new PresenterFactory;

	$factory->setMapping([
		'Foo2' => 'App2\*Presenter',
		'Foo3' => 'My\App\*Presenter',
	]);

	Assert::same('App\Presentation\Foo2\Foo2Presenter', $factory->formatPresenterClass('Foo2'));
	Assert::same('App2\BarPresenter', $factory->formatPresenterClass('Foo2:Bar'));
	Assert::same('App2\BarModule\BazPresenter', $factory->formatPresenterClass('Foo2:Bar:Baz'));

	Assert::same('My\App\BarPresenter', $factory->formatPresenterClass('Foo3:Bar'));
	Assert::same('My\App\BarModule\BazPresenter', $factory->formatPresenterClass('Foo3:Bar:Baz'));
});


test('multi-segment wildcard expansion', function () {
	$factory = new PresenterFactory;

	$factory->setMapping([
		'Foo2' => 'App2\*\**Presenter',
		'Foo3' => 'My\App\*Mod\**Presenter',
	]);

	Assert::same('App\Presentation\Foo\FooPresenter', $factory->formatPresenterClass('Foo'));
	Assert::same('App\Presentation\Foo\Bar\BarPresenter', $factory->formatPresenterClass('Foo:Bar'));
	Assert::same('App\Presentation\Foo\Bar\Baz\BazPresenter', $factory->formatPresenterClass('Foo:Bar:Baz'));

	Assert::same('App\Presentation\Foo2\Foo2Presenter', $factory->formatPresenterClass('Foo2'));
	Assert::same('App2\Bar\BarPresenter', $factory->formatPresenterClass('Foo2:Bar'));
	Assert::same('App2\Bar\Baz\BazPresenter', $factory->formatPresenterClass('Foo2:Bar:Baz'));

	Assert::same('My\App\Bar\BarPresenter', $factory->formatPresenterClass('Foo3:Bar'));
	Assert::same('My\App\BarMod\Baz\BazPresenter', $factory->formatPresenterClass('Foo3:Bar:Baz'));

	Assert::same('NetteModule\FooPresenter', $factory->formatPresenterClass('Nette:Foo'));
});


test('global wildcard mapping strategy', function () {
	$factory = new PresenterFactory;

	$factory->setMapping([
		'*' => '**Presenter',
		'Foo2' => 'App2\**Presenter',
		'Foo3' => 'My\App\**Presenter',
	]);

	Assert::same('Foo2\Foo2Presenter', $factory->formatPresenterClass('Foo2'));
	Assert::same('App2\Bar\BarPresenter', $factory->formatPresenterClass('Foo2:Bar'));
	Assert::same('App2\BarModule\Baz\BazPresenter', $factory->formatPresenterClass('Foo2:Bar:Baz'));

	Assert::same('My\App\Bar\BarPresenter', $factory->formatPresenterClass('Foo3:Bar'));
	Assert::same('My\App\BarModule\Baz\BazPresenter', $factory->formatPresenterClass('Foo3:Bar:Baz'));
});


test('mapping of a submodule', function () {
	$factory = new PresenterFactory;

	$factory->setMapping([
		'Foo' => 'My\App\*Mod\*Presenter',
		'Foo:Bar' => 'Other\App\*Mod\*Presenter',
		'Foo:Bar:Baz' => 'Third\*Presenter',
	]);

	Assert::same('App\Presentation\Foo\FooPresenter', $factory->formatPresenterClass('Foo'));
	Assert::same('My\App\BarPresenter', $factory->formatPresenterClass('Foo:Bar'));
	Assert::same('My\App\QuxMod\BarPresenter', $factory->formatPresenterClass('Foo:Qux:Bar'));
	Assert::same('Other\App\BazPresenter', $factory->formatPresenterClass('Foo:Bar:Baz'));
	Assert::same('Other\App\QuxMod\BazPresenter', $factory->formatPresenterClass('Foo:Bar:Qux:Baz'));
	Assert::same('Third\QuxPresenter', $factory->formatPresenterClass('Foo:Bar:Baz:Qux'));
	Assert::same('App\Presentation\Bar\Baz\BazPresenter', $factory->formatPresenterClass('Bar:Baz'));
});


test('mapping of a submodule declared before the module', function () {
	$factory = new PresenterFactory;

	$factory->setMapping([
		'Foo:Bar' => 'Other\App\*Mod\*Presenter',
		'Foo' => 'My\App\*Mod\*Presenter',
	]);

	Assert::same('My\App\BarPresenter', $factory->formatPresenterClass('Foo:Bar'));
	Assert::same('Other\App\BazPresenter', $factory->formatPresenterClass('Foo:Bar:Baz'));
	Assert::same('My\App\Bar2Mod\BazPresenter', $factory->formatPresenterClass('Foo:Bar2:Baz'));
});


test('time is linear to the number of modules', function () {
	$factory = new PresenterFactory;

	$start = hrtime(true);
	Assert::same(
		'App\Presentation\\' . str_repeat('a\\', 60_000) . 'b\bPresenter',
		$factory->formatPresenterClass(str_repeat('a:', 60_000) . 'b'),
	);
	Assert::true((hrtime(true) - $start) / 1e9 < 1);
});


test('array-based hierarchical mapping', function () {
	$factory = new PresenterFactory;
	$factory->setMapping([
		'*' => ['App', 'Module\*', 'Presenter\*'],
	]);
	Assert::same('App\Module\Foo\Presenter\Bar', $factory->formatPresenterClass('Foo:Bar'));
	Assert::same('App\Module\Universe\Module\Foo\Presenter\Bar', $factory->formatPresenterClass('Universe:Foo:Bar'));
});


test('empty namespace mapping structure', function () {
	$factory = new PresenterFactory;
	$factory->setMapping([
		'*' => ['', '*', '*'],
	]);
	Assert::same('Module\Foo\Bar', $factory->formatPresenterClass('Module:Foo:Bar'));
});


testException(
	'invalid mapping mask validation',
	function () {
		$factory = new PresenterFactory;
		$factory->setMapping([
			'*' => ['*', '*'],
		]);
	},
	Nette\InvalidStateException::class,
	'Invalid mapping mask for module *.',
);
