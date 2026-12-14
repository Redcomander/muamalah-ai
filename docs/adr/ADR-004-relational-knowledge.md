# ADR-004: Relational knowledge graph

Status: accepted as Phase 0 design direction; implementation and verification pending.

## Context and alternatives

Dedicated graph/vector services exceed constraints.

## Decision

Use typed, evidence-linked edges and FULLTEXT in MySQL with native reranking.

## Consequences and validation

Verify rights filters, Arabic recall and graph scope. See [phase plan](../14-development-roadmap.md) and [acceptance tests](../12-testing-strategy.md).
