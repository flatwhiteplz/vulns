# AVideo — authentication bypass via stored password hash (EUVD-2026-81278)

- **Upstream project:** [WWBN AVideo](https://github.com/WWBN/AVideo) — open-source video streaming / media CMS platform (PHP)
- **Pinned version:** **v29.0** ← this is what's vulnerable
- **Category:** web (authentication / access control)
- **Difficulty:** intermediate

## Vulnerabilities reproduced

| ID | Class | Where | OWASP / CWE |
|----|-------|-------|-------------|
| [EUVD-2026-81278](https://euvd.enisa.europa.eu/) / [CVE-2026-92578](https://cveinfo.dev/cve/CVE-2026-92578) | Authentication bypass — stored password hash accepted as a credential | Login endpoint (`objects/login.json.php`) | A07:2021 (Identification & Auth. Failures) / [CWE-287](https://cwe.mitre.org/data/definitions/287.html) |

**What it is.** AVideo stores each user's password as `md5(whirlpool(sha1(<password>)))`.
The login path (`loginFromRequest()` / `encryptPasswordVerify()`) also treats that **already-stored
hash** as a valid credential: anyone who obtains the stored hash — from a database dump, a backup,
or a leaked config — can authenticate **as that user, including an administrator**, without ever
cracking it back to plaintext. The hash becomes password-equivalent (CVSS 3.1 **8.1** High /
CVSS 4.0 **9.2**; also tracked as `GHSA-hxf8-887x-mx5m` / `GHSA-fq38-jp6c-q4cx`).

**Fix timeline:**
- **v29.0** — stored hash accepted at login → **vulnerable** (this target).
- **v29.1.0** — login no longer accepts the stored hash → **fixed**.

> ENISA's EUVD portal was unreachable at the time this card was written, so the score, CWE and
> fixed-version boundary above come from the CVE trackers (CVE-2026-92578). Verify against the
> [ENISA entry](https://euvd.enisa.europa.eu/) and the
> [upstream project](https://github.com/WWBN/AVideo) before relying on the exact figures.

## Getting the source (read this first)

The app checkout is expected at **`repo/AVideo/`** (the whole `repo/` directory is `.gitignored`),
so the vulnerable application source is **not** vendored here — you supply it. Populate it with a
genuine AVideo **v29.0** tree before building:

```bash
git clone --depth 1 --branch 29.0 https://github.com/WWBN/AVideo.git repo/AVideo
```

The tree must look like a normal AVideo install (`index.php` + `objects/`, `view/`, `install/`,
`videos/` at its root). The build copies `repo/AVideo/` into the image's webroot.

## What this image is

A **minimal** web image: `php:8.3-apache` + the PHP extensions AVideo needs, serving the app from
`/var/www/html/AVideo`. It boots the web platform and exercises the HTTP auth layer — all this lab
needs. It deliberately **omits** the stock stack's transcoding and background services (ffmpeg,
yt-dlp, vosk, the Encoder/Live/socket stack), so video processing won't actually run.

```
EUVD-2026-81278/
├── README.md                          # you are here
├── .gitignore                         # ignores repo/
├── docker/
│   ├── Dockerfile.minimal             # php:8.3-apache + extensions, docroot = AVideo/
│   ├── Dockerfile.minimal.dockerignore
│   ├── apache-avideo.conf             # vhost; DocumentRoot = /var/www/html/AVideo
│   ├── docker-compose.minimal.yml     # web + MariaDB, named volumes
│   ├── docker-entrypoint.sh           # waits for DB, best-effort auto-install
│   └── install-main.php               # drives the installer from env vars
├── exploits/
│   └── request.sh                     # PoC: log in with the stored admin hash
└── repo/AVideo/                       # v29.0 checkout — NOT in git, you supply it
```

## How to run

> Prerequisite: **Docker** with the Compose plugin. Put a v29.0 checkout in `repo/AVideo/` first
> (see above).

```bash
cd docker
docker compose -f docker-compose.minimal.yml up --build -d
# -> http://localhost/      (first run auto-installs; login admin / admin)
docker compose -f docker-compose.minimal.yml logs -f avideo   # watch install
```

On first boot the entrypoint waits for MariaDB, then best-effort runs AVideo's installer. If
auto-install can't complete, the container still serves — finish setup at `/install/` in a browser.

### Keep it contained

- Served on host port **80** so asset URLs match `webSiteRootURL` (`http://localhost/`); to use
  another port, set `SERVER_NAME` to include it (e.g. `localhost:8080` with `"8080:80"`).
- Data lives in **named volumes** (`avideo_videos`, `avideo_db`).
- This image bakes a **known-weak admin** (`admin` / `admin`) and a **login auth bypass** — treat
  it as hostile and tear it down when done; never expose it beyond the lab host.

## Running the exploit

```bash
./exploits/request.sh        # targets http://localhost/
```

The PoC POSTs to `objects/login.json.php` with
`pass=ce48f3d53ea7893375edc5f47b369ca0` — the **stored** hash for the default admin password
(`md5(whirlpool(sha1("admin")))`), sent in place of a plaintext password. A vulnerable v29.0
accepts it and returns an authenticated admin session; a patched build rejects it. Swap in any
user's stored hash to log in as that user.

## How to tear down

```bash
cd docker
docker compose -f docker-compose.minimal.yml down -v   # removes containers AND volumes
```

## Remediation (the fix this lab teaches)

- **Upgrade to ≥ v29.1.0** — the login no longer accepts the stored hash as a credential. This is
  the real fix.
- **Defence in depth:** never let a stored authenticator double as the authenticating secret; apply
  a server-side transform (e.g. a slow password hash with a per-user salt) so the DB value is not
  itself replayable at the login endpoint.
- **Detection:** alert on login attempts whose submitted `pass` value already equals a stored hash,
  and on admin logins from unexpected sources; rotate password hashes after any suspected DB/backup
  exposure.

## Tag-along notes

- **Status:** ✅ ready — minimal image boots end-to-end once a real v29.0 checkout is in
  `repo/AVideo/`; `exploits/request.sh` demonstrates the bypass against the default admin.
- **Third-party licensing:** WWBN AVideo is **proprietary** — any checkout placed in `repo/` stays
  under its own upstream license; only this project's own lab files (`docker/`, this card, exploits)
  are MIT per the repo root.
