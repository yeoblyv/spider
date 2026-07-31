<!--
================================================================================
 CANONICAL PAGE TEMPLATE  —  Spider documentation
 Copy this file to create a new page. Fill every placeholder. Delete the
 HTML comments (like this one) before committing. Rules: ../AGENTS.md §3.
================================================================================
-->
---
id: category.page-slug            # globally unique, permanent; never reuse. e.g. architecture.container
title: Page Title
slug: /category/page-slug
category: Category                 # matches a left-sidebar directory under docs/
since: 1.0.0
status: draft                     # draft | stable | deprecated
---

<!-- Breadcrumb: mirrors the sidebar path. Link each ancestor. -->
[Docs](../README.md) / [Category](./README.md) / **Page Title**

# Page Title

<!-- Badges: status + since are required; add php/psr/coverage when relevant. -->
![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)
![php](https://img.shields.io/badge/php-%3E%3D8.2-777bb4)

<!-- Summary: ONE dense paragraph. What this is and why it exists. No marketing. -->
One-paragraph summary. State precisely what this page documents and the single
problem it addresses. If a sentence adds nothing, delete it.

## On this page

<!-- List every H2/H3 anchor below. Keep in sync when headings change. -->
- [Overview](#overview)
- [Usage](#usage)
- [Options](#options)
- [Examples](#examples)
- [API](#api)
- [See also](#see-also)
- [References](#references)

---

## Overview

Explain the concept and its place in the system. Cite related pages with the
citation system when you rely on them [R1]. Keep prose dense and factual.

<!-- FIGURE: replace with docs/assets/<name>.svg -->
```text
ASCII diagram here — author will swap for SVG/PNG later.
```

## Usage

The shortest correct path to using the feature. Prefer a runnable example over
description.

```php title="index.php"
// Minimal, correct, copy-pasteable example.
```

## Options

<!-- Use a table for any option/parameter set. -->

| Option | Type | Default | Description |
|---|---|---|---|
| `example` | `bool` | `true` | What it controls and when to change it. |

> **Note.** Non-critical clarification.
> **Warning.** Behaviour with a breaking or security impact.

<details>
<summary>Advanced / exhaustive reference</summary>

<!-- Fold content that would otherwise overload the page. -->

</details>

## Examples

Task-oriented, self-contained snippets. Each must run as shown.

```php
// Example 1 — <what it demonstrates>
```

## API

Link to the per-symbol reference for every function/method mentioned here
(see AGENTS.md §3.7). Every function in code has an entry.

- [`Class::method()`](../api/class.md#class-method)

## See also

- [Related page](../category/related.md)

## References

<!--
 Every page cited in prose above appears here, addressed by a page-local ID.
 Format:  - [Rn]: relative/path.md#anchor "Human title"
-->
- [R1]: ../architecture/kernel.md#pipeline "Kernel — Pipeline assembly"

## Changelog

<!-- Page-level notable changes; link the project Changelog for code changes. -->
- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
