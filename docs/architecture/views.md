---
id: architecture.views
title: Views
slug: /architecture/views
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / [Architecture](./README.md) / **Views**

# Views

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)
![php](https://img.shields.io/badge/php-%3E%3D8.3-777bb4)

`Spider\Mvc\View` renders plain PHP templates. Every value a controller passes to a view arrives in the template already HTML-escaped, so printing a variable is safe by default; markup that is meant to stay markup is printed through an explicit `$raw('name')` call.

## On this page

- [Overview](#overview)
- [What is escaped](#what-is-escaped)
- [Helpers](#helpers)
- [Layouts](#layouts)
- [What escaping does not cover](#what-escaping-does-not-cover)
- [Errors while rendering](#errors-while-rendering)
- [API](#api)
- [See also](#see-also)

---

## Overview

A controller renders a template with `AbstractController::render()`:

```php
return $this->render('search', ['query' => $query, 'results' => $rows], 'layouts/main');
```

and the template prints the data directly:

```php
<input type="text" name="q" value="<?= $query ?>">
<?php foreach ($results as $row): ?>
    <h3><?= $row['title'] ?></h3>
<?php endforeach; ?>
```

Templates run in an isolated scope. They see their data and the helpers below, never `$this`, the `View` object or the unescaped data array.

## What is escaped

- Strings and `Stringable` values go through `htmlspecialchars()` with `ENT_QUOTES | ENT_SUBSTITUTE` and UTF-8, which is safe in element content and in single- or double-quoted attributes.
- Arrays are escaped recursively, values and string keys alike, so a map keyed by user input is safe to print with `foreach`. Two keys that become equal once escaped (only possible with invalid UTF-8) are rejected.
- Integers, floats, booleans, `null`, `DateTimeInterface` and `BackedEnum` values pass unchanged.
- Any other object is rejected with `\InvalidArgumentException`, because its properties would reach the template unescaped. Convert it to an array or a string first.
- The data keys `e`, `raw`, `csrf_field`, `nonce`, `__file` and `__vars` are reserved for the helpers and rejected.

Values stay ordinary PHP strings and arrays, so `empty()`, comparisons and `count()` behave as expected.

## Helpers

| Helper | Use |
|---|---|
| `$raw('name')` | The original, unescaped value of the top-level variable `name`. Only for trusted markup, such as a rendered page or HTML your code produced. An unknown name throws. |
| `$e($value)` | Escapes a value the template computes itself. Do not apply it to view data: that is already escaped, and escaping it again shows `&amp;lt;` on the page. |
| `$csrf_field()` | The hidden `_csrf` input for forms that `CsrfMiddleware` checks. It needs a `View` built with a `CsrfTokenManager` (the skeleton's `Dispatcher` passes one) and throws otherwise. |
| `$nonce` | The request's CSP nonce, for `<script nonce="<?= $nonce ?>">`. |

## Layouts

When `render()` is given a layout, the layout receives the rendered page as `content`, together with the same data. Print the page with `$raw('content')`; `$content` holds the escaped copy and would show the page's markup as text.

```php
<title><?= $title ?? 'Spider' ?></title>
<main><?= $raw('content') ?></main>
```

## What escaping does not cover

HTML escaping makes data safe as text and as a quoted attribute value. It does not make it safe in these contexts, and templates must handle them on their own:

- URLs in `href` and `src`: escaping keeps `javascript:alert(1)` intact. Validate the scheme (for example, allow only `https:` and relative paths) before rendering a user-supplied URL.
- Inside `<script>` and `<style>` elements: pass data to scripts as JSON (`json_encode()` with `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`) or through `data-` attributes.
- Unquoted attribute values: always quote attributes.
- Redirects: `AbstractController::redirect()` does not validate its target; never pass user input to it.

## Errors while rendering

A template that throws leaves no partial page behind: `View`, `Route` server handlers, the `FrameMiddleware` header and footer, and `ErrorMiddleware` templates discard everything printed since rendering began, close any output buffer the template opened, and rethrow. The error pipeline then renders a clean error page.

## API

- [`View`](../api/view.md)
- [`AbstractController`](../api/abstractcontroller.md)

## See also

- [Routing](./routing.md)
- [Security & Auth](./auth.md)

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
