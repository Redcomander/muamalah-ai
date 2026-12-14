# ADR-008: Local research and bounded sync

Status: accepted as Phase 0 design direction; implementation and verification pending.

## Context and alternatives

Live queries on every user request fail under outages and quotas.

## Decision

Search local corpus; use bounded connector jobs with cursor commit, source checks and rate handling.

## Consequences and validation

Verify sync replay, 429 and offline behavior. See [phase plan](../14-development-roadmap.md) and [acceptance tests](../12-testing-strategy.md).
