# AGENTS.md — Meta Content (`meta`)

## Overview
- **WordPress.org Slug:** `meta` (https://wordpress.org/plugins/meta/)
- **Main Plugin File:** `meta.php` (do **not** rename — preserves `active_plugins` on live sites)
- **Text Domain:** `meta`
- **GitHub Repo:** `MervinPraison/meta` (branch `main`)
- **Docs Site:** https://mervinpraison.github.io/meta/

## Version Single Source of Truth
Keep all three identical before tagging `vX.Y.Z`:
1. `meta.php` header `Version: X.Y.Z`
2. `meta.php` constant `META_CONTENT_VERSION`
3. `readme.txt` `Stable tag: X.Y.Z` + matching `= X.Y.Z =` under the single `== Changelog ==` heading

## WordPress Security & Quality Rules
- Guard every PHP file with `if ( ! defined( 'ABSPATH' ) ) { exit; }`
- Nonce verify (`check_admin_referer` / `wp_verify_nonce`) and capability check (`current_user_can`) on all admin/AJAX/REST mutations
- Always `wp_unslash()` + sanitize inputs (`sanitize_text_field`, `absint`, `wp_kses_post`) and escape outputs (`esc_html`, `esc_attr`, `esc_url`)
- Never commit empty `.wordpress-org/` folders or `.gitkeep` inside `.wordpress-org/`
- Never mutate `readme.txt` inside CI workflows

## Local Audit & Release Commands
From the `wordpress-plugins` control-plane root:
```bash
python3 scripts/audit.py --plugin meta --pcp
./scripts/svn-dry-run.sh meta
```
From this plugin directory:
```bash
./release.sh --dry-run
./release.sh
```
Pushing annotated tag `vX.Y.Z` triggers GitHub Actions `deploy.yml` to run CI, deploy to WordPress.org SVN, and attach the byte-identical ZIP to the GitHub Release.
