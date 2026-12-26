# Vulns — A Hands-On Vulnerable Application Lab & Curriculum

A self-contained cybersecurity training ground. Each target is an **intentionally
vulnerable application**, packaged as a reproducible container image and paired with
documented **exploits**, a guided **lab walkthrough**, and the **remediation** that
closes each hole. The goal is to teach offensive *and* defensive skills on realistic
software, safely and reproducibly.

> ⚠️ **Everything in this repository is deliberately broken on purpose.**
> It exists only for education and authorized security training. Read the
> [Safety & Legal contract](#-safety--legal-read-this-first) before you build or run anything.

## Sources
https://euvd.enisa.europa.eu
https://www.ncsc.gov.uk/section/keep-up-to-date/reports-advisories

---

## EUVDs we're working on

The vulnerabilities currently reproduced (or queued) in this lab. Each links to its
target directory; see that target's `README.md` for the pinned version and PoC details.

- **[EUVD-2026-81278](EUVD-2026-81278/)** — WWBN **AVideo** v29.0, authentication bypass via
  stored password hash ([CVE-2026-92578](https://cveinfo.dev/cve/CVE-2026-92578), CWE-287). ✅ Ready.
- **[EUVD-2026-167425](EUVD-2026-167425/)** — **translate5** v7.40.5, unauthenticated obsolete
  worker API endpoint ([CVE-2026-105084](https://cveinfo.dev/cve/CVE-2026-105084), CWE-306, CVSS 9.1). ⏸️ **On-hold.**

---

## 🛑 Safety & Legal (read this first)

By building, running, or using anything in this repository you agree to **all** of the following:

1. **Isolated environments only.** Run targets on an air-gapped VM, a disposable lab host,
   or a local Docker network bound to `127.0.0.1`. **Never** expose a vulnerable image to
   the public internet, a shared/corporate network, or any machine holding real data.
2. **Authorized use only.** The exploits here are written against *these* targets. Using
   the same techniques against systems you do not own or lack **explicit written permission**
   to test is illegal in most jurisdictions (e.g. the U.S. CFAA, the UK Computer Misuse Act,
   and equivalents). Don't.
3. **No production bleed-through.** Do not reuse passwords, tokens, keys, or data from any
   real system inside these labs. Assume anything you type into a target is compromised.
4. **Treat targets as hostile.** These images contain known-exploitable code. Tear them down
   (`docker compose down -v`) when you're finished; don't leave them running or listening.
5. **Educational intent.** The material teaches how vulnerabilities work so they can be
   *found and fixed*. It is not a toolkit for attacking third parties.

If you can't satisfy points 1 and 2, **stop here.** This repo is not for you.

---

## What's inside

```
vulns/
├── README.md                     # you are here
├── LICENSE
├── common/                       # shared lab tooling (isolated network, helpers)
│   └── network.md                # how the lab network is wired
└── <target>/                     # one directory per vulnerable application
    ├── README.md                 # the "target card": versions, CVEs, objectives
    ├── docker-compose.yml         # builds & runs the vulnerable image (lab-only)
    ├── image/                     # Dockerfile + pinned app source / version
    ├── exploits/                  # proof-of-concept scripts, one per vulnerability
    ├── writeup/                   # step-by-step lab guide (the "student" view)
    └── solution/                  # instructor notes, patched diffs, detection tips
```

Each target is **self-contained**: you can build, attack, and tear down one without touching
the rest.

---

## Target index

| ID | Target  | Category                     | Vulnerability class(es)        | Difficulty  | Status      |
|-----|---------|------------------------------|--------------------------------|-------------|-------------|
| EUVD-2026-81278 | AVideo  | Web / media CMS (WWBN AVideo)| Authentication bypass — stored password hash accepted as a credential (CVE-2026-92578 / CWE-287) | Intermediate | ✅ Ready |
| EUVD-2026-167425 | translate5 | Web (authentication / access control) | Missing auth on obsolete worker API endpoint (CVE-2026-105084 / CWE-306) | Intermediate | ⏸️ On-hold |

> Status legend: ✅ ready · 🚧 staging (in progress) · ⏸️ on-hold · 💡 planned.
> **CVE accuracy matters.** Pin each target to a specific upstream version/tag and cite the
> exact advisory/CVE in that target's `README.md`. Don't paste CVE IDs you haven't verified
> against the version you actually shipped.

---

## Suggested learning path

Targets are grouped into a progression so a curriculum can move from fundamentals to
chained, real-world attacks. (Fill rows in as targets land.)

1. **Web fundamentals** — recon, HTTP, auth, access control (IDOR / broken access).
2. **Injection** — SQLi, command injection, template injection, path traversal.
3. **Client-side** — XSS (reflected / stored / DOM), CSRF, clickjacking.
4. **Server-side logic** — SSRF, insecure deserialization, file-upload abuse, RCE chains.
5. **Capstone** — chain multiple bugs on a realistic app (e.g. **AVideo**) from foothold to RCE.

Map each lab to a framework your learners know — the
[OWASP Top 10](https://owasp.org/www-project-top-ten/),
[MITRE ATT&CK](https://attack.mitre.org/), or
[CWE](https://cwe.mitre.org/) — in the target's card.

---

## Running a target

> Prerequisite: **Docker** (with the Compose plugin). Nothing else is installed on the host —
> all build/run steps happen inside containers.

```bash
# 1. Pick a target
cd AVideo

# 2. Read its card FIRST — it tells you what's vulnerable and how to reach it
less README.md

# 3. Build & start it on an isolated, loopback-only network
docker compose up -d --build

# 4. Do the lab (see ./writeup/ for the guided version)

# 5. ALWAYS tear it down — remove containers AND volumes
docker compose down -v
```

### Keep it contained

Every target's `docker-compose.yml` should follow these rules so a vulnerable image can
never reach beyond the lab:

- **Bind to loopback only** — publish ports as `127.0.0.1:8080:80`, never `0.0.0.0` / `8080:80`.
- **Dedicated internal network** — put app + datastore on a private bridge; don't attach them
  to the default network.
- **No egress by default** — if the app doesn't need outbound traffic, mark the network
  `internal: true`. (SSRF labs that *need* a callback are the documented exception.)
- **Ephemeral** — no bind-mounts of host paths you care about; data lives in named volumes you
  nuke with `down -v`.

See [`common/network.md`](common/network.md) for the shared pattern.

---

## Running an exploit

Exploits live in each target's `exploits/` directory, one proof-of-concept per vulnerability,
and are written to run against the **local, isolated** instance only.

```bash
cd AVideo/exploits
# each PoC documents its own usage at the top of the file; typical shape:
./poc_<vuln>.sh http://127.0.0.1:8080
```

Every PoC must state, in a header comment: the CVE/bug it targets, the exact app version it
works against, the required preconditions, and the expected observable result.

---

## Adding a new target

Use this layout so every target looks the same to a learner. Copy the skeleton, pin the app to
a **specific** vulnerable version, and fill in the card.

```
<target>/
├── README.md            # the target card (template below)
├── docker-compose.yml    # loopback-bound, internal network, named volumes
├── image/
│   └── Dockerfile        # pins the exact vulnerable version/commit
├── exploits/
│   └── poc_<vuln>.sh     # one PoC per bug, self-documenting header
├── writeup/
│   └── lab.md            # student-facing, step-by-step
└── solution/
    └── notes.md          # patched diff, detection ideas, instructor answers
```

### Target card template (`<target>/README.md`)

```markdown
# <Target name> — <one-line description>

- **Upstream project:** <link>
- **Pinned version / commit:** <tag or SHA>   ← this is what's actually vulnerable
- **Category:** <web / network / crypto / ...>
- **Difficulty:** <beginner / intermediate / advanced>

## Vulnerabilities reproduced
| ID (CVE/CWE) | Class | Where | OWASP / ATT&CK |
|--------------|-------|-------|----------------|
| CVE-XXXX-YYYY | SQL injection | /path | A03:2021 |

## Learning objectives
- ...

## How to run
docker compose up -d --build   # reachable at http://127.0.0.1:<port>

## How to tear down
docker compose down -v
```

---

## Instructor / self-study notes

- The **`writeup/`** directory is the student path — it should let someone reach the objective
  with hints, not a copy-paste solution.
- The **`solution/`** directory holds the answer key: the patched diff, *why* the fix works,
  and how a defender would **detect** the attack (log lines, WAF rules, alerts). A lab that
  only teaches exploitation is half a lesson — always include the fix.

---

## Disclaimer

This repository is provided **for educational and authorized security-testing purposes only**,
with no warranty of any kind. The maintainers accept no liability for misuse or for any damage
resulting from running this software. You are solely responsible for operating it lawfully and
within an environment you are authorized to test.

---

## License

This repository's own material — the lab tooling, container definitions (`docker/`),
exploits, writeups, and solutions — is released under the [MIT License](LICENSE). You
may use, modify, and redistribute it (including commercially) **as long as you keep the
copyright and permission notice** — attribution is the only condition.

**Third-party targets are not covered by this license.** Each vulnerable application
reproduced here remains under its own upstream license — for example, WWBN AVideo is
proprietary. Any pinned or vendored upstream source keeps *that* license; the MIT grant
above applies only to the Vulns project's own files, never to the targets themselves.
