<?php declare(strict_types=1);

/**
 * This file is part of the Nette Framework (https://nette.org)
 * Copyright (c) 2004 David Grudl (https://davidgrudl.com)
 */

namespace NetteModule;

use Latte;
use Nette;
use Nette\{Application, Http};
use Nette\Application\Responses;
use Nette\Routing\Router;
use function is_array, is_object, is_string;


/**
 * Micro presenter.
 */
final class MicroPresenter implements Application\IPresenter
{
	private ?Application\Request $request = null;


	public function __construct(
		private readonly ?Nette\DI\Container $context = null,
		private readonly ?Nette\Http\IRequest $httpRequest = null,
		private readonly ?Router $router = null,
	) {
	}


	public function getContext(): ?Nette\DI\Container
	{
		return $this->context;
	}


	public function run(Application\Request $request): Application\Response
	{
		$this->request = $request;

		if (
			$this->httpRequest
			&& $this->router
			&& !$this->httpRequest->isAjax()
			&& ($request->isMethod('get') || $request->isMethod('head'))
		) {
			$refUrl = $this->httpRequest->getUrl();
			$url = $this->router->constructUrl($request->toArray(), $refUrl);
			if ($url !== null && !$refUrl->isEqual($url)) {
				return new Responses\RedirectResponse($url, Http\IResponse::S301_MovedPermanently);
			}
		}

		$params = $request->getParameters();
		$callback = $params['callback'] ?? null;
		if (!is_object($callback) || !is_callable($callback)) {
			throw new Application\BadRequestException('Parameter callback is not a valid closure.');
		}

		$reflection = Nette\Utils\Callback::toReflection($callback);

		if ($this->context) {
			foreach ($reflection->getParameters() as $param) {
				$type = $param->getType();
				if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
					$params[$param->getName()] = $this->context->getByType($type->getName(), throw: false);
				}
			}
		}

		$params['presenter'] = $this;
		try {
			$params = Application\UI\ParameterConverter::toArguments($reflection, $params);
		} catch (Nette\InvalidArgumentException $e) {
			$this->error($e->getMessage());
		}

		$response = $callback(...$params);

		if (is_string($response)) {
			$response = [$response, []];
		}

		if (is_array($response)) {
			[$templateSource, $templateParams] = $response;
			$response = $this->createTemplate()->setParameters($templateParams);
			if (!$templateSource instanceof \SplFileInfo) {
				$response->getLatte()->setLoader(new Latte\Loaders\StringLoader);
			}

			$response->setFile((string) $templateSource);
		}

		return $response instanceof Application\UI\Template
			? new Responses\TextResponse($response)
			: ($response ?: new Responses\VoidResponse);
	}


	/**
	 * Creates a template instance with default variables pre-populated.
	 * @param  ?class-string<Application\UI\Template>  $class
	 * @param  ?callable(): Latte\Engine  $latteFactory
	 */
	public function createTemplate(?string $class = null, ?callable $latteFactory = null): Application\UI\Template
	{
		$latte = $latteFactory
			? $latteFactory()
			: ($this->context ?? throw new Nette\InvalidStateException('Unable to create template, provide the $latteFactory parameter or DI container.'))
				->getByType(Nette\Bridges\ApplicationLatte\LatteFactory::class)
				->create();
		$template = $class
			? new $class
			: new Nette\Bridges\ApplicationLatte\DefaultTemplate($latte);

		$params = $this->request->getParameters();
		foreach ($params as $name => $_) { // the URL must not set positional {parameters}, $this, Latte internals and default variables
			if (is_numeric($name) || $name === 'this' || str_starts_with($name, 'ʟ_') || (!$class && property_exists($template, $name))) {
				unset($params[$name]);
			}
		}

		$template->setParameters($params);
		$template->presenter = $this;
		$template->context = $this->context;
		if ($this->httpRequest) {
			$url = $this->httpRequest->getUrl();
			$template->baseUrl = rtrim($url->getBaseUrl(), '/');
			$template->basePath = rtrim($url->getBasePath(), '/');
		}

		return $template;
	}


	/**
	 * Redirects to another URL.
	 */
	public function redirectUrl(string $url, int $httpCode = Http\IResponse::S302_Found): Responses\RedirectResponse
	{
		return new Responses\RedirectResponse($url, $httpCode);
	}


	/**
	 * Throws HTTP error.
	 * @throws Nette\Application\BadRequestException
	 */
	public function error(string $message = '', int $httpCode = Http\IResponse::S404_NotFound): never
	{
		throw new Application\BadRequestException($message, $httpCode);
	}


	public function getRequest(): ?Nette\Application\Request
	{
		return $this->request;
	}
}
