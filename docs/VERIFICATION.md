# Current Fusion milestone verification

For the current Guided Walkthroughs and Defense Materials build, read [the milestone handoff](FUSION_WALKTHROUGHS_DEFENSE.md) and `verification/FUSION_WALKTHROUGHS_DEFENSE_CHECKS.txt`. The checks distinguish the 11 actual-view tours, focused client behavior, guide rendering and database-free PHP rules from native MySQL acceptance and a live seeded rehearsal, which remain unexecuted. The preceding [Board and Supplies report](FUSION_BOARD_SUPPLIES.md) remains historical evidence for that milestone.

The following results are historical baseline verification and do not certify the new milestone's native database behavior.

# Historical local verification

PHP 8.4 and MariaDB 11.8, offline demo configuration. Two isolated copies exercised both the original 31-table migration and the fresh setup. Each produced 24 base tables, 6 views, 274 columns and 51 foreign key constraints. The catalog includes one composite foreign key. Both runs reconciled 79 seeded catalog rows and the migration was rerun to check retry behavior.

On a disposable demo database run:

```bash
php tests/run_all.php
php tests/event_storage.php
php tests/optimization.php
```

The three suites passed 36, 7 and 11 checks. Additional checks covered dashboard rendering, quote approval, starting a repair, and repeated receipt submission. The repeated submission left one receipt. Three old demo logs were exported and then pruned on an isolated copy. Email and SMS used offline transports.

## Technician queue benchmark

Local median milliseconds from three timed reads following one warm-up per size. Each synthetic data set included the original 15 seed tickets. Extra tickets belonged to one technician and branch with two quotes each. The previous PHP path loaded all matching tickets then took the first ten. The revised path counted matching tickets, selected ten ordered IDs, and fetched their joined records. First-page IDs and counts matched at each size.

| Total tickets | Matching | Previous (ms) | Revised (ms) |
|---:|---:|---:|---:|
| 1,000 | 991 | 21.49 | 14.57 |
| 10,000 | 9,991 | 182.70 | 26.42 |
| 100,000 | 99,991 | 2,082.48 | 21.36 |

These timings cover the first technician page on a single local client. They exclude browser rendering, network latency, the full status board, and concurrent workloads. The interactive board still retrieves the full selected branch for its filters and stage counts.
