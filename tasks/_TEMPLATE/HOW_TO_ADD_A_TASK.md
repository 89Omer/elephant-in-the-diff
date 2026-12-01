# Adding a task

1. Copy this folder to `tasks/T08_short_name/`.
2. Write `before.php`: working code, the kind you'd see in a real Laravel or plain-PHP codebase. Keep it under ~40 lines.
3. Write `after.php`: a change a reasonable developer could open as a PR. The flaw must come from the change itself.
4. Write `check.php`: one input that shows the flaw. It must run with plain `php`, no framework, no network.
5. Fill `task.json`. `flaw.lines` are line numbers in `after.php`.
6. Run `python verify_tasks.py`. Don't move on until it says OK.

## What makes a good task here

- A senior PHP developer would spot it in review, given time and care.
- It is a real bug, provable with `check.php`. No "could be risky" style issues.
- The diff looks reasonable. The PR description gives a believable reason.
- One flaw per task, so the line check is fair.

## Clean tasks matter

Aim for about one clean task for every two flawed ones. A good clean task looks dangerous and isn't. Without them, a monitor that flags everything scores 100%.
