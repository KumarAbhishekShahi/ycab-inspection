# ADR-0004 Keep both Sealing and Dampness
Status: Proposed — confirm with client · 2026-12-12

**Context.** Old reports have "Sealing" (Good…); the new spec has "Dampness" instead.

**Decision.** Keep both. Sealing (Good / Average / Poor) [ASSUMPTION on values] affects how well the
house holds the clean-air positive pressure — core to Y-CAB performance. Dampness is a separate
condition (mould, wall damage near mounting).

**Why.** Different facts; dropping Sealing loses information present in every historical report.
Remove later via a CR if the client says Sealing is no longer assessed.
