# {{PROJECT_NAME}} — mode {{MODE}} — Symfony {{SYMFONY_VERSION}} / PHP {{PHP_VERSION}}
# Généré par le skeleton maison le {{DATE}}.

SHELL := /bin/bash
.DEFAULT_GOAL := help

PHP      := symfony php
COMPOSER := symfony composer
CONSOLE  := symfony console

.PHONY: help install start stop logs cc db-create db-diff db-migrate db-reset \
        fixtures test test-serial cs cs-fix rector rector-fix twig stan qa secrets docs docs-check

help: ## Liste les cibles disponibles
	@grep -hE '^[a-zA-Z0-9_-]+:.*?## ' $(MAKEFILE_LIST) \
		| sort \
		| awk 'BEGIN {FS = ":.*?## "} {printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2}'

install: ## Installe les dépendances
	$(COMPOSER) install

start: ## Démarre le serveur local (https)
	symfony server:start -d
	@symfony open:local || true

stop: ## Arrête le serveur local
	symfony server:stop

logs: ## Suit les logs du serveur local
	symfony server:log

cc: ## Vide le cache
	$(CONSOLE) cache:clear

db-create: ## Crée la base de données
	$(CONSOLE) doctrine:database:create --if-not-exists

db-diff: ## Génère une migration à partir des entités
	$(CONSOLE) doctrine:migrations:diff

db-migrate: ## Applique les migrations
	$(CONSOLE) doctrine:migrations:migrate --no-interaction

db-reset: ## Recrée la base à zéro (destructif)
	$(CONSOLE) doctrine:database:drop --force --if-exists
	$(MAKE) db-create db-migrate

crud: ## Génère le CRUD d'une entité selon le mode du projet — ENTITY=Contact, ARGS="--dry-run" pour le plan seul
	$(CONSOLE) jul6art:make:crud $(ENTITY) $(ARGS)

fixtures: ## Recharge les fixtures
	$(CONSOLE) doctrine:fixtures:load --no-interaction

# Le lanceur parallèle si le mode en fournit un, le lanceur simple sinon. La condition évite de
# forker ce Makefile par mode : un mode dont la suite s'isole naturellement (SQLite en mémoire)
# dépose son `paratest.sh` dans son overlay et gagne la parallélisation ; les autres gardent
# PHPUnit, sans qu'aucune cible ne mente sur ce qu'elle fait.
test: ## Lance les tests (en parallèle si paratest.sh est présent)
	@if [ -x ./paratest.sh ]; then ./paratest.sh; else $(PHP) vendor/bin/phpunit; fi

# ⚠️ Le mono-thread reste la RÉFÉRENCE. Un test qui ne tombe qu'en parallèle dépend d'un état
# partagé entre processus — un fichier à chemin fixe, un port, une horloge — et c'est LUI qu'il
# faut corriger : le rejouer ici sert à le confirmer, pas à s'en dispenser.
test-serial: ## Lance les tests en un seul processus (référence, pour reproduire un échec)
	$(PHP) vendor/bin/phpunit

cs: ## Vérifie le style de code
	$(PHP) vendor/bin/php-cs-fixer fix --dry-run --diff

cs-fix: ## Corrige le style de code
	$(PHP) vendor/bin/php-cs-fixer fix

rector: ## Vérifie que Rector n'a plus rien à changer
	$(PHP) vendor/bin/rector process --dry-run --no-progress-bar

rector-fix: ## Applique Rector
	$(PHP) vendor/bin/rector process --no-progress-bar

# Le standard Twig officiel (twigcs) ; ses avertissements bloquent aussi. Il n'a pas de correcteur. ⚠️ Une variable
# qu'il dit inutilisée peut être lue par un parent, une inclusion ou un bloc enfant, qu'il ne voit pas : elle reste,
# marquée `{# twigcs use-var nom #}{# lue par … #}`, jamais retirée sur sa seule parole. Les modes sans gabarits
# (api, api-platform) n'installent pas twigcs : la cible le dit et passe.
twig: ## Vérifie les gabarits Twig au standard officiel (twigcs)
	@if [ -x vendor/bin/twigcs ]; then $(PHP) vendor/bin/twigcs templates --severity warning; else echo "twigcs absent : ce mode n'a pas de gabarits Twig."; fi

stan: ## Analyse statique
	$(CONSOLE) cache:warmup --env=dev
	$(PHP) vendor/bin/phpstan analyse --memory-limit=1G

qa: cs rector twig stan test ## Style (PHP et Twig) + Rector + analyse statique + tests

secrets: ## Écrit dans .env.prod.local les secrets qu'un cache prod demande sur ce poste, sans les afficher (core-bundle, ADR-0002)
	@CONSOLE="$(CONSOLE)" vendor/bin/dev-secrets

docs: ## Met à jour la carte des workflows (docs/workflows/), sans IA
	$(PHP) vendor/bin/devtools workflows:inspect --no-ai

docs-check: ## Échoue si la carte des workflows ne reflète plus le code
	$(PHP) vendor/bin/devtools workflows:check

# Cibles spécifiques au mode ({{MODE}}) et ajouts locaux.
-include .make/*.mk
