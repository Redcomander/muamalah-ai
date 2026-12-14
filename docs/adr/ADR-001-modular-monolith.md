# ADR-001: Modular monolith

Status: accepted as Phase 0 design direction; implementation and verification pending.

## Context and alternatives

Microservices add deployment and network overhead on cPanel.

## Decision

Use Laravel modules with explicit use-case boundaries and shared MySQL transaction where required.

## Consequences and validation

Verify second domain and architecture boundary tests. See [phase plan](../14-development-roadmap.md) and [acceptance tests](../12-testing-strategy.md).
