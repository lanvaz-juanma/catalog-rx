#!/bin/sh
# Runs once, when the Postgres volume is created empty.
set -e
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" \
    -c "CREATE DATABASE \"$DB_TEST_DATABASE\" OWNER \"$POSTGRES_USER\";"
