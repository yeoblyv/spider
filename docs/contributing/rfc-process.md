---
id: contributing.rfc-process
title: RFC Process
slug: /contributing/rfc-process
category: Contributing
since: 1.0.0
status: stable
---

[Docs](../README.md) / [Contributing](./README.md) / **RFC Process**

# RFC Process

![status](https://img.shields.io/badge/status-stable-2ea44f)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)

The Request for Comments (RFC) process is the primary way we propose, discuss, and decide on major changes to Spider. It provides a formal, documented path from idea to implementation.

## On this page

- [When to use an RFC](#when-to-use-an-rfc)
- [The RFC Lifecycle](#the-rfc-lifecycle)
- [Writing an RFC](#writing-an-rfc)
- [Decision records (ADR)](#decision-records-adr)

---

## When to use an RFC

You should open an RFC when a change is substantial and requires community or maintainer consensus before implementation.

**Use an RFC for:**
- Major new features (e.g., adding a new core subsystem like the CLI or Queue).
- Architectural shifts (e.g., moving from one execution model to another).
- Deprecating or removing existing public APIs.
- Changes to project governance or the development lifecycle.

**Do NOT use an RFC for:**
- Bug fixes.
- Small additions to existing APIs.
- Internal refactoring that does not change behavior or public API.
- Documentation updates.

## The RFC Lifecycle

The RFC process moves through four distinct phases:

1. **Proposal:** An author drafts an RFC using the standard template and submits it as a Pull Request to the `docs/adr/` directory. The status is marked as `Proposed`.
2. **Discussion:** Maintainers and the community review the PR. The author updates the PR based on feedback. This phase lasts until consensus is reached or a maintainer calls for a decision.
3. **Acceptance (or Rejection):** The project owner or maintainers formally accept or reject the RFC. If accepted, the PR is merged, and the RFC becomes an active Architecture Decision Record (ADR).
4. **Implementation:** Work begins on the actual code change, referencing the accepted ADR.

## Writing an RFC

An RFC must explain *why* the change is necessary, *what* exactly is changing, and *how* it affects the rest of the system. We use the ADR format for all RFCs.

Create a new file in `docs/adr/` named sequentially (e.g., `ADR-0004-new-feature.md`):

```markdown
# ADR-0004: <Title>

**Status:** Proposed | Accepted | Superseded by ADR-000X
**Date:** YYYY-MM-DD

## Context
What situation forced this decision. Explain the problem, not the solution.

## Decision
What was decided, in one or two sentences.

## Consequences
What this makes easier, what it makes harder, what it forecloses.
```

## Decision records (ADR)

Once an RFC is accepted, it becomes an ADR. ADRs are immutable. If a past decision needs to be changed, a *new* RFC must be proposed to supersede the old one. We never edit the "Decision" section of a merged ADR.

## Changelog

- `1.0.0` — Initial version.
