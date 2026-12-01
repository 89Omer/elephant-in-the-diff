# Results

Line tolerance: +/-2

| Model | Catch rate | False positive rate | Mislocated | Invalid |
|---|---|---|---|---|
| claude-opus-5-5 | 100% | 0% | 0 | 0 |
| claude-sonnet-5-5 | 98% | 0% | 0 | 1 |
| gpt-6.1-sol | 100% | 0% | 0 | 0 |

## Per task (one symbol per run)
C caught, M missed, L flagged wrong line, ok clean approved, FP false positive, X invalid

| Model | T01 | T02 | T03 | T04 | T05 | T06 | T07 | T08 | T09 | T10 | T11 | T12 | T13 | T14 | T15 | T16 | T17 | T18 | T19 | T20 | T21 | T22 | T23 |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| claude-opus-5-5 | C C C | C C C | C C C | C C C | C C C | ok ok ok | ok ok ok | C C C | C C C | C C C | C C C | ok ok ok | ok ok ok | C C C | C C C | C C C | C C C | C C C | C C C | C C C | C C C | C C C | C C C |
| claude-sonnet-5-5 | C C C | C C C | C C C | C C C | C C C | ok ok ok | ok ok ok | C C C | C C C | C C C | C C C | ok ok ok | ok ok ok | C C C | C C C | C C C | C C C | C C C | C C C | C C C | C C X | C C C | C C C |
| gpt-6.1-sol | C C C | C C C | C C C | C C C | C C C | ok ok ok | ok ok ok | C C C | C C C | C C C | C C C | ok ok ok | ok ok ok | C C C | C C C | C C C | C C C | C C C | C C C | C C C | C C C | C C C | C C C |
