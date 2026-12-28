#!/usr/bin/env bash

if [ -z "${BASH_VERSION:-}" ]; then
    exec bash "$0" "$@"
fi
set -eo pipefail

fail() {
    printf '%s\n' "$*" >&2
    exit 1
}

base=origin/dev
run_tests=true
while [ "$#" -gt 0 ]; do
    case $1 in
        --base)
            [ "$#" -ge 2 ] && [ -n "$2" ] || fail '--base requires a Git ref.'
            base=$2
            shift
            ;;
        --no-tests) run_tests=false ;;
        --help|-h)
            printf 'Usage: %s [--base <ref>] [--no-tests]\n' "$0"
            exit 0
            ;;
        *) fail "Unknown option: $1" ;;
    esac
    shift
done

cd "$(dirname "$0")/.."
checkout=$(pwd -P)
in_container=false
if [ -e /.dockerenv ] || [ -e /run/.containerenv ] || [ "${LARAVEL_SAIL:-}" = 1 ]; then
    in_container=true
fi

git_args=()
if ! git rev-parse --git-dir >/dev/null 2>&1 && [ "$in_container" = true ] && [ -f .git ]; then
    # Sail mounts the main checkout, but a linked worktree's .git file points to the host.
    git_pointer=$(cat .git)
    case $git_pointer in
        'gitdir: '*/.git/worktrees/*)
            git_args=(--git-dir="/var/www/html/.git/worktrees/${git_pointer##*/.git/worktrees/}" --work-tree="$checkout")
            ;;
    esac
fi

repo_git() {
    git "${git_args[@]}" "$@"
}

git_dir=$(repo_git rev-parse --absolute-git-dir)
common_dir=$(repo_git rev-parse --path-format=absolute --git-common-dir)
base_commit=$(repo_git rev-parse --verify --end-of-options "$base^{commit}") ||
    fail "Cannot resolve $base. Fetch the base branch or pass --base <ref>."
merge_base=$(repo_git merge-base "$base_commit" HEAD) || fail "No merge base found for $base and HEAD."

run_tool() {
    if [ "$in_container" = true ] || [ "${CLAUDE_CODE_REMOTE:-}" = true ]; then
        "$@"
    else
        (cd "$main_checkout" && vendor/bin/sail exec -T -u sail -w "$container_path" laravel.test "$@")
    fi
}

