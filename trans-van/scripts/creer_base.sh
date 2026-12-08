#!/usr/bin/env bash

set -euo pipefail

PROJECT_ROOT="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_ROOT"

if [[ ! -f vendor/autoload.php ]]; then
    printf 'Dépendances absentes. Exécutez d’abord : composer install\n' >&2
    exit 1
fi

if [[ ! -f app/config/config.php ]]; then
    printf 'Configuration absente. Copiez app/config/config_sample.php vers app/config/config.php.\n' >&2
    exit 1
fi

if ! php -r 'exit(extension_loaded("pdo_sqlite") ? 0 : 1);'; then
    printf 'Extension PHP pdo_sqlite absente. Installez-la puis relancez ce script.\n' >&2
    exit 1
fi

DB_DRIVER=sqlite php runway migrate