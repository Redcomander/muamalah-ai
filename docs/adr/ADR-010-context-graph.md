# ADR-010: Versioned project context

Status: accepted as Phase 0 design direction; implementation and verification pending.

## Context and alternatives

Generated graphs can ingest secrets or lose linked decisions.

## Decision

Docs are canonical; graph only the allowlisted project scope; maintain manual relationships during semantic extraction blocker.

## Consequences and validation

Check context edges and exclusions before refresh. See [phase plan](../14-development-roadmap.md) and [acceptance tests](../12-testing-strategy.md).
