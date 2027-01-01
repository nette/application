# Access control & CSRF

`AccessPolicy` (internal) evaluates `#[Requires]` attributes. The attribute is
repeatable, class- or method-level, and matched with `IS_INSTANCEOF`, so subclasses
(like the deprecated `#[CrossOrigin]`) count as `Requires` instances.

Class-level attributes are **inherited**, unlike PHP attributes in general:
`AccessPolicy` collects them along the whole ancestor chain, so a rule on a base
presenter applies to every descendant. A rule (a property of `Requires`) set
explicitly in a descendant overrides the same rule of all its ancestors; the
other rules keep combining. Method-level attributes follow plain PHP semantics.

## Enforcement runs at three sites

No single file shows this; the policy is applied wherever user code is about to run:

1. **Class-level** — `Presenter::run()`, in the checkRequirements phase, on the
   presenter's own reflection (before `startup`).
2. **Method-level** — `Component::tryCall()`, i.e. on every `action*`, `render*`
   and `handle*` invocation, right before argument conversion.
3. **Factory methods** — `Component::createComponent()` checks the policy on the
   `createComponent<Name>()` method, so a component can be guarded at creation.

At all three sites the (older, unrelated) `checkRequirements()` user hook is
also called with the same reflection — the two mechanisms coexist. The hook runs
first: it may set up the user the attributes ask about, typically the namespace
of an independent login, so the opposite order would check another login.

## `#[Requires]` semantics

- `methods:` — allowed HTTP methods; `['*']` is a wildcard. **Trap:** a
  *class-level* `methods:` empties `$presenter->allowedMethods` to bypass the
  deprecated legacy `Presenter::checkHttpMethod()`, so the attribute fully replaces
  it. The legacy check runs before the method-level attributes, so it also lets
  through a method explicitly allowed by the `action*` or `render*` method of the
  requested action. An attribute on a target chosen later (`setView()`, `switch()`)
  or on a signal cannot widen `$allowedMethods`. Violation → 405 with an `Allow`
  header.
- `actions:` — method-level use is allowed **only in presenters**
  (`LogicException` otherwise). Violation → 4xx via `error()`.
- `forward: true` — the element is reachable only via forward; it also makes the
  element **non-linkable**: `AccessPolicy::isLinkable()` is what
  `LinkGenerator::validateLinkTarget` consults for every mode except `forward`
  (see link-generation.md). Violation at runtime → 4xx.
- `ajax: true` — non-AJAX request → 403.
- `loggedIn: true` — `User::isLoggedIn()`, `allowed:` — `User::isAllowed()` for the
  given resource without a privilege. Violation → `Presenter::denyAccess()`, public
  and overridable, 403 by default. At class level they run before `startup`, so the
  voters cannot rely on anything it sets up.
- `sameOrigin: true` — see below.

## The implicit signal CSRF rule

**Every `handle*` method implicitly gets `Requires(sameOrigin: true)`** — added by
`AccessPolicy::applyInternalRules` — unless the method opts out via
`#[Requires(sameOrigin: false)]`, the deprecated `#[CrossOrigin]`, or a legacy
`@crossOrigin` annotation. Same-origin is verified from the **`Sec-Fetch-Site`
header** (`$httpRequest->isFrom(FetchSite::SameOrigin)`), not from a SameSite
cookie.

**Over plain `http://`** (an intranet, `http://project.test`, an IP address; not
localhost) no browser sends that header, and nette/http looks for other evidence:

- nette/http 3.4 has the `_nss` cookie, which `HttpExtension` sends;
- nette/http 4.0 has no cookie and compares `Origin`, or `Referer` when there is no
  `Origin`. A signal called by a link is a GET, and browsers omit `Origin` there, so
  **such a signal stands on `Referer` alone**. With `Referrer-Policy: no-referrer`,
  or `rel="noreferrer"` on the link, it is taken for a foreign one. An AJAX GET
  behaves the same. Forms are POST and carry `Origin`, but the same policy turns it
  into `Origin: null`, so they fail too.

A violation does **not** produce an error: it calls `Presenter::detectedCsrf()`,
whose default is `redirect('this')` — **the signal is silently dropped** and the
page reloads without it. `detectedCsrf()` is public and overridable. When signals
"do nothing" on an `http://` site, this is the first place to look.

## `UI\Form` has its own, parallel check

`Form::signalReceived('submit')` does **not** go through `AccessPolicy` for CSRF:
it calls `isFrom()` itself, so the rules for plain `http://` above hold for it too,
unless `allowCrossOrigin()` was called (or a subclass set the property `$crossOrigin`
of nette/forms 3.x), and it calls the same `detectedCsrf()`. Two more suppressions live here: a request with the
`RESTORED` flag (set by `Presenter::restoreRequest` for re-sent POSTs) skips
`fireEvents()` entirely, and `receiveHttpData()` returns null for forwarded
requests — a form never submits across a forward.
