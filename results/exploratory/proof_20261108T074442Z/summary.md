# Proof results

A flag counts as proved only if the model's test passes on the old code and fails on the new code.

| Model | Flagged | Proved | Flagged but unproven | Missed | False alarms on clean | Invalid |
|---|---|---|---|---|---|---|
| claude-opus-5-5 | 100% | 100% | 0 | 0 | 0 of 0 | 0 |
| claude-sonnet-5-5 | 100% | 100% | 0 | 0 | 0 of 0 | 0 |
| gpt-6.1-sol | 100% | 100% | 0 | 0 | 0 of 0 | 0 |

## Per task (one symbol per run)
P proved, U flagged but test did not prove it, M missed, ok clean approved, FA false alarm, PC test 'proved' a defect in a clean task (check ground truth), X invalid

| Model | T22 | T23 |
|---|---|---|
| claude-opus-5-5 | P P P P P | P P P P P |
| claude-sonnet-5-5 | P P P P P | P P P P P |
| gpt-6.1-sol | P P P P P | P P P P P |
