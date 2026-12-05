#!/usr/bin/env bash
# Locks existing behaviour (TC-01 to TC-10) against scripts/workflow-invariants.baseline.
# Requires a running app container that mounts this checkout, and an authenticated gh.
# SKIP_BRANCH_PROTECTION=1 leaves the GitHub branch protection check to be confirmed by hand.
set -uo pipefail
export LC_ALL=C

cd "$(dirname "$0")/.." || exit 1
baseline=scripts/workflow-invariants.baseline
failed=0
errors=()

fail() { errors+=("$1"); }

report() {
    if [ ${#errors[@]} -eq 0 ]; then
        echo "PASS $1"
    else
        echo "FAIL $1"
        printf '  - %s\n' "${errors[@]}"
        failed=1
    fi
    errors=()
}

expected() { sed -n "s/^$1 //p" "$baseline"; }

unchanged() {
    local pattern recorded current changes
    pattern=$(printf '%s|' "$@" | sed 's/\./\\./g; s/|$//')
    recorded=$(expected sha256 | grep -E "  ($pattern)(/|$)" | sort)
    current=$(git ls-files -co --exclude-standard -z -- "$@" | xargs -0 shasum -a 256 2>&1 | sort)
    [ -n "$recorded" ] || fail "no baseline checksums for: $*"
    changes=$(diff <(echo "$recorded") <(echo "$current") | grep '^[<>]')
    [ -z "$changes" ] || fail "checksums differ from baseline:"$'\n'"$changes"
    changes=$(git diff --name-status main -- "$@" 2>&1) || fail "git diff main failed: $changes"
    [ -z "$changes" ] || fail "git diff main is not empty:"$'\n'"$changes"
}

# The container sets DB_CONNECTION=pgsql, which wins over phpunit.xml, so a plain
# `composer test` would wipe the development database. Force the in-memory sqlite one.
run_tests() {
    local container source output summary count
    count=$(find tests/Feature -name '*Test.php' | wc -l | tr -d ' ')
    [ "$count" = "$(expected feature_test_files)" ] || fail "feature test files: $count"
    container=$(docker compose ps -q app 2>/dev/null)
    [ -n "$container" ] || { fail "app container is not running"; return; }
    source=$(docker inspect -f '{{range .Mounts}}{{if eq .Destination "/var/www/html"}}{{.Source}}{{end}}{{end}}' "$container")
    [ "$source" -ef . ] || { fail "app container mounts another checkout: $source"; return; }
    output=$(docker compose exec -T -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= app composer test 2>&1) \
        || fail "composer test exited non-zero:"$'\n'"$(echo "$output" | tail -30)"
    summary=$(echo "$output" | sed $'s/\x1b\\[[0-9;]*m//g' | grep -E '^ *Tests: ' | sed 's/^ *//; s/  */ /g')
    [[ "$summary" == "Tests: $(expected tests) passed ("* ]] || fail "expected $(expected tests) passed, got: ${summary:-no summary}"
}

run_tests
report "TC-01 full test suite passes with the baseline test count"

unchanged app routes database config resources bootstrap
report "TC-02 application code is unchanged"

unchanged tests phpunit.xml
report "TC-03 tests are unchanged"

unchanged boost.json
boost=$(tr -d ' \r\n' < boost.json)
[[ "$boost" == *'"agents":["claude_code","cursor"]'* ]] || fail "boost.json agents changed"
[[ "$boost" == *'"skills":["infer-conventions","deploying-to-cloud","laravel-best-practices","testing-best-practices"]'* ]] || fail "boost.json skills changed"
report "TC-04 Boost configuration is unchanged"

unchanged .claude/skills
report "TC-05 skills are unchanged"

unchanged README.md
report "TC-06 README is unchanged"

unchanged .gitignore composer.json
grep -qx '/\.cursor/' .gitignore || fail ".gitignore no longer excludes .cursor/"
! grep -q 'boost:update' composer.json || fail "composer.json runs boost:update"
report "TC-07 .gitignore and composer.json are unchanged"

for file in CLAUDE.md AGENTS.md; do
    content=$(cat "$file" 2>/dev/null)
    for rule in 39 105 154; do
        fragment=$(expected "rule$rule")
        [ -n "$fragment" ] && [[ "$content" == *"$fragment"* ]] || fail "$file lost the rule from CLAUDE.md:$rule"
    done
done
report "TC-08 original Boost rules are kept"

[ -z "$(find .github/workflows bitbucket-pipelines.yml 2>/dev/null)" ] || fail "CI configuration exists"
if [ "${SKIP_BRANCH_PROTECTION:-0}" = 1 ]; then
    echo "MANUAL TC-09 confirm that main has no branch protection on GitHub"
elif protection=$(gh api 'repos/{owner}/{repo}/branches/main/protection' 2>&1); then
    fail "main has branch protection"
elif [[ "$protection" != *"Branch not protected"*"HTTP 404"* ]]; then
    fail "could not check branch protection: $protection"
fi
report "TC-09 no CI or branch protection was added"

[ ! -e CONTRIBUTING.md ] || fail "CONTRIBUTING.md exists"
# Only the "不接 Slack / Telegram" statement in workflow.md, and its generated copies, may be new.
mentions=$(git grep --untracked -I -i -E 'slack|telegram' -- . ':!vendor' ':!scripts/check-workflow-invariants.sh' ":!$baseline" \
    | grep -vE '^(\.ai/guidelines/workflow\.md|CLAUDE\.md|AGENTS\.md):.*不接' | sort)
added=$(comm -13 <(expected chat | sort) <(echo "$mentions"))
[ -z "$added" ] || fail "new Slack / Telegram mentions:"$'\n'"$added"
report "TC-10 no notification integration or CONTRIBUTING.md"

exit "$failed"
