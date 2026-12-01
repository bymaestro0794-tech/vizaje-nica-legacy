#!/usr/bin/env bash
set -euo pipefail

target="${1%/}/.htaccess"
temporary=$(mktemp "${target}.XXXXXX")
trap 'rm -f -- "$temporary"' EXIT

# Use the committed rewrite rules and preserve PHP blocks owned by cPanel.
git show HEAD:.htaccess | awk '
    /^# BEGIN cPanel-generated php ini directives|^# php -- BEGIN cPanel-generated handler/ { managed = 1 }
    !managed { print }
    /^# END cPanel-generated php ini directives|^# php -- END cPanel-generated handler/ { managed = 0 }
    END { if (managed) exit 1 }
' > "$temporary"

if [[ -f "$target" ]]; then
    awk '
        /^# BEGIN cPanel-generated php ini directives|^# php -- BEGIN cPanel-generated handler/ { managed = 1 }
        managed { print }
        /^# END cPanel-generated php ini directives|^# php -- END cPanel-generated handler/ { managed = 0; print "" }
        END { if (managed) exit 1 }
    ' "$target" >> "$temporary"
    chmod --reference="$target" "$temporary"
else
    git show HEAD:.htaccess > "$temporary"
    chmod 644 "$temporary"
fi

mv -f -- "$temporary" "$target"
