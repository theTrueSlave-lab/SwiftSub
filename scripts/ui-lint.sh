#!/usr/bin/env bash
#
# SwiftSub design-system governance lint.
#
# Flags, in Blade views:
#   1. raw hex colours                 (#1fa55a)
#   2. Tailwind palette utilities      (bg-slate-800, text-emerald-600, …)
#   3. dark: colour overrides          (dark:bg-slate-900)
#   4. text below the 11px floor        (text-[10px], text-[0.625rem], font-size: 9px)
#
# Usage:
#   scripts/ui-lint.sh [--warn|--strict] [PATH …]
#
#   --warn    (default, Stages A–C) print findings, always exit 0
#   --strict  (Stage D exit gate)    exit 1 when anything is found
#
# PATH defaults to resources/views. Pass files/directories to scope a run,
# e.g. scripts/ui-lint.sh --strict resources/views/components/ui

set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MODE="--warn"
TARGETS=()

for arg in "$@"; do
    case "$arg" in
        --warn|--strict) MODE="$arg" ;;
        -h|--help)
            sed -n '2,24p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
            exit 0
            ;;
        --*)
            echo "ui-lint: unknown option: $arg" >&2
            exit 2
            ;;
        *) TARGETS+=("$arg") ;;
    esac
done

if [ ${#TARGETS[@]} -eq 0 ]; then
    TARGETS=("$ROOT/resources/views")
fi

FILES=()
for target in "${TARGETS[@]}"; do
    [ -e "$target" ] || { echo "ui-lint: no such path: $target" >&2; exit 2; }
    if [ -d "$target" ]; then
        while IFS= read -r -d '' f; do FILES+=("$f"); done \
            < <(find "$target" -type f -name '*.blade.php' -print0 | sort -z)
    else
        FILES+=("$target")
    fi
done

if [ ${#FILES[@]} -eq 0 ]; then
    echo "ui-lint: no .blade.php files found in ${TARGETS[*]}"
    exit 0
fi

TOTAL=0
LIMIT="${UI_LINT_LIMIT:-40}"

report() {
    local name="$1" hits="$2"
    [ -n "$hits" ] || return 0
    local count
    count=$(printf '%s\n' "$hits" | grep -c . || true)
    TOTAL=$((TOTAL + count))
    printf '\n✗ %s (%d)\n' "$name" "$count"
    printf '%s\n' "$hits" | head -n "$LIMIT"
    if [ "$count" -gt "$LIMIT" ]; then
        printf '  … %d more (raise UI_LINT_LIMIT to see them)\n' "$((count - LIMIT))"
    fi
}

HEX_RE='#[0-9a-fA-F]{3,8}\b'
PALETTE_RE='(^|[^a-zA-Z0-9_-])(bg|text|border|ring|fill|stroke|from|via|to|divide|outline|decoration|placeholder|accent|shadow|caret)-(slate|gray|zinc|neutral|stone|emerald|green|rose|red|amber|purple|sky|indigo|blue|violet|teal|orange|yellow|lime|cyan|fuchsia|pink)-[0-9]{2,3}'
DARK_RE='(^|[^a-zA-Z0-9_-])dark:[a-zA-Z0-9_:/.-]+'

report "raw hex colours" "$(grep -nHE "$HEX_RE" "${FILES[@]}" 2>/dev/null || true)"
report "Tailwind palette utilities" "$(grep -nHE "$PALETTE_RE" "${FILES[@]}" 2>/dev/null || true)"
report "dark: overrides" "$(grep -nHE "$DARK_RE" "${FILES[@]}" 2>/dev/null || true)"

# ── Sub-11px text ────────────────────────────────────────────────────────────
# Catches text-[Npx], text-[Nrem] and inline font-size: Npx/rem below 11px.
SUB11=""
for f in "${FILES[@]}"; do
    # Tailwind arbitrary sizes
    while IFS=: read -r line_no line; do
        [ -n "${line_no:-}" ] || continue
        while IFS= read -r token; do
            [ -n "$token" ] || continue
            num=$(printf '%s' "$token" | sed -E 's/^text-\[([0-9.]+)(px|rem)\]$/\1/')
            unit=$(printf '%s' "$token" | sed -E 's/^text-\[([0-9.]+)(px|rem)\]$/\2/')
            px=$(awk -v n="$num" -v u="$unit" 'BEGIN { printf "%.2f", (u == "rem" ? n * 16 : n) }')
            if awk -v p="$px" 'BEGIN { exit !(p < 11) }'; then
                SUB11+="$f:$line_no: $token"$'\n'
            fi
        done < <(printf '%s' "$line" | grep -oE 'text-\[[0-9.]+(px|rem)\]' || true)
    done < <(grep -nE 'text-\[[0-9.]+(px|rem)\]' "$f" 2>/dev/null || true)

    # Inline styles
    while IFS=: read -r line_no line; do
        [ -n "${line_no:-}" ] || continue
        while IFS= read -r token; do
            [ -n "$token" ] || continue
            num=$(printf '%s' "$token" | sed -E 's/^font-size:[[:space:]]*([0-9.]+)(px|rem)$/\1/')
            unit=$(printf '%s' "$token" | sed -E 's/^font-size:[[:space:]]*([0-9.]+)(px|rem)$/\2/')
            px=$(awk -v n="$num" -v u="$unit" 'BEGIN { printf "%.2f", (u == "rem" ? n * 16 : n) }')
            if awk -v p="$px" 'BEGIN { exit !(p < 11) }'; then
                SUB11+="$f:$line_no: $token"$'\n'
            fi
        done < <(printf '%s' "$line" | grep -oE 'font-size:[[:space:]]*[0-9.]+(px|rem)' || true)
    done < <(grep -nE 'font-size:[[:space:]]*[0-9.]+(px|rem)' "$f" 2>/dev/null || true)
done
report "sub-11px text" "$SUB11"

# ── Summary ─────────────────────────────────────────────────────────────────
echo
if [ "$TOTAL" -eq 0 ]; then
    echo "✓ ui-lint: clean (${#FILES[@]} Blade files, $MODE)"
    exit 0
fi

if [ "$MODE" = "--strict" ]; then
    echo "✗ ui-lint: $TOTAL finding(s) in strict mode (${#FILES[@]} Blade files)"
    exit 1
fi

echo "⚠ ui-lint: $TOTAL finding(s) in warn mode (${#FILES[@]} Blade files) — non-blocking during Stages A–C"
exit 0
