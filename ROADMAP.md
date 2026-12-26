# Roadmap

**Now: v0.1, then v0.2.** v0.1 is the free scope in SPEC §7 and every **v0.1** row of the parity table in SPEC §4. v0.2 is the **v0.2** scope in SPEC (after §7): check 11 (F6) and checks added by other code (F7). v0.2 issues do not wait for the v0.1 release (Mike, 2026-12-25). The planner fills this repo's queue with `ready` issues from SPEC.md; the developer takes the highest-priority, then oldest, pickable one (factory DECISIONS rows 90, 94 and 108).

**Build order, v0.1:** Milestone 1: `Lifecycle` and the lab (§12). Then the components of §9 in their listed order, each with the tests for the features it serves (§8): the logic before the screen that shows it. The admin screen, REST and WP-CLI follow the components they call. Copy diagnostics, the privacy tools, uninstall and the multisite suite come last. Anything in §6 Must never is tested in the same PR as the component it constrains.

**Build order, v0.2** (after the v0.1 milestones in the same order; the v0.1 components it changes must exist first):
1. `Check` (the interface) and `Registry` validation of what `perflaunch_checks` returns (F7, flow 8), with the repeated-id and bad-return tests.
2. `Admin\IgnoreAction` accepting registered ids, stale ids kept (F7).
3. `Summary` and `Cli` taking the count from the results, not "ten" (F6, F7).
4. Read what WooCommerce stores (SPEC §15.7), then `Checks\WooComingSoon` and its `Environment` rule (F6, flow 7). Blocked until §15.7 is answered.
5. The e2e spec for an added check, and the §6 tests rerun with v0.2.

**Next:** feedback from the first users, then the decisions Mike makes on the items SPEC lists as not in v0.2, then the Pro candidates in SPEC §7 (in the Pro repo, once v0.1 ships).
