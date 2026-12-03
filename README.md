# WP fail2ban

[![Release line](https://img.shields.io/badge/Canonical-6.x-blue?logo=github)](https://github.com/wp-fail2ban/wp-fail2ban/releases)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)](https://docs.wp-fail2ban.com/en/6.3/installation/requirements.html)
[![Composer](https://img.shields.io/badge/Composer-available-885630?logo=composer)](https://packagist.org/packages/wp-fail2ban/wp-fail2ban)
[![License](https://img.shields.io/badge/licence-GPL--3.0--only-blue)](https://www.gnu.org/licenses/gpl-3.0.html)
[![Documentation](https://img.shields.io/badge/docs-manual-blue)](https://docs.wp-fail2ban.com/en/6.3/)

[![Signed tags](https://img.shields.io/badge/git%20tags-GPG%20signed-2e7d32?logo=git&logoColor=white)](https://github.com/wp-fail2ban/wp-fail2ban/tags)
[![Signed archives](https://img.shields.io/badge/release%20archives-GPG%20signed-2e7d32?logo=gnuprivacyguard&logoColor=white)](https://github.com/wp-fail2ban/wp-fail2ban/releases)
[![SBOM](https://img.shields.io/badge/SBOM-included-blue)](assets/bom.json)

**Got a firewall? Use it.**

WP fail2ban (WPf2b) integrates WordPress with [fail2ban](https://github.com/fail2ban/fail2ban), enabling your server's firewall to act on security events detected inside WordPress.

If you're already running fail2ban, WPf2b is the missing link. Your web server's access log can tell you that someone made a request to `wp-login.php`; WordPress can tell you whether the authentication failed, and WPf2b makes that information available to fail2ban.

```text
WordPress → WP fail2ban → syslog / journald → fail2ban → firewall
```

WordPress does not need permission to modify the firewall. You retain control of the ban policy and enforcement at the host level.

WPf2b has been protecting WordPress sites since 2011. This is the release repository for the **Canonical** edition of WP fail2ban. Both the current (6.x) and long-term support (5.x) release lines are available here. This README describes the current release line.

## Features

- Authentication logging, including REST API and XML-RPC failures.
- Protection against user enumeration, with optional email-only authentication and blocking of specified usernames.
- Detection of XML-RPC multicall authentication abuse.
- Logging of comment abuse, spam, pingbacks, trackbacks, and password reset requests.
- Configurable syslog facilities, journald support, and trusted proxy handling for IPv4 and IPv6.
- A logging API for third-party WordPress plugins to integrate with fail2ban.
- QuickStart configuration, Site Health integration, and a dashboard showing recent syslog messages.
- WP-CLI support via the companion [WP fail2ban CLI](https://github.com/wp-fail2ban/wp-fail2ban-cli).

WPf2b does not create any database tables in the Canonical edition.

## Integration with fail2ban

WPf2b generates application-level log messages, for example:

```text
Dec  1 12:00:00 web01 wordpress(example.org)[1234]: Authentication failure for alice from 192.0.2.42
Dec  1 12:00:03 web01 wordpress(example.org)[1235]: Blocked user enumeration attempt from 192.0.2.42
```

The supplied filters distinguish between different kinds of activity, so you don't have to treat every event as equally hostile:

| Filter | Intended use |
| --- | --- |
| `wordpress-hard.conf` | Events for which an immediate ban may be appropriate. |
| `wordpress-soft.conf` | Events for which repeated occurrences may warrant a ban. |
| `wordpress-extra.conf` | Additional events for site-specific policies. |

The choice of thresholds, ban durations, and actions is yours. For more detail, see [Configuring fail2ban](https://docs.wp-fail2ban.com/en/6.3/configuration/fail2ban.html).

## Installation

WPf2b 6.3 requires PHP 8.1 or later. For host-level bans, you also need a working syslog or journald setup, fail2ban, and administrative access to configure it.

Download the signed archive for the latest stable 6.x release from [GitHub Releases](https://github.com/wp-fail2ban/wp-fail2ban/releases) and install it in WordPress, or, for a Composer-managed site:

```sh
composer require wp-fail2ban/wp-fail2ban:^6.3
```

Activate the plugin, install the required filters from its `filters.d/` directory into fail2ban's `filter.d/` directory, and configure the corresponding jails. Verify that an event generated in WordPress reaches fail2ban and triggers the intended action.

See the [installation guide](https://docs.wp-fail2ban.com/en/6.3/installation.html) for full instructions.

The Canonical distribution includes a self-updater for conventional WordPress installations. Composer-managed installations use Composer for updates.

## Release integrity

Canonical releases have GPG-signed Git tags and detached GPG signatures for the release archives. The software bill of materials (SBOM) is included in the distribution at [`assets/bom.json`](assets/bom.json).

To verify a Git tag or a downloaded release archive, respectively:

```sh
git verify-tag <tag>
gpg --verify <signature-file> <archive-file>
```

Verify the signing key's fingerprint against a trusted source before relying on a signature.

See [GitHub Releases](https://github.com/wp-fail2ban/wp-fail2ban/releases) for the release archives and their signatures.

## Release lines and editions

WP fail2ban has two release lines: the current 6.x line and the long-term support (LTS) 5.x line. Each is available in two editions:

| Edition | LTS (5.x) | Current (6.x) |
| --- | --- | --- |
| **Free** | [WordPress Plugin Directory](https://wordpress.org/plugins/wp-fail2ban/) | — |
| **Canonical** | [GitHub Releases](https://github.com/wp-fail2ban/wp-fail2ban/releases) / [Composer](https://packagist.org/packages/wp-fail2ban/wp-fail2ban) | [GitHub Releases](https://github.com/wp-fail2ban/wp-fail2ban/releases) / [Composer](https://packagist.org/packages/wp-fail2ban/wp-fail2ban) |
| **Premium** | — | [WP fail2ban](https://wp-fail2ban.com/premium) |

The `master` branch contains the current Canonical release. LTS Canonical branches are named `<major>.<minor>-LTS`.

Use the current release line for new installations where the PHP requirements are met. The LTS line retains support for PHP 7.4.

Premium extends the current Canonical feature set with a WAF, honeypot, country blocking, and structured event history.

## Documentation and support

- [WP fail2ban manual](https://docs.wp-fail2ban.com/en/6.3/)
- [Release notes and downloads](https://github.com/wp-fail2ban/wp-fail2ban/releases)
- [Website](https://wp-fail2ban.com/)
- [Support](https://wp-fail2ban.com/support/)

This is the release repository for WP fail2ban, rather than the development repository. For support, please use the channels listed on the support page.

For reporting security vulnerabilities, see the [security policy](SECURITY.md).

## Licence

WP fail2ban Canonical is licensed under the [GNU General Public License, version 3](https://www.gnu.org/licenses/gpl-3.0.html) (GPL-3.0-only).
