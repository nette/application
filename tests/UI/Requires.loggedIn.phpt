<?php declare(strict_types=1);

/**
 * Test: #[Requires] option loggedIn
 */

use Nette\{Application, Http, Security};
use Nette\Application\Attributes\Requires;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


#[Requires(loggedIn: true)]
abstract class MembersPresenter extends Nette\Application\UI\Presenter
{
	public function actionDefault(): never
	{
		$this->terminate();
	}
}


class ProfilePresenter extends MembersPresenter
{
}


#[Requires(loggedIn: false)]
class SignInPresenter extends MembersPresenter
{
}


class RedirectingPresenter extends MembersPresenter
{
	public function denyAccess(): never
	{
		$this->redirectUrl('/sign-in');
	}
}


class ArticlePresenter extends Nette\Application\UI\Presenter
{
	public function actionDefault(): never
	{
		$this->terminate();
	}


	#[Requires(loggedIn: true)]
	public function actionEdit(): never
	{
		$this->terminate();
	}


	#[Requires(loggedIn: true)]
	public function handleVote(): never
	{
		$this->terminate();
	}
}


#[Requires(loggedIn: true)]
class AdminPresenter extends Nette\Application\UI\Presenter
{
	public function checkRequirements(ReflectionClass|ReflectionMethod $element): void
	{
		$this->getUser()->getStorage()->loggedIn = false; // like setNamespace() of an independent login
		$this->getUser()->refreshStorage();
		parent::checkRequirements($element);
	}


	public function actionDefault(): never
	{
		$this->terminate();
	}
}


#[Requires(loggedIn: true, allowed: 'reports')]
class ReportsPresenter extends MembersPresenter
{
}


function runPresenter(string $class, bool $loggedIn, array $params = []): Application\Response
{
	$storage = new class ($loggedIn) implements Security\UserStorage {
		public function __construct(
			public bool $loggedIn,
		) {
		}


		public function saveAuthentication(Security\IIdentity $identity): void
		{
		}


		public function clearAuthentication(bool $clearIdentity): void
		{
		}


		public function getState(): array
		{
			return [$this->loggedIn, $this->loggedIn ? new Security\SimpleIdentity(1) : null, null];
		}


		public function setExpiration(?string $expire, bool $clearIdentity): void
		{
		}
	};
	$presenter = new $class;
	$presenter->injectPrimary(
		new Http\Request(new Http\UrlScript('http://localhost/'), headers: ['Sec-Fetch-Site' => 'same-origin']),
		new Http\Response,
		new Application\PresenterFactory,
		new Application\Routers\SimpleRouter,
		user: new Security\User($storage),
	);
	$presenter->autoCanonicalize = false;
	return $presenter->run(new Application\Request('Test', Http\Request::Get, $params + ['action' => 'default']));
}


test('lets in any logged-in user, no voter or authorizator is needed', function () {
	Assert::noError(fn() => runPresenter(ProfilePresenter::class, loggedIn: true));
	Assert::exception(
		fn() => runPresenter(ProfilePresenter::class, loggedIn: false),
		Application\ForbiddenRequestException::class,
	);
});


test('a descendant can lift the inherited requirement', function () {
	Assert::noError(fn() => runPresenter(SignInPresenter::class, loggedIn: false));
	Assert::noError(fn() => runPresenter(SignInPresenter::class, loggedIn: true));
});


test('an action or a signal has its own requirement', function () {
	Assert::noError(fn() => runPresenter(ArticlePresenter::class, loggedIn: false));
	foreach ([['action' => 'edit'], ['action' => 'detail', 'do' => 'vote']] as $params) {
		Assert::noError(fn() => runPresenter(ArticlePresenter::class, loggedIn: true, params: $params));
		Assert::exception(
			fn() => runPresenter(ArticlePresenter::class, loggedIn: false, params: $params),
			Application\ForbiddenRequestException::class,
		);
	}
});


test('checkRequirements() decides which login is asked about', function () {
	Assert::exception(
		fn() => runPresenter(AdminPresenter::class, loggedIn: true),
		Application\ForbiddenRequestException::class,
	);
});


test('the presenter decides what denial means', function () {
	$response = runPresenter(RedirectingPresenter::class, loggedIn: false);
	Assert::type(Application\Responses\RedirectResponse::class, $response);
	Assert::same('/sign-in', $response->getUrl());
});


test('the login is checked before the permission', function () {
	Assert::exception(
		fn() => runPresenter(ReportsPresenter::class, loggedIn: false),
		Application\ForbiddenRequestException::class,
	);
});
