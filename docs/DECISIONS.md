# Decision log

The canonical record of **why** this repository is the way it is: the reasoning and the **rejected alternatives** behind decisions that have closed. It is the guard against silently relitigating a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question, or picking an approach, check here first: the path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record (or make the case to revisit it); do not quietly re-decide.

**When a seam closes, record the verdict in both places.** Capture the *what*, *why* and rejected alternatives **here** (the cross-ticket index) **and** in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two in sync. This file does not replace the issue tracker, which stays the system of record for a single ticket's status.

See the [`design-decision-forks`](../.claude/rules/design-decision-forks.md) rule for how a fork is surfaced and driven to resolution before its verdict lands here.

## How to add an entry

Oldest first, one entry per closed decision, so **a new entry is appended to the end of the file**. Keep it terse; the issue carries the depth. Each entry is preceded by exactly one blank line, which `.claude/skills/decision-log/scripts/check-decision-log-order.mjs` enforces along with the date order. The file is marked `merge=union` in `.gitattributes`, so two branches that each append an entry merge without a conflict.

```markdown
## YYYY-MM-DD: <short decision title> (<#issue or area>)

**Decision.** <what was decided, in a sentence or two>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the GitHub issue holding the full reasoning>
```

---

## 2026-12-03: The PassCal Statamic add-on is its own repository (UAMS-Web/passcal#59)

**Decision.** `uams-web/aether-passcal` holds the Statamic add-on that puts PassCal events on a site, under the namespace `UAMSWeb\Aether\Passcal`. It moves out of `UAMS-Web/passcal`, is published on the `uams-web` vendor like every other add-on, and is to be MIT licensed. It started from the organization's add-on template.

**Why.** The PassCal application never loads the package: it does not require `statamic/cms`, so PHPStan cannot resolve the Statamic base classes there and the package was left out of analysis. In its own repository the whole package will be covered by PHPStan, Pest and the shared CI.

**Rejected.** Keeping the package under `packages/` in the PassCal repository: it would stay outside static analysis there. Keeping the `passcal/statamic-passcal` name and the `proprietary` license: the other add-ons are on the `uams-web` vendor and are MIT (Josh, 2026-12-03).

**Companion.** `UAMS-Web/passcal#59` (removal there) and `UAMS-Web/aether-passcal#7` (move here).

## 2026-12-03: The config key is `aether-passcal` (UAMS-Web/aether-passcal#7)

**Decision.** The settings are `config/aether-passcal.php`, read as `aether-passcal.*` and published under the `aether-passcal-config` tag. The package used `statamic-passcal` before the move. The `{{ passcal:events }}` tag handle, the setting names and the environment variables are unchanged.

**Why.** The key matches the package slug, as in the other add-ons, and Statamic merges and publishes that file itself. No site requires the package yet, so the rename breaks nothing; after the first release it would.

**Rejected.** Keeping `statamic-passcal`: it names the old package. Using `passcal`: it differs from the convention the other add-ons follow.

**Companion.** `UAMS-Web/aether-passcal#7`.

## 2026-12-03: The tag hands templates fields that are safe to print

**Decision.** Every string of the feed is encoded, without encoding an existing entity again. `date`, `repeats_until`, `thumbnail:html`, `description`, `contact_info` and `online_instructions` pass through an allowlist of HTML with `symfony/html-sanitizer`, which is a runtime dependency; only the first three, whose markup PassCal builds, keep `class`. A field is read to 100,000 bytes. `url`, `online_url` and `thumbnail` are empty unless they hold an `http` or `https` address.

**Why.** Antlers prints a variable as it is, and the feed carries text supplied by visitors of PassCal.

**Rejected.** Leaving it to each template: one omitted modifier exposes the site. Encoding the HTML fields too: descriptions and contact details lose their formatting.

**Companion.** `UAMS-Web/aether-passcal#7`.

## 2026-12-03: The add-on ships no Control Panel assets (#8)

**Decision.** The Vite sources, the committed build, the provider's `$vite` property, the `Built assets` job and the test pinning them are removed.

**Why.** The add-on is a server-rendered tag and registers nothing in the Control Panel; the built files were the template's empty entry points.

**Rejected.** Narrowing the `@pest-mutate-ignore` marker on `$vite`: it keeps a build, a job and npm dependencies for empty files.

**Companion.** `UAMS-Web/aether-passcal#8`.

## 2026-12-14: The `statamic/cms` floor is `^6.43.2` (#58)

**Decision.** `composer.json` requires `statamic/cms` `^6.43.2`, as every UAMS-Web repository does.

**Why.** The version in use is on the 6.43 or later line, so the older releases the constraint allowed were not tested.

**Rejected.** Keeping `^6.35`: it promises releases nothing runs against.

**Companion.** `UAMS-Web/aether-passcal#58`.

## 2026-12-14: CI runs `pest` on Windows as well as Linux (#65)

**Decision.** The `pest` job has a Windows leg (`windows-jobs: pest`). Every other job runs on Linux alone, and no job runs on macOS.

**Why.** #65 and #67 record the choice without its reasoning. The facts put to it: the add-on is developed on Windows and macOS, and parallel test workers can collide on files on Windows (#56).

**Rejected.** No Windows or macOS leg, which was the state before. A Windows leg for `mutate-ignore` as well. Windows and macOS legs (`all-platform-jobs`).

**Companion.** `UAMS-Web/aether-passcal#65`; built in `UAMS-Web/aether-passcal#67`.
