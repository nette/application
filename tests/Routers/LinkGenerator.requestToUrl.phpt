<?php declare(strict_types=1);

/**
 * Test: Nette\Application\LinkGenerator::requestToUrl() and a path starting with two slashes.
 */

use Nette\Application\{LinkGenerator, Request};
use Nette\Application\Routers\RouteList;
use Nette\Http\UrlScript;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


function createUrl(string $path, bool $relative): string
{
	$router = new RouteList;
	$router->addRoute('<path .*>', 'Homepage:default');
	return (new LinkGenerator($router, new UrlScript('http://nette.org/')))
		->requestToUrl(new Request('Homepage', 'GET', ['action' => 'default', 'path' => $path]), $relative);
}


test('relative link', function () {
	Assert::same('/login', createUrl('login', relative: true));
	Assert::same('/%5Cexample.com', createUrl('\example.com', relative: true));
	Assert::same('http://nette.org/login', createUrl('login', relative: false));
});


test('path that would lead to another host keeps the absolute form', function () {
	Assert::same('http://nette.org//example.com/login', createUrl('/example.com/login', relative: true));
	Assert::same('http://nette.org///example.com/login', createUrl('//example.com/login', relative: true));
});
