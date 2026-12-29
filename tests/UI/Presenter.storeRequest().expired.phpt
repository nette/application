<?php declare(strict_types=1);

/**
 * Test: Nette\Application\UI\Presenter::restoreRequest() gives the request back only to the user who made it
 */

use Nette\{Application, Http};
use Nette\Bridges\SecurityHttp\SessionStorage;
use Nette\Security\{SimpleIdentity, User};
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


if (!method_exists(User::class, 'getExpiredId')) {
	Tester\Environment::skip('Requires nette/security 3.2.10');
}


class TestPresenter extends Application\UI\Presenter
{
	public function renderDefault()
	{
		$this->terminate();
	}
}


function createUser(Http\Session $session): User
{
	$user = new User(new SessionStorage($session));
	if (property_exists($user, 'persistIdentity')) { // nette/security 4.0 never keeps the identity
		$user->persistIdentity = false;
	}
	$user->setExpiration('10 minutes');
	return $user;
}


function createPresenter(Http\Session $session, User $user): TestPresenter
{
	$presenter = new TestPresenter;
	$presenter->injectPrimary(
		new Http\Request(new Http\UrlScript('http://localhost/')),
		new Http\Response,
		new Application\PresenterFactory,
		new Application\Routers\SimpleRouter,
		$session,
		$user,
	);
	$presenter->autoCanonicalize = false;
	$presenter->run(new Application\Request('Test', 'POST', ['action' => 'default'], ['text' => 'secret']));
	return $presenter;
}


function isRestored(Http\Session $session, string $key, string $userId): bool
{
	$user = createUser($session);
	$user->login(new SimpleIdentity($userId));
	try {
		createPresenter($session, $user)->restoreRequest($key);
		return false;
	} catch (Application\AbortException) {
		return true;
	}
}


$session = new Http\Session(new Http\Request(new Http\UrlScript('http://localhost/')), new Http\Response);


test('request made after the login has expired', function () use ($session) {
	$store = function () use ($session): string {
		createUser($session)->login(new SimpleIdentity('alice'));
		$session->getSection('Nette.Http.UserStorage/')->set('expireTime', time() - 1);
		$user = createUser($session);
		Assert::false($user->isLoggedIn());
		return createPresenter($session, $user)->storeRequest();
	};

	Assert::false(isRestored($session, $store(), 'bob'));
	Assert::true(isRestored($session, $store(), 'alice'));
});


test('request of a visitor belongs to whoever logs in', function () use ($session) {
	createUser($session)->logout();
	$key = createPresenter($session, createUser($session))->storeRequest();
	Assert::true(isRestored($session, $key, 'bob'));
});
