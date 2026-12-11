#!/bin/sh
set -eu

: "${DB_RUNTIME_PASSWORD:?DB_RUNTIME_PASSWORD must be set}"
: "${MIGRATION_DB_PASSWORD:?MIGRATION_DB_PASSWORD must be set}"
case "${POSTGRES_DB}" in *[!a-zA-Z0-9_]*) echo "POSTGRES_DB must contain only letters, numbers, and underscores" >&2; exit 1 ;; esac

# Escape SQL string quotes. Use generated high-entropy passwords without shell metacharacters where possible.
runtime_pw=$(printf "%s" "$DB_RUNTIME_PASSWORD" | sed "s/'/''/g")
migrator_pw=$(printf "%s" "$MIGRATION_DB_PASSWORD" | sed "s/'/''/g")

psql --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" -v ON_ERROR_STOP=1 <<SQL
DO \$\$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'kolabriva_migrator') THEN
    CREATE ROLE kolabriva_migrator LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT NOBYPASSRLS;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'kolabriva_runtime') THEN
    CREATE ROLE kolabriva_runtime LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT NOBYPASSRLS;
  END IF;
END
\$\$;
ALTER ROLE kolabriva_migrator PASSWORD '${migrator_pw}';
ALTER ROLE kolabriva_runtime PASSWORD '${runtime_pw}';
GRANT CONNECT ON DATABASE ${POSTGRES_DB} TO kolabriva_migrator, kolabriva_runtime;
GRANT USAGE, CREATE ON SCHEMA public TO kolabriva_migrator;
GRANT USAGE ON SCHEMA public TO kolabriva_runtime;
ALTER DEFAULT PRIVILEGES FOR ROLE kolabriva_migrator IN SCHEMA public
  GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO kolabriva_runtime;
ALTER DEFAULT PRIVILEGES FOR ROLE kolabriva_migrator IN SCHEMA public
  GRANT USAGE, SELECT ON SEQUENCES TO kolabriva_runtime;
SQL
