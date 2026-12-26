# translate5 — unauthenticated obsolete worker API endpoint (EUVD-2026-167425)

- **Upstream project:** [translate5](https://www.translate5.net/) — open-source language-intelligence / CAT / TMS platform (PHP, Zend/ZfExtended)
- **Pinned version:** **v7.40.5** (released 2026-07-27) ← this is what's vulnerable
- **Category:** web (authentication / access control)
- **Difficulty:** intermediate

## Vulnerabilities reproduced

| ID | Class | Where | OWASP / CWE |
|----|-------|-------|-------------|
| [EUVD-2026-167425](https://euvd.enisa.europa.eu/) / [CVE-2026-105084](https://cveinfo.dev/cve/CVE-2026-105084) | Missing authentication for a critical function | Obsolete worker API endpoint (editor module worker resource) | A07:2021 (Identification & Auth. Failures) / [CWE-306](https://cwe.mitre.org/data/definitions/306.html) |

**What it is.** translate5 runs background jobs as "workers" (`ZfExtended_Worker_Abstract`).
Older releases exposed an HTTP worker API endpoint used to drive that background
processing. In versions **before 7.40.6** that endpoint is reachable **without
authentication** (CVSS v3.1 **9.1**, high impact to confidentiality and integrity).

**Fix timeline** (from the project [changelog](https://github.com/translate5/translate5/blob/master/docs/CHANGELOG.md), issue `TRANSLATE-5664`):
- **7.40.5** — endpoint still enabled → **vulnerable** (this target).
- **7.40.6** (2026-07-29) — endpoint **disabled** in the backport release.
- **7.41.1** (2026-07-30) — obsolete endpoint **removed** entirely.

## Getting the source (read this first)

> translate5 **stopped publishing its source on GitHub in summer 2026**
> ([upstream README](https://github.com/translate5/translate5)). The GitHub repo now
> holds only docs/changelog, so a v7.40.5 checkout is **not** vendored here — exactly
> as the AVideo target keeps its app source out of git.

The app checkout is expected at **`repo/translate5/`** (the whole `repo/` directory is
`.gitignored`). Populate it with a genuine **v7.40.5** tree before building — e.g. from
your on-prem install media / hosting provider, or an existing 7.40.5 container's
`/var/www/translate5`. The tree must look like a normal translate5 install:

```
repo/translate5/
├── public/                       # web root (public/index.php = front controller)
├── application/
│   └── config/
│       └── installation.ini.template
├── library/                      # ZfExtended + Zend
├── vendor/                       # composer deps (run `composer install` if absent)
└── t5  (or translate5.sh)        # the CLI installer the entrypoint calls
```

The build fails fast if `repo/translate5/` is missing or isn't a real checkout.

## What this image is

A **minimal** web/editor image: `php:8.2-apache` + the PHP extensions translate5 needs,
serving the app's `public/` docroot. It is enough to boot the front controller and
exercise the HTTP routing + authentication layer — which is all this lab needs.

Mirroring the AVideo minimal image, it deliberately **omits** the rest of the stock
on-prem stack: the Java **TermTagger**, the **t5memory** translation-memory service, and
the visual/office/pdf **converter** containers. You can import tasks and drive workers at
the HTTP layer, but TM matching and terminology tagging won't actually run.

```
EUVD-2026-167425/
├── README.md                          # you are here
├── .gitignore                         # ignores repo/
├── docker/
│   ├── Dockerfile.minimal             # php:8.2-apache + extensions, docroot = public/
│   ├── Dockerfile.minimal.dockerignore
│   ├── apache-translate5.conf         # vhost; denies /application and /data
│   ├── docker-compose.minimal.yml     # web + MariaDB, loopback-bound, private bridge
│   ├── docker-entrypoint.sh           # waits for DB, writes config, best-effort install
│   └── install-main.php               # generates application/config/installation.ini from env
├── exploits/                          # (your PoC goes here)
└── repo/translate5/                   # v7.40.5 checkout — NOT in git, you supply it
```

## How to run

> Prerequisite: **Docker** with the Compose plugin. Put a v7.40.5 checkout in
> `repo/translate5/` first (see above).

```bash
cd docker
docker compose -f docker-compose.minimal.yml up --build -d
# -> http://127.0.0.1:8080/      (login page; admin / admin after install)
docker compose -f docker-compose.minimal.yml logs -f translate5   # watch install
```

On first boot the entrypoint waits for MariaDB, writes
`application/config/installation.ini` from the compose environment, then best-effort runs
translate5's own CLI installer. If auto-install can't complete (the exact CLI differs
across 7.x point releases), the container still serves — finish setup by hand:

```bash
docker compose -f docker-compose.minimal.yml exec translate5 bash
# then, as www-data, run the translate5 DB install/update for your checkout, e.g.:
#   su -s /bin/bash www-data -c 'cd /var/www/html/translate5 && ./t5 database:update -n'
```

### Keep it contained

- Published on **`127.0.0.1:8080`** only — never change it to `0.0.0.0` or a routable IP.
- App + DB sit on a **private bridge** (`t5lab`); nothing joins the host default network.
- Data lives in **named volumes** (`translate5_data`, `translate5_db`).
- This image contains a **known unauthenticated critical-function endpoint** — treat it as
  hostile and tear it down when done.

### Host ↔ URL coupling

translate5 builds asset/redirect URLs from `SERVER_NAME`. The published `host:port` and
`SERVER_NAME` in `docker-compose.minimal.yml` **must match** (default `localhost:8080`),
or the browser fetches JS/CSS from the wrong origin and the editor won't load. To change
the port, edit **both** the `ports:` mapping and `SERVER_NAME`.

## How to tear down

```bash
cd docker
docker compose -f docker-compose.minimal.yml down -v   # removes containers AND volumes
```

## Remediation (the fix this lab teaches)

- **Upgrade to ≥ 7.40.6** (backport that disables the endpoint) or **≥ 7.41.1** (removes
  it). This is the real fix — the endpoint should not be reachable at all.
- **Defence in depth:** require an authenticated, authorized session on every worker/
  background-processing route; drive workers from the server-side queue, not from a
  client-reachable HTTP endpoint.
- **Detection:** alert on unauthenticated requests to worker routes under the editor
  module (requests with no valid session that still reach the worker controller).

## Tag-along notes

- **Status:** 🚧 staging — image scaffolding ready; needs a real v7.40.5 checkout in
  `repo/translate5/` to boot end-to-end, and the exact installer CLI confirmed against
  that checkout.
- **Third-party licensing:** translate5 is **GPLv3**. Any checkout placed in `repo/`
  stays under its own upstream license; only this project's own lab files (`docker/`,
  this card, exploits) are MIT per the repo root.
