#!/bin/sh
# Health check for the PHP-FPM container.
#
# Requests /up through FastCGI rather than pinging FPM's own status endpoint.
# `/ping` only proves a worker can answer, which is why it reported healthy
# through every database outage this platform has had (2026-07-28, 07-31,
# 08-27, 09-01): the bind mount to the host's MySQL socket had gone stale,
# every page 500'd for hours, and compose still showed the container healthy.
# Routing the probe through the application ties the container's health to
# whether it can actually serve a request, database included.
set -e

# A wedged or absent FPM fails the substitution outright, which `set -e` turns
# into a failing check -- the case the old /ping probe was written for.
response=$(
    SCRIPT_NAME=/index.php \
    SCRIPT_FILENAME=/var/www/html/public/index.php \
    REQUEST_URI=/up \
    DOCUMENT_URI=/up \
    QUERY_STRING= \
    REQUEST_METHOD=GET \
    SERVER_PROTOCOL=HTTP/1.1 \
    cgi-fcgi -bind -connect 127.0.0.1:9000
)

# PHP emits no Status header on a 200, and `Status: 500 ...` when the health
# route reports a failed diagnosis.
if echo "$response" | grep -qiE '^Status:[[:space:]]*[45]'; then
    exit 1
fi

exit 0
