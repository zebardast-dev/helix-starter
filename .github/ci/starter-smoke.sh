#!/usr/bin/env bash
set -euo pipefail

# This smoke runner intentionally targets the workflow's disposable loopback DB.
: "${WP_VERSION:?WP_VERSION is required}"
: "${DB_PORT:?DB_PORT is required}"
: "${DB_USER:?DB_USER is required}"
: "${DB_PASSWORD:?DB_PASSWORD is required}"
[[ "$WP_VERSION" =~ ^[0-9]+[.][0-9]+([.][0-9]+)?$ ]]
[[ "$DB_PORT" =~ ^[1-9][0-9]{0,4}$ ]]
[[ "$DB_USER" == helix_ci ]]

ci_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
checkout="$(git -C "$ci_dir" rev-parse --show-toplevel)"
temp="$(mktemp -d "${RUNNER_TEMP:-/tmp}/helix-starter-ci.XXXXXXXX")"
wp_root="$temp/wordpress"
theme="$wp_root/wp-content/themes/helix-starter"
origin=http://127.0.0.1:18183
server_pid=''
passed=0

cleanup() {
  local status=$?
  trap - EXIT
  if [[ -n "$server_pid" ]]; then
    kill "$server_pid" 2>/dev/null || true
    wait "$server_pid" 2>/dev/null || true
  fi
  if ((status != 0)); then
    echo "Starter smoke failed after $passed successful checks." >&2
    [[ ! -f "$temp/http.log" ]] || tail -n 40 "$temp/http.log" >&2
  fi
  rm -rf -- "$temp"
  exit "$status"
}
trap cleanup EXIT

pass() {
  printf 'PASS: %s\n' "$1"
  passed=$((passed + 1))
}

# The official WP-CLI release, verified against its published SHA-256 digest.
wp_cli="$temp/wp-cli.phar"
curl --fail --silent --show-error --location --retry 3 --max-time 90 \
  --proto '=https' --proto-redir '=https' \
  https://github.com/wp-cli/wp-cli/releases/download/v2.12.0/wp-cli-2.12.0.phar \
  --output "$wp_cli"
echo "ce34ddd838f7351d6759068d09793f26755463b4a4610a5a5c0a97b68220d85c  $wp_cli" | sha256sum --check -
wp() { php "$wp_cli" --path="$wp_root" "$@"; }

php -r 'if (!extension_loaded("mysqli")) { fwrite(STDERR, "mysqli is required\n"); exit(1); }'
printf 'Tester: PHP %s / Node %s / Starter %s\n' "$(php -r 'echo PHP_VERSION;')" "$(node --version)" "$(git -C "$checkout" rev-parse HEAD)"
mkdir -p -- "$wp_root"
wp core download --version="$WP_VERSION" --locale=en_US
wp config create --dbname=helix_ci --dbuser="$DB_USER" --dbpass="$DB_PASSWORD" \
  --dbhost="127.0.0.1:$DB_PORT" --dbprefix="helix_smoke_${RANDOM}_${RANDOM}_"
wp config set WP_DEBUG true --raw
wp config set WP_DEBUG_DISPLAY false --raw
wp config set WP_DEBUG_LOG true --raw
wp config set DISABLE_WP_CRON true --raw
wp core install --url="$origin" --title='Helix Starter CI' --admin_user=ci_fixture \
  --admin_password='disposable-wordpress-admin-password' --admin_email=ci@example.test --skip-email
wp option update blogdescription 'HELIX_HOME_RENDERED'
[[ "$(wp core version)" == "$WP_VERSION" ]]
wp eval 'global $wpdb; WP_CLI::line((string) $wpdb->get_var("SELECT VERSION()"));' | grep -F 'MariaDB'
pass 'Requested WordPress version installed on native MariaDB'

# Test the checked-out code. Build/dependency changes remain in the temporary site.
mkdir -p -- "$theme"
git -C "$checkout" archive HEAD | tar -xf - -C "$theme"
framework_sha="${FRAMEWORK_SHA:-}"
if [[ -n "$framework_sha" ]]; then
  framework="$(dirname -- "$checkout")/framework"
  [[ "$framework_sha" =~ ^[0-9a-f]{40}$ ]]
  [[ "$(git -C "$framework" rev-parse HEAD)" == "$framework_sha" ]]
  python3 - "$theme/composer.json" "$framework" <<'PY'
import json
from pathlib import Path
import re
import sys

manifest, framework = Path(sys.argv[1]), Path(sys.argv[2]).resolve()
config = json.loads(manifest.read_text())
package = "zebardast-dev/helix-framework"
assert json.loads((framework / "composer.json").read_text())["name"] == package
constraint = config["require"][package]
match = re.fullmatch(r"\^([0-9]+\.[0-9]+(?:\.[0-9]+)?)", constraint)
if not match:
    raise SystemExit("Exact Framework integration needs a simple ^x.y[.z] Composer constraint.")
repos = config.get("repositories", [])
if not isinstance(repos, list):
    raise SystemExit("Expected an ordered Composer repositories list for the temporary integration graph.")
config["repositories"] = [{
    "type": "path", "url": str(framework),
    "options": {"symlink": False, "versions": {package: match.group(1)}},
}, *repos]
manifest.write_text(json.dumps(config, indent=2) + "\n")
PY
  echo "Dependency mode: opt-in Framework source commit $framework_sha; not a tagged install."
else
  echo 'Dependency mode: published releases resolved by the unmodified Starter Composer manifest.'
