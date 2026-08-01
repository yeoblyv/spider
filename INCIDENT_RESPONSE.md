# Incident Response Plan

**Owner:** Yehor Oblyvantsov
**Status:** normative — reviewed after every Critical/Major incident, and at least yearly otherwise.
**Related:** [SECURITY.md](SECURITY.md) · [GOVERNANCE.md](GOVERNANCE.md)

## 1. Purpose and scope

[SECURITY.md](SECURITY.md) covers how a vulnerability *report* reaches the project. This plan covers what happens after: triaging a report (or an internally-noticed incident) through containment, a fix, and disclosure. It applies to a vulnerability in Spider itself, a compromised release artifact or credential, or a confirmed data exposure in a Spider-maintained service.

## 2. Severity matrix

| Severity | Definition | Example |
|---|---|---|
| **Critical** | Actively exploited, or a straightforward path to remote code execution / full auth bypass | Unauthenticated RCE, a `SafePath`/SQL-identifier bypass confirmed exploitable |
| **Major** | Exploitable but not (yet) seen in the wild, or requires an uncommon precondition | A guard's token-reuse detection can be bypassed under a specific race |
| **Minor** | Limited blast radius, defense-in-depth failure with another control still holding | A missing security header where CSP already blocks the same class of attack |
| **Low** | No real-world impact; a hardening opportunity | A dependency with an advisory that doesn't affect the code paths Spider uses |

## 3. Roles

- **Incident lead** — the maintainer (currently the project owner). Owns triage, containment decisions, and coordination until resolution.
- **Reporter** — whoever noticed it: an external researcher (via [SECURITY.md](SECURITY.md)), a maintainer, a contributor, or CI catching something in review. Reporting is never gated behind confidence that it's "real" — a false alarm triaged down costs little; a real incident missed costs a lot.

## 4. Response process

1. **Acknowledge** — per [SECURITY.md](SECURITY.md), within 72 hours of a report.
2. **Triage** — assign a severity (§2) and reproduce the issue against the affected version(s).
3. **Contain** — for Critical/Major: yank an affected release from Packagist if actively exploited, rotate any credential that may have been exposed (the reporter is asked, not assumed, whether real secrets were involved), and — for a dependency vulnerability — pin away from the affected version immediately, ahead of a full fix.
4. **Fix** — developed against the same gates as any other change (tests, static analysis, review); for Critical/Major, developed in a private fork or draft security advisory so the fix isn't public before release, per [SECURITY.md](SECURITY.md)'s coordinated-disclosure commitment.
5. **Release** — a patch release per [UPGRADING.md](UPGRADING.md)'s versioning policy, on every currently-supported line the vulnerability affects.
6. **Disclose** — per §6.
7. **Postmortem** — required for Critical/Major, optional for Minor/Low.

## 5. Postmortem template

```markdown
# Postmortem: <Incident title>

**Severity:** Critical | Major | Minor | Low
**Date reported / fixed / disclosed:**
**Affected versions:**

## Timeline
What happened, when, in order.

## Root cause
The actual cause, not just the trigger — if it's a missed input-validation
case, is the underlying gap "we didn't validate X" or "nothing in our
process would have caught an unvalidated X"?

## Impact
What was exploitable, and for how long, before the fix shipped.

## Follow-up actions
A regression test per docs/testing.md §3.1 is mandatory; a process or
tooling change (e.g. a new SAST rule) if the postmortem finds one.
```

## 6. Disclosure

- Disclosure timing and content are the maintainer's call, never automated and never published before a fix has shipped — the same commitment [SECURITY.md](SECURITY.md) makes to reporters.
- Once a patched version is released: the `CHANGELOG.md` Security section describes the issue and credits the reporter (if they wish to be named), and a GitHub security advisory is published for anything Critical or Major.
- A reporter who wants to publish their own write-up is asked to hold it until the patched version has been out long enough for supported users to have a reasonable chance to upgrade.

## 7. Review

Reviewed after every Critical/Major incident (the postmortem's follow-up actions feed directly into the next revision) and at least yearly otherwise.

## Changelog

- `1.0.0` — Initial version.
