<?php

declare(strict_types=1);

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Pollora\ContentAbilities\Adapter\Out\WordPress\PostTypes;
use Pollora\ContentAbilities\ContentAbilities;
use Pollora\ContentAbilities\Domain\Contracts\AbilityGroup;
use Pollora\McpConnector\Abilities\AbilityCategory;
use Pollora\McpConnector\Abilities\AbilityDefinition;
use Pollora\McpConnector\Abilities\AbilityGroup as PluginAbilityGroup;
use Pollora\McpConnector\Abilities\AbilityRegistry;
use Pollora\McpConnector\OAuth\Scope;
use Pollora\McpConnector\Settings;

/**
 * A third-party group, written against the plugin's names.
 */
function registrytestGroup(): PluginAbilityGroup
{
    return new class () implements PluginAbilityGroup {
        public function key(): string
        {
            return 'spy';
        }

        public function label(): string
        {
            return 'Spy';
        }

        public function description(): string
        {
            return 'Spy group';
        }

        public function definitions(): array
        {
            $schema = ['type' => 'object', 'properties' => []];
            $allow = static fn (): bool => true;

            return [
                AbilityDefinition::reading('peek', 'Peek', 'Reads.', AbilityCategory::Content, $schema, $allow, $allow),
                AbilityDefinition::writing('poke', 'Poke', 'Writes.', AbilityCategory::Content, $schema, $allow, $allow),
            ];
        }
    };
}

/**
 * Publish through the plugin's configuration.
 *
 * @param array<string, mixed> $settings
 *
 * @return ArrayObject<string, array<string, mixed>> What WordPress received.
 */
function registrytestPublish(array $settings): ArrayObject
{
    /** @var ArrayObject<string, array<string, mixed>> $api */
    $api = new ArrayObject();
    Functions\when('wp_has_ability')->justReturn(false);
    Functions\when('wp_register_ability')->alias(static function (string $name, array $args) use ($api): object {
        $api[$name] = $args;

        return new stdClass();
    });
    Filters\expectApplied(ContentAbilities::GROUPS_FILTER)->andReturn([registrytestGroup()]);

    (new AbilityRegistry(Settings::fromArray($settings)))->publisher()->registerAbilities();

    return $api;
}

beforeEach(function (): void {
    Settings::forget();
    Scope::setCurrent(null);
});

afterEach(function (): void {
    Settings::forget();
    Scope::setCurrent(null);
});

describe('publishing with the site configuration', function (): void {
    it('uses the configured namespace and accepts a group written against the plugin names', function (): void {
        $api = registrytestPublish(['enabled_groups' => ['spy'], 'ability_namespace' => 'acme']);

        expect(array_keys($api->getArrayCopy()))->toBe(['acme/peek', 'acme/poke']);
    });

    it('publishes no writing ability in read-only mode', function (): void {
        $api = registrytestPublish(['enabled_groups' => ['spy'], 'read_only_mode' => true]);

        expect(array_keys($api->getArrayCopy()))->toBe(['wp-mcp/peek']);
    });

    it('skips a group the site has not enabled', function (): void {
        expect(registrytestPublish(['enabled_groups' => ['content']]))->toHaveCount(0);
    });

    it('refuses a write to a read-only token, with the plugin error code', function (): void {
        $api = registrytestPublish(['enabled_groups' => ['spy']]);
        Scope::setCurrent(['read']);

        expect($api['wp-mcp/poke']['permission_callback']([])->get_error_code())->toBe('mcp_connector_forbidden')
            ->and($api['wp-mcp/peek']['permission_callback']([]))->toBeTrue();
    });

    it('lets a write token through to the ability own check', function (): void {
        $api = registrytestPublish(['enabled_groups' => ['spy']]);
        Scope::setCurrent(['read', 'write']);

        expect($api['wp-mcp/poke']['permission_callback']([]))->toBeTrue();
    });

    it('reports the names once the library has registered them', function (): void {
        $hooks = [];
        Functions\when('add_action')->alias(static function (string $hook, callable $callback, int $priority = 10) use (&$hooks): bool {
            $hooks[$hook][$priority] = $callback;

            return true;
        });
        $api = new ArrayObject();
        Functions\when('wp_has_ability')->justReturn(false);
        Functions\when('wp_register_ability')->alias(static function (string $name, array $args) use ($api): object {
            $api[$name] = $args;

            return new stdClass();
        });
        Filters\expectApplied(ContentAbilities::GROUPS_FILTER)->andReturn([registrytestGroup()]);

        (new AbilityRegistry(Settings::fromArray(['enabled_groups' => ['spy']])))->register();
        $hooks['wp_abilities_api_init'][10]();
        $hooks['wp_abilities_api_init'][11]();

        expect(AbilityRegistry::registeredAbilityNames())->toBe(['wp-mcp/peek', 'wp-mcp/poke']);
    });
});

/*
 * The security half of the extraction: the library no longer reads the settings, so a
 * type an administrator deselected is only refused if the plugin hands the selection over.
 */
describe('the post types a client may address', function (): void {
    it('are the reviewed selection, so a deselected type is refused', function (): void {
        $this->setSettings(['post_types_reviewed' => true, 'addressable_post_types' => ['page']]);

        expect(AbilityRegistry::addressablePostTypes(['post', 'page', 'attachment']))->toBe(['page']);
    });

    it('are the library defaults until reviewed', function (): void {
        expect(AbilityRegistry::addressablePostTypes(['post', 'page']))->toBe(['post', 'page']);
    });

    it('can be adjusted by the plugin filter', function (): void {
        Filters\expectApplied(AbilityRegistry::POST_TYPES_FILTER)->once()->andReturn(['book']);

        expect(AbilityRegistry::addressablePostTypes(['post']))->toBe(['book']);
    });
});

describe('the bridge', function (): void {
    it('attaches the four library filters', function (): void {
        $filters = [];
        Functions\when('add_filter')->alias(static function (string $hook) use (&$filters): bool {
            $filters[] = $hook;

            return true;
        });

        AbilityRegistry::bridge();

        expect($filters)->toBe([
            PostTypes::FILTER,
            ContentAbilities::GROUPS_FILTER,
            'pollora/content_abilities/writable_options',
            'pollora/content_abilities/field_sources',
        ]);
    });

    it('lists the six built-in groups and the same defaults as before', function (): void {
        expect(array_map(static fn (AbilityGroup $group): string => $group->key(), AbilityRegistry::availableGroups()))
            ->toBe(['content', 'taxonomy', 'media', 'navigation', 'users', 'site'])
            ->and(AbilityRegistry::defaultGroupKeys())->toBe(['content', 'taxonomy', 'media', 'navigation', 'site']);
    });
});
