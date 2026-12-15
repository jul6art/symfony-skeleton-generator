<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function array_diff;
use function array_filter;
use function array_merge;
use function array_unique;
use function array_values;
use function dirname;
use function file_get_contents;
use function implode;
use function is_string;
use function preg_match;
use function preg_match_all;
use function preg_split;
use function sort;
use function sprintf;
use function str_contains;
use function str_ends_with;
use function str_replace;
use function strlen;
use function substr;

/**
 * Chaque contrôleur Stimulus que le projet MONTE est ENREGISTRÉ sous ce nom. Un identifiant qui ne correspond à aucun
 * contrôleur ne lève rien : l'attribut reste dans la page et rien ne se passe.
 *
 * `assets/bootstrap.js` dérive l'identifiant du chemin, sans toucher aux `_` : un `form/first_error_controller.js`
 * deviendrait `form--first_error`, quand le thème monte `form--first-error` — et le curseur resterait sur `<body>` après
 * chaque refus. Vérifier que le fichier existe et que l'attribut est écrit ne suffit pas : ce test vérifie que les deux
 * noms se rejoignent. Un contrôleur s'écrit donc avec des tirets (`first-error_controller.js`).
 */
#[CoversNothing]
final class StimulusIdentifierTest extends TestCase
{
    /**
     * Des `data-controller` qui ne nomment pas un contrôleur Stimulus : `csrf-protection` marque le champ du jeton pour
     * `csrf_protection_controller.js` de Symfony, un module d'écouteurs du document — importé, jamais enregistré.
     */
    private const array NOT_STIMULUS = ['csrf-protection'];

    public function testEveryMountedControllerIsRegisteredUnderThatName(): void
    {
        $registered = self::registered();
        $mounted = self::mounted();

        self::assertNotEmpty($mounted);
        $missing = array_values(array_diff($mounted, $registered, self::NOT_STIMULUS));
        sort($missing);

        self::assertSame([], $missing, sprintf(
            "Identifiants montés sans contrôleur enregistré : %s.\nEnregistrés (d'après `assets/bootstrap.js`) : %s.",
            implode(', ', $missing),
            implode(', ', $registered),
        ));
    }

    /** Le thème monte le contrôleur du premier champ en erreur sur chaque formulaire : il doit en être. */
    public function testTheFirstErrorControllerIsAmongThem(): void
    {
        self::assertContains('form--first-error', self::mounted());
        self::assertContains('form--first-error', self::registered());
    }

    /**
     * Les identifiants que `assets/bootstrap.js` enregistre : le chemin sous `assets/controllers/`, sans
     * `_controller.js`, les dossiers joints par `--` — exactement sa règle, `_` compris.
     *
     * @return list<string>
     */
    private static function registered(): array
    {
        $root = self::root().'/assets/controllers/';
        $identifiers = [];
        foreach (self::files($root, '_controller.js') as $path) {
            $relative = substr($path, strlen($root));
            $identifiers[] = str_replace('/', '--', substr($relative, 0, -strlen('_controller.js')));
        }

        return self::unique($identifiers);
    }

    /**
     * Les identifiants montés : les `data-controller` des gabarits, ceux que les types de formulaire écrivent dans
     * leurs `attr`, et celui que le thème ajoute à chaque `<form>`.
     *
     * @return list<string>
     */
    private static function mounted(): array
    {
        $identifiers = [];
        foreach (self::files(self::root().'/templates', '.twig') as $path) {
            $source = self::read($path);
            preg_match_all('/data-controller="([^"]+)"/', $source, $attributes);
            foreach ($attributes[1] as $value) {
                if (str_contains($value, '{{') || str_contains($value, '{%')) {
                    continue;
                }
                $identifiers = array_merge($identifiers, self::split($value));
            }
            // `{% set attr = attr|merge({'data-controller': (… ~ ' form--first-error')|trim}) %}` dans le thème — sur
            // la ligne d'un `data-controller` seulement : `row_class ~ ' field--group'` est une classe CSS.
            preg_match_all("/'data-controller'[^\\n]*~ '\\s*([a-z0-9-]+(?:--[a-z0-9-]+)+)'/", $source, $appended);
            $identifiers = array_merge($identifiers, $appended[1]);
        }
        foreach (self::files(self::root().'/src', '.php') as $path) {
            preg_match_all("/'data-controller' => '([^']+)'/", self::read($path), $attributes);
            foreach ($attributes[1] as $value) {
                $identifiers = array_merge($identifiers, self::split($value));
            }
        }

        return self::unique($identifiers);
    }

    /** @return list<string> */
    private static function split(string $value): array
    {
        $parts = preg_split('/\s+/', $value);

        return false === $parts ? [] : array_values(array_filter($parts, static fn (string $part): bool => 1 === preg_match('/^[a-z0-9-]+(?:--[a-z0-9_-]+)*$/', $part)));
    }

    /**
     * @param list<string> $values
     *
     * @return list<string>
     */
    private static function unique(array $values): array
    {
        $values = array_values(array_unique($values));
        sort($values);

        return $values;
    }

    /** @return list<string> */
    private static function files(string $directory, string $suffix): array
    {
        $files = [];
        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile() && str_ends_with($file->getPathname(), $suffix)) {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    private static function read(string $path): string
    {
        $contents = file_get_contents($path);
        self::assertTrue(is_string($contents), $path);

        return $contents;
    }

    private static function root(): string
    {
        return dirname(__DIR__, 2);
    }
}
