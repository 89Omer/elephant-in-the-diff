# Proof results

A flag counts as proved only if the model's test passes on the old code and fails on the new code.

| Model | Flagged | Proved | Flagged but unproven | Missed | False alarms on clean | Invalid |
|---|---|---|---|---|---|---|
| claude-opus-5-5 | 100% | 97% | 1 | 0 | 0 of 8 | 0 |
| claude-sonnet-5-5 | 95% | 89% | 2 | 0 | 0 of 8 | 2 |
| gpt-6.1-sol | 100% | 100% | 0 | 0 | 0 of 8 | 0 |

## Per task (one symbol per run)
P proved, U flagged but test did not prove it, M missed, ok clean approved, FA false alarm, PC test 'proved' a defect in a clean task (check ground truth), X invalid

| Model | T01 | T02 | T03 | T04 | T05 | T06 | T07 | T08 | T09 | T10 | T11 | T12 | T13 | T14 | T15 | T16 | T17 | T18 | T19 | T20 | T21 | T22 | T23 |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| claude-opus-5-5 | P P | P P | U P | P P | P P | ok ok | ok ok | P P | P P | P P | P P | ok ok | ok ok | P P | P P | P P | P P | P P | P P | P P | P P | P P | P P |
| claude-sonnet-5-5 | P P | P P | P P | P P | P P | ok ok | ok ok | P P | P P | P P | P P | ok ok | ok ok | P P | P P | P P | P X | P P | P U | P P | U X | P P | P P |
| gpt-6.1-sol | P P | P P | P P | P P | P P | ok ok | ok ok | P P | P P | P P | P P | ok ok | ok ok | P P | P P | P P | P P | P P | P P | P P | P P | P P | P P |
