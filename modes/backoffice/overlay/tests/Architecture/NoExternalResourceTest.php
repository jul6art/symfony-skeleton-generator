<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function dirname;
use function file_get_contents;
use function implode;
use function in_array;
use function preg_match;
use function sprintf;
use function str_replace;
use function strlen;
use function substr;

/**
 * Une page ne charge rien hors du serveur : ni feuille, ni police, ni script venus d'un autre domaine.
 *
 * Chaque écran appelait `fonts.googleapis.com` puis `fonts.gstatic.com` pour la police Inter : l'adresse et la page
 * visitée partaient chez un tiers, et la CSP, qui n'autorise que `'self'` pour les polices, le signalait. Inter est
 * servie par le build (`@fontsource/inter`, importé dans `assets/app.js`). Un lien documentaire (`<a href="https://…">`)
 * reste permis : il ne se charge pas tout seul.
 */
#[CoversNothing]
final class NoExternalResourceTest extends TestCase
{
    /** Ce qui se CHARGE avec la page, quand l'adresse est absolue. */
    private const array LOADED = [
        'un @import de feuille' => '#@import\s+(?:url\(\s*)?[\'"]?(?:https?:)?//#i',
        'un url() de feuille (police, image)' => '#\burl\(\s*[\'"]?(?:https?:)?//#i',
        'une <link href>' => '#<link\b[^>]*\bhref\s*=\s*[\'"](?:https?:)?//#i',
        'un <script src>' => '#<script\b[^>]*\bsrc\s*=\s*[\'"](?:https?:)?//#i',
    ];

    public function testNothingIsLoadedFromAnotherServer(): void
    {
        $found = [];
        foreach (self::files() as $path => $source) {
            foreach (self::LOADED as $what => $pattern) {
                if (1 === preg_match($pattern, $source, $match)) {
                    $found[] = sprintf('%s : %s (« %s »)', $path, $what, $match[0]);
                }
            }
        }

        self::assertSame([], $found, "Une ressource chargée hors du serveur :\n".implode("\n", $found));
    }

    public function testInterIsServedByTheBuild(): void
    {
        $app = (string) file_get_contents(self::root().'/assets/app.js');

        foreach (['400', '500', '600', '700', '800'] as $weight) {
            self::assertStringContainsString(sprintf("import '@fontsource/inter/%s.css';", $weight), $app, sprintf('La graisse %s du preset d\'admin-bundle.', $weight));
        }
    }

    /**
     * @return array<string, string> chemin relatif à la racine => contenu
     */
    private static function files(): array
    {
        $root = self::root();
        $files = [];
        foreach (['assets', 'templates'] as $folder) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$folder, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (!$file instanceof SplFileInfo || !in_array($file->getExtension(), ['css', 'scss', 'js', 'twig'], true)) {
                    continue;
                }
                $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                $files[$path] = (string) file_get_contents($file->getPathname());
            }
        }

        self::assertNotEmpty($files);

        return $files;
    }

    private static function root(): string
    {
        return dirname(__DIR__, 2);
    }
}
