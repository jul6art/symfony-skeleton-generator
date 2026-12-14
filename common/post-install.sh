#!/usr/bin/env bash
#
# Retouches communes à tous les modes, après les recettes Flex et les overlays.
#
set -euo pipefail
cd "$PROJECT_DIR"

# ⚠️ **Les ports publiés par Docker écoutent sur 127.0.0.1**. Une recette
# Flex écrit `- "5432"` (port hôte au hasard) ou `- "8080:80"` : Docker les ouvre sur TOUTES les
# interfaces, et la base de développement, avec son mot de passe d'exemple, répond à qui partage le
# réseau du poste (café, coworking, Wi-Fi d'hôtel). Seules les lignes d'un bloc `ports:` sont touchées.
for file in compose.yaml compose.override.yaml docker-compose.yml docker-compose.override.yml; do
    [ -f "$file" ] || continue
    perl -i -pe '
        if (/^(\s*)ports:\s*$/) { $indent = length($1); next; }
        if (defined $indent) {
            if (/^(\s*)-\s/ && length($1) > $indent) {
                s/^(\s*-\s*)"?(\d+)"?\s*$/$1"127.0.0.1::$2"\n/;
                s/^(\s*-\s*)"?(\d+:\d+(?:\/(?:tcp|udp))?)"?\s*$/$1"127.0.0.1:$2"\n/;
            } elsif (/^(\s*)\S/ && length($1) <= $indent) {
                undef $indent;
            }
        }
    ' "$file"
    printf '    %s : ports publiés sur 127.0.0.1\n' "$file"
done

# ⚠️ **Aucune politique `restart:` dans le Compose de développement**. La recette Flex de
# symfony/mercure-bundle écrit `restart: unless-stopped` : le démon Docker relance alors Mercure SEUL à
# chacun de ses démarrages, sans le reste de la pile, même pour un projet qu'on n'a pas ouvert depuis
# des semaines. Un service qui en a besoin pour fonctionner (un worker qui sort normalement) la remet,
# avec un commentaire qui dit pourquoi. `composer recipes:update` peut la réécrire : la retirer à nouveau.
for file in compose.yaml compose.override.yaml docker-compose.yml docker-compose.override.yml; do
    [ -f "$file" ] || continue
    if grep -qE '^[[:space:]]+restart:' "$file"; then
        perl -ni -e 'print unless /^\s+restart:\s/' "$file"
        printf '    %s : politiques « restart: » retirées (développement)\n' "$file"
    fi
done

# Les deux variables que lit `config/packages/trusted_proxies.yaml` en production :
# vides ici, réglées par le `.env.local` du serveur.
if [ -f .env ] && ! grep -q '^TRUSTED_HOSTS=' .env; then
    printf '    .env : TRUSTED_PROXIES et TRUSTED_HOSTS (production)\n'
    cat >> .env <<'ENV'

###> trusted proxies and hosts (config/packages/trusted_proxies.yaml) ###
# Production only. The proxy in front of PHP, if any (Varnish: 127.0.0.1); never REMOTE_ADDR.
TRUSTED_PROXIES=
# The hosts the production answers for, as a regex (^(www\.)?example\.com$); any other Host gets a 400.
TRUSTED_HOSTS=
###< trusted proxies and hosts ###
ENV
fi

# ORM 3.8 : SchemaTool passe par l'API d'éditeur de schéma de DBAL, la seule qui reste en ORM 4.0. Sans
# l'option, chaque création de schéma (les tests, `doctrine:schema:*`) lève une dépréciation, et
# `make qa` est rouge. La recette de doctrine-bundle ne l'écrit pas : on l'ajoute sous `orm:`.
if [ -f config/packages/doctrine.yaml ] && ! grep -q 'use_schema_editor_api' config/packages/doctrine.yaml; then
    LINE="        # ORM 3.8 : SchemaTool par l'API d'éditeur de schéma de DBAL, la seule qui reste en ORM 4.0.
        use_schema_editor_api: true
" perl -0pi -e 's/(\n    orm:\n)/$1$ENV{LINE}/' config/packages/doctrine.yaml
    if grep -q 'use_schema_editor_api: true' config/packages/doctrine.yaml; then
        printf '    doctrine.yaml : API d’éditeur de schéma de DBAL (ORM 3.8)\n'
    else
        printf '    ⚠️  doctrine.yaml : pas de bloc « orm: » où poser use_schema_editor_api\n'
    fi
fi