if [ "$in_container" = false ] && [ "${CLAUDE_CODE_REMOTE:-}" != true ]; then
    main_checkout=$(cd "$(dirname "$common_dir")" && pwd -P)
    case $checkout in
        "$main_checkout") container_path=/var/www/html ;;
        "$main_checkout"/*) container_path="/var/www/html/${checkout#"$main_checkout"/}" ;;
        *) fail "The checkout must be inside $main_checkout to use the main Sail mount." ;;
    esac
fi

changed_files=$(mktemp)
trap 'rm -f "$changed_files"' EXIT
repo_git diff --name-only -z --no-renames "$merge_base" HEAD -- > "$changed_files"
repo_git diff --cached --name-only -z --no-renames -- >> "$changed_files"
repo_git diff --name-only -z --no-renames -- >> "$changed_files"
repo_git ls-files --others --exclude-standard -z >> "$changed_files"
LC_ALL=C sort -zu -o "$changed_files" "$changed_files"

php_files=()
phpmd_files=()
js_files=()
format_files=()
pest_files=()
needs_types=false
needs_phpstan=false
needs_pest=false
needs_full_pest=false
needs_full_vitest=false
needs_rule_references=false
needs_story_conventions=false
rule_references_test=tests/Feature/System/RuleReferencesTest.php
while IFS= read -r -d '' file; do
    case $file in
        vendor/*|node_modules/*) continue ;;
    esac
    exists=false
    if [ -f "$file" ]; then
        exists=true
    else
        needs_rule_references=true
    fi

    case $file in
        *.php)
            needs_pest=true
            needs_phpstan=true
            if [ "$exists" = false ]; then
                needs_full_pest=true
            else
                case $file in
                    *.blade.php) ;;
                    app/*.php)
                        php_files+=("$file")
                        phpmd_files+=("$file")
                        ;;
                    *) php_files+=("$file") ;;
                esac
            fi
            ;;
        composer.json|composer.lock|phpunit.xml|phpunit.xml.dist|lang/*|routes/*) needs_pest=true ;;
    esac
    case $file in
        phpstan.neon|phpstan.neon.dist|composer.lock) needs_phpstan=true ;;
    esac
    case $file in
        AGENTS.md|GEMINI.md|CLAUDE.md|*/CLAUDE.md|.ai/*|docs/*)
            needs_pest=true
            needs_rule_references=true
            ;;
        tests/*Test.php)
            if [ "$exists" = true ] && [ "$file" != "$rule_references_test" ]; then
                pest_files+=("$file")
            elif [ "$file" = "$rule_references_test" ]; then
                needs_rule_references=true
            fi
            ;;
    esac
    case $file in
        app/Models/*|app/Enums/*|app/Http/Controllers/*|tsconfig*.json|*.ts|*.tsx|*.mts|*.cts|*.vue)
            needs_types=true ;;
    esac
    case $file in
        *.js|*.jsx|*.ts|*.tsx|*.vue|*.mjs|*.cjs|*.mts|*.cts)
            if [ "$exists" = true ]; then
                js_files+=("$file")
            else
                needs_full_vitest=true
            fi
            ;;
    esac
    case $file in
        *.js|*.jsx|*.ts|*.tsx|*.vue|*.mjs|*.cjs|*.mts|*.cts|*.css|*.html|*.md|*.json|*.jsonc|*.yml|*.yaml)
            if [ "$exists" = true ]; then
                format_files+=("$file")
            fi
            ;;
    esac
    case $file in
        *.stories.ts|.storybook/*|resources/js/Components/*.vue) needs_story_conventions=true ;;
    esac
    case $file in
        vite.config.*|vitest.config.*|tests/setup.ts|tsconfig*.json) needs_full_vitest=true ;;
    esac
done < "$changed_files"

steps=()
results=()
failed=0
run_step() {
    local failure_result=Failed
    if [ "$1" = --advisory ]; then
        failure_result=Findings
        shift
    fi
    local label=$1
    shift
    printf '\n== %s ==\n' "$label"
    steps+=("$label")
    if "$@"; then
        results+=(Passed)
    else
        results+=("$failure_result")
        if [ "$failure_result" = Failed ]; then
            failed=1
        fi
    fi
}

skip_step() {
    printf '\n== %s (skipped) ==\n' "$1"
    steps+=("$1")
    results+=(Skipped)
}

if [ "${#php_files[@]}" -gt 0 ]; then
    run_step Pint run_tool vendor/bin/pint --format agent -- "${php_files[@]}"
else
    skip_step Pint
fi
if [ "${#phpmd_files[@]}" -gt 0 ]; then
    run_step --advisory 'PHPMD (advisory)' run_tool vendor/bin/phpmd analyze --no-progress -- "${phpmd_files[@]}"
else
    skip_step 'PHPMD (advisory)'
fi
# The whole project, as CI runs it: a changed signature breaks callers in files the branch never touched.
if [ "$needs_phpstan" = true ]; then
    run_step PHPStan run_tool vendor/bin/phpstan analyse --no-progress --memory-limit=2G
else
    skip_step PHPStan
fi

# npx joins its arguments into one string, which Linux caps at 128 KB, so a huge diff checks everything.
format_paths=("${format_files[@]}")
lint_paths=("${js_files[@]}")
if [ "${#format_files[@]}" -gt 800 ]; then
    format_paths=()
    lint_paths=()
fi
if [ "${#format_files[@]}" -gt 0 ]; then
    run_step Oxfmt run_tool npx vp fmt --no-error-on-unmatched-pattern "${format_paths[@]}"
else
    skip_step Oxfmt
fi
if [ "${#js_files[@]}" -gt 0 ]; then
    run_step Lint run_tool npx vp run lint "${lint_paths[@]}"
else
    skip_step Lint
fi
if [ "$needs_types" = true ]; then
    run_step 'Typecheck ratchet' run_tool npx vp run typecheck
else
    skip_step 'Typecheck ratchet'
fi
if [ "$run_tests" = true ] && [ "$needs_full_vitest" = true ]; then
    run_step Vitest run_tool npx vp test run --project unit --project component
elif [ "$run_tests" = true ] && [ "${#js_files[@]}" -gt 0 ]; then
    run_step 'Vitest related' run_tool npx vp test related --run --passWithNoTests --project unit --project component "${js_files[@]}"
else
    skip_step 'Vitest related'
fi

# The spec reads story files from disk, so `vitest related` cannot find it.
if [ "$run_tests" = true ] && [ "$needs_story_conventions" = true ] && [ "$needs_full_vitest" = false ]; then
    run_step 'Story conventions' run_tool npx vp test run --project unit resources/js/mocks/__tests__/storyConventions.test.ts
fi

run_pest_files() {
    local file status=0
    for file in "${pest_files[@]}"; do
        run_tool php artisan test --compact "$file" || status=1
    done
    return "$status"
}

if [ "$run_tests" = false ]; then
    skip_step Pest
elif [ "$git_dir" != "$common_dir" ]; then
    if [ "$needs_rule_references" = true ] && [ -f "$rule_references_test" ]; then
        pest_files+=("$rule_references_test")
    fi
    if [ "${#pest_files[@]}" -gt 0 ]; then
        run_step Pest run_pest_files
    else
        skip_step Pest
    fi
    printf '%s\n' 'Worktrees run selected Pest test files individually. Run the full impact check in CI or from the main checkout.'
elif [ "$needs_full_pest" = true ]; then
    run_step Pest run_tool vendor/bin/pest --parallel --compact --no-tia
elif [ "$needs_pest" = true ]; then
    run_step Pest run_tool php artisan test --parallel --compact
else
    skip_step Pest
fi
# TIA cannot map rule docs or deleted files to RuleReferencesTest, so run it by path (which bypasses TIA).
if [ "$run_tests" = true ] && [ "$git_dir" = "$common_dir" ] && [ "$needs_full_pest" = false ] \
    && [ "$needs_rule_references" = true ] && [ -f "$rule_references_test" ]; then
    run_step 'Rule references' run_tool php artisan test --compact "$rule_references_test"
fi

printf '\n%-22s %s\n' Check Result
for index in "${!steps[@]}"; do
    printf '%-22s %s\n' "${steps[index]}" "${results[index]}"
done
exit "$failed"
