#!/bin/bash
# Initialize PostgreSQL extensions for Postgres MCP Pro

# pg_stat_statements ships with the official postgres image; hypopg does not,
# so we create it best-effort (DO/EXCEPTION block) — postgres-mcp uses it for
# hypothetical index suggestions but the rest of the stack works without it.
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<-EOSQL
    CREATE EXTENSION IF NOT EXISTS pg_stat_statements;
    DO \$\$
    BEGIN
        CREATE EXTENSION IF NOT EXISTS hypopg;
    EXCEPTION WHEN OTHERS THEN
        RAISE WARNING 'hypopg extension not available, skipping (postgres-mcp index suggestions disabled)';
    END
    \$\$;
EOSQL

# Create Umami database
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" <<-EOSQL
    SELECT 'CREATE DATABASE umami'
    WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'umami')\gexec
EOSQL
