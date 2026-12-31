<?php

declare(strict_types=1);

use Brain\Monkey\Functions;
use Pollora\Abilities\Adapter\Out\WordPress\PreviewableAbility;
use Pollora\McpConnector\Abilities\AbilityRegistry;
use Pollora\McpConnector\Settings;

/**
 * What an update of the bundled libraries must not change behind the back of a
 * site owner: which abilities this plugin publishes, and which of them write.
 *
 * A new ability in pollora/content-abilities fails these tests, so that exposing
 * it is a decision taken here and written in the changelog.
 */
const UPGRADETEST_READS = [
    'get-media',
    'get-menu-items',
    'get-menu-locations',
    'get-menus',
    'get-pages',
    'get-post',
    'get-post-types',
    'get-posts',
    'get-site-info',
    'get-taxonomies',
    'get-terms',
    'get-user',
    'get-users',
];

const UPGRADETEST_WRITES = [
    'add-menu-item',
    'assign-menu-location',
    'create-menu',
    'create-post',
    'create-term',
    'delete-media',
    'delete-menu-item',
    'delete-post',
    'delete-term',
    'set-featured-image',
    'set-post-terms',
    'update-media',
    'update-menu-item',
    'update-option',
    'update-post',
    'upload-media-from-url',
];

/**
 * Publish every built-in group through the plugin's configuration.
 *
 * @param array<string, mixed> $settings
 *
 * @return array<string, array<string, mixed>> What WordPress received, by ability slug.
 */
function upgradetestPublish(array $settings = []): array
{
    $api = [];
    Functions\when('wp_has_ability')->justReturn(false);
    Functions\when('wp_register_ability')->alias(static function (string $name, array $args) use (&$api): object {
        $api[substr($name, strlen('wp-mcp/'))] = $args;

        return new stdClass();
    });

    $groups = ['content', 'taxonomy', 'media', 'navigation', 'users', 'site'];

    (new AbilityRegistry(Settings::fromArray(['enabled_groups' => $groups] + $settings)))->publisher()->registerAbilities();
    ksort($api);

    return $api;
}

beforeEach(fn () => Settings::forget());
afterEach(fn () => Settings::forget());

it('publishes exactly the reviewed abilities', function (): void {
    $expected = [...UPGRADETEST_READS, ...UPGRADETEST_WRITES];
    sort($expected);

    expect(array_keys(upgradetestPublish()))->toBe($expected);
});

it('publishes the reading abilities only on a read-only site', function (): void {
    expect(array_keys(upgradetestPublish(['read_only_mode' => true])))->toBe(UPGRADETEST_READS);
});

it('registers every writing ability as one that can say what it would change, and no other', function (): void {
    $previewable = array_keys(array_filter(
        upgradetestPublish(),
        static fn (array $args): bool => ($args['ability_class'] ?? null) === PreviewableAbility::class,
    ));

    expect($previewable)->toBe(UPGRADETEST_WRITES);
});

it('marks the abilities that return text written by others', function (string $slug): void {
    expect(upgradetestPublish()[$slug]['meta']['untrusted'] ?? false)->toBeTrue();
})->with(['get-posts', 'get-post', 'get-pages', 'get-terms', 'get-media', 'get-menu-items', 'get-users', 'get-user', 'update-post']);

it('refuses a release build without the class the previewable abilities are made of', function (): void {
    $root = dirname(__DIR__, 3);
    $file = 'vendor/pollora/abilities/wordpress/PreviewableAbility.php';

    expect(is_file($root . '/' . $file))->toBeTrue()
        ->and((string) file_get_contents($root . '/.github/workflows/release.yml'))->toContain($file);
});