fi

(
  cd -- "$theme"
  # The template does not commit a Composer lock; resolve the supported graph without bypassing advisories.
  composer update --no-interaction --no-progress --prefer-dist --no-dev --no-scripts --no-plugins
  composer show zebardast-dev/helix-framework
  npm ci --no-audit --no-fund
  npm run build
)
test -s "$theme/public/dist/css/app.css"
test -s "$theme/public/dist/js/app.js"
pass 'Composer resolved and Node built non-empty CSS and JS'
if [[ -n "$framework_sha" ]]; then
  cmp "$framework/src/View/Renderer.php" "$theme/vendor/zebardast-dev/helix-framework/src/View/Renderer.php"
  cmp "$framework/src/Theme/Assets.php" "$theme/vendor/zebardast-dev/helix-framework/src/Theme/Assets.php"
  pass 'Optional Framework source verified in Composer vendor'
fi

fixture="$ci_dir/starter-fixture.php"
wp eval-file "$fixture" seed > "$temp/posts.json"
wp eval-file "$fixture" snapshot > "$temp/before.json"
wp theme activate helix-starter
[[ "$(wp option get stylesheet)" == helix-starter ]]
wp eval-file "$fixture" snapshot > "$temp/after.json"
cmp "$temp/before.json" "$temp/after.json" || {
  echo 'Existing fixture content, menus, privacy or Reading settings changed during theme activation.' >&2
  exit 1
}
jq -e '.demoSetupClaimed == false' "$temp/after.json" >/dev/null
pass 'Default activation preserves existing content, menu, privacy, and Reading settings'

php -S "${origin#http://}" -t "$wp_root" > "$temp/http.log" 2>&1 &
server_pid=$!
for _ in {1..30}; do
  if curl --fail --silent --max-time 2 "$origin/wp-login.php" -o /dev/null; then
    break
  fi
  kill -0 "$server_pid"
  sleep 1
done

curl_site() { curl --fail --silent --show-error --max-time 12 --output "$2" "$origin$1"; }
curl_site / "$temp/home.html"
grep -Fq 'Home fixture before activation' "$temp/home.html"
grep -Fq 'HELIX_EXISTING_HOME_BODY' "$temp/home.html"
grep -Fq '/public/dist/css/app.css' "$temp/home.html"
grep -Fq '/public/dist/js/app.js' "$temp/home.html"
pass 'The existing static homepage renders its content and references both built assets'

front_id="$(wp option get page_on_front)"
[[ "$front_id" =~ ^[1-9][0-9]*$ ]]
wp post update "$front_id" --post_password='fixture-front-page-password'
curl_site / "$temp/front-protected.html"
grep -Fq 'post_password' "$temp/front-protected.html"
if grep -Fq 'HELIX_EXISTING_HOME_BODY' "$temp/front-protected.html"; then
  echo 'Protected front page unexpectedly rendered its body.' >&2
  exit 1
fi
wp post update "$front_id" --post_password=''
wp option update show_on_front posts
curl_site / "$temp/latest.html"
grep -Fq 'HELIX_HOME_RENDERED' "$temp/latest.html"
wp option update show_on_front page
pass 'Protected static home uses the password form; latest-posts home keeps the hero'

single="$(jq -er '."hello-ci" | numbers' "$temp/posts.json")"
curl_site "/?p=$single" "$temp/single.html"
grep -Fq 'Single fixture title' "$temp/single.html"
grep -Fq 'HELIX_EXISTING_SINGLE_BODY' "$temp/single.html"
protected="$(jq -er '."protected-ci" | numbers' "$temp/posts.json")"
curl_site "/?p=$protected" "$temp/protected.html"
grep -Fq 'post_password' "$temp/protected.html"
if grep -Fq 'HELIX_PROTECTED_FIXTURE_BODY' "$temp/protected.html"; then
  echo 'Protected post unexpectedly rendered its body to an unauthenticated visitor.' >&2
  exit 1
fi
pass 'Existing single post renders and protected body is not exposed'

for asset in css/app.css js/app.js; do
  curl_site "/wp-content/themes/helix-starter/public/dist/$asset" "$temp/served-asset"
  cmp "$theme/public/dist/$asset" "$temp/served-asset"
done
pass 'CSS and JS fetched over HTTP match build output byte for byte'

php "$theme/helix" list > "$temp/cli-list.txt"
grep -Fq 'make:model' "$temp/cli-list.txt"
installed_framework_version="$(php -r 'require $argv[1]; echo Composer\InstalledVersions::getVersion("zebardast-dev/helix-framework");' "$theme/vendor/autoload.php")"
version="${installed_framework_version%%.*}"
if [[ -n "$framework_sha" ]] || { [[ "$version" =~ ^[0-9]+$ ]] && ((version >= 2)); }; then
  php "$theme/helix" help make:model > "$temp/cli-help.txt"
  grep -Fq 'Usage: php helix make:model' "$temp/cli-help.txt"
fi
pass 'CLI command list runs with this framework; named help verified for integration/v2+'

if [[ -f "$wp_root/wp-content/debug.log" ]] && grep -Eq 'PHP Fatal error|\[Helix Renderer\]' "$wp_root/wp-content/debug.log"; then
  echo 'Unexpected runtime failure in WordPress debug log.' >&2
  exit 1
fi
pass 'No PHP fatal or renderer fallback on the exercised routes'
printf 'Starter WordPress/MariaDB smoke passed: %d checks.\n' "$passed"
