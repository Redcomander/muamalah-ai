# ADR-002: Shared-hosting runtime

Status: accepted as Phase 0 design direction; implementation and verification pending.

## Context and alternatives

Workers cannot persist and host root is unavailable.

## Decision

Build SPA off-host; run Laravel/MySQL on HTTPS Apache with bounded database worker cron.

## Consequences and validation

Verify web/CLI PHP parity, worker hard limit and native offline smoke. See [phase plan](../14-development-roadmap.md) and [acceptance tests](../12-testing-strategy.md).
