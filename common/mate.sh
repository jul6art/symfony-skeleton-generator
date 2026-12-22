#!/usr/bin/env bash
#
# Symfony AI Mate : l'agent de code interroge l'application au lieu de la deviner.
#
# Lancé par new-project après DevTools et AVANT le premier commit, qui embarque `mate/`, `AGENTS.md` et
# `.agents/skills/`. Mate trouve seul les paquets qui parlent son langage : DevTools (les workflows),
# doctrine-mcp (le mapping réel), crud-bundle et agent-skills-for-symfony (les skills).

set -euo pipefail

cd "${PROJECT_DIR:?}" || exit 1

if [ ! -x vendor/bin/mate ]; then
    printf '/!\\ symfony/ai-mate absent (--no-extras ?) : le projet naît sans Mate.\n' >&2
    exit 0
fi

# La recette de php-http/discovery (dépendance de mcp/sdk, en dev) déclare des services dans TOUS les
# environnements : leur classe n'existe pas en production.
if ! symfony composer show --no-dev --locked php-http/discovery >/dev/null 2>&1; then
    rm -f config/packages/http_discovery.yaml
fi

symfony php vendor/bin/mate init --no-interaction >/dev/null
symfony composer dump-autoload --quiet
symfony php vendor/bin/mate discover --no-interaction >/dev/null
printf '    mate/, AGENTS.md et .agents/skills/ → %s skills\n' "$(find .agents/skills -name SKILL.md 2>/dev/null | wc -l | tr -d ' ')"
