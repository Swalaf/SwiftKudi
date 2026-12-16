#!/usr/bin/env bash
# Source only after entering /var/www/Swiftkudi. Never bootstrap Laravel as root.
SWIFTKUDI_PHP_BIN=$(type -P php)
SWIFTKUDI_RUNTIME_USER=$(stat -c '%U' storage)
if test -z "$SWIFTKUDI_RUNTIME_USER" || test "$SWIFTKUDI_RUNTIME_USER" = root; then
    echo 'Refusing Laravel execution: storage must belong to the web runtime user.' >&2
    exit 1
fi
php() {
    if test "$(id -u)" = 0; then
        command runuser -u "$SWIFTKUDI_RUNTIME_USER" -- "$SWIFTKUDI_PHP_BIN" "$@"
    elif test "$(id -un)" = "$SWIFTKUDI_RUNTIME_USER"; then
        command "$SWIFTKUDI_PHP_BIN" "$@"
    else
        echo 'Refusing Laravel execution as a different filesystem owner.' >&2
        return 1
    fi
}
