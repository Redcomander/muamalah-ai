# ADR-003: Same-origin access

Status: accepted as Phase 0 design direction; implementation and verification pending.

## Context and alternatives

Token storage and cross-origin cookies complicate prototype security.

## Decision

Use Sanctum session cookies, CSRF and per-object policies; roles alone do not grant enrollment access.

## Consequences and validation

Verify CSRF and cross-course denial. See [phase plan](../14-development-roadmap.md) and [acceptance tests](../12-testing-strategy.md).
