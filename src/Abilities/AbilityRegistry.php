<?php

declare(strict_types=1);

namespace Pollora\McpConnector\Abilities;

use Pollora\Abilities\Domain\Model\NamespacedExposure;
use Pollora\ContentAbilities\Adapter\Out\WordPress\Formatting\FieldDiscovery;
use Pollora\ContentAbilities\Adapter\Out\WordPress\Group\SiteGroup;
use Pollora\ContentAbilities\Adapter\Out\WordPress\PostTypes;
use Pollora\ContentAbilities\ContentAbilities;
use Pollora\ContentAbilities\Domain\Contracts\AbilityGroup;
use Pollora\McpConnector\OAuth\Scope;
use Pollora\McpConnector\Settings;
use Pollora\McpConnector\Support\Failure;

defined('ABSPATH') || exit;

/**
 * Publishes the abilities of `pollora/content-abilities` as this site is configured.
 *
 * The library decides what the abilities are. What stays here is what the site
 * owner chose: the namespace, read-only mode, the enabled groups, the OAuth scope
 * gate, and the `mcp_connector_*` filters other code is written against.
 */
final class AbilityRegistry
{
    /**
     * Filter through which third parties add or remove ability groups.
     */
    public const string GROUPS_FILTER = 'mcp_connector_ability_groups';

    /**
     * Filter through which the addressable post types can be adjusted in code.
     */
    public const string POST_TYPES_FILTER = 'mcp_connector_addressable_post_types';

    /**
     * Filter through which the writable site options can be adjusted in code.
     */
    public const string WRITABLE_OPTIONS_FILTER = 'mcp_connector_writable_options';

    /**
     * Filter through which the custom field sources can be adjusted in code.
     */
    public const string FIELD_SOURCES_FILTER = 'mcp_connector_field_sources';

    /**
     * Fully-qualified names of the abilities registered during this request.
     *
     * @var list<string>
     */
    private static array $registered = [];

    /**
     * @param Settings $settings Resolved plugin configuration.
     */
    public function __construct(private readonly Settings $settings)
    {
    }

    /**
     * Carry the site's configuration and the plugin's own filters into the library.
     *
     * The admin screens read the addressable post types whether or not the
     * abilities are registered, so this is attached on its own. Without it the
     * library falls back to its defaults, which is wider than what an
     * administrator who deselected a type asked for.
     */
    public static function bridge(): void
    {
        add_filter(PostTypes::FILTER, self::addressablePostTypes(...));
        add_filter(
            ContentAbilities::GROUPS_FILTER,
            static fn (array $groups): mixed => apply_filters(self::GROUPS_FILTER, $groups),
        );
        add_filter(
            SiteGroup::WRITABLE_OPTIONS_FILTER,
            static fn (array $options): mixed => apply_filters(self::WRITABLE_OPTIONS_FILTER, $options),
        );
        add_filter(
            FieldDiscovery::SOURCES_FILTER,
            static fn (array $sources): mixed => apply_filters(self::FIELD_SOURCES_FILTER, $sources),
        );
    }

    /**
     * The post types a client may address: the reviewed selection, or the defaults.
     *
     * @param list<string> $defaults The library's defaults.
     *
     * @return mixed What `mcp_connector_addressable_post_types` makes of them.
     */
    public static function addressablePostTypes(array $defaults): mixed
    {
        $settings = Settings::current();

        return apply_filters(
            self::POST_TYPES_FILTER,
            $settings->postTypesReviewed ? $settings->addressablePostTypes : $defaults,
        );
    }

    /**
     * Attach the registration hooks.
     */
    public function register(): void
    {
        $publisher = $this->publisher();
        $publisher->register();

        // Runs after the library's own callback on the same hook.
        add_action('wp_abilities_api_init', static function () use ($publisher): void {
            self::$registered = $publisher->published();
        }, 11);
    }

    /**
     * The library configured as this site is.
     */
    public function publisher(): ContentAbilities
    {
        return new ContentAbilities(
            new NamespacedExposure(
                $this->settings->abilityNamespace,
                $this->settings->readOnlyMode,
                // A token granted only the `read` scope may not change the site, however capable its user.
                static fn (): mixed => Scope::currentAllowsWrite() ?: Failure::forbidden(
                    'change the site: the connected application was granted read-only access',
                ),
            ),
            $this->settings->enabledGroups,
        );
    }

    /**
     * Every group the plugin knows about, before the enabled/disabled filter.
     *
     * @return list<AbilityGroup> The available groups, in display order.
     */
    public static function availableGroups(): array
    {
        return ContentAbilities::availableGroups();
    }

    /**
     * Group keys enabled on a fresh install.
     *
     * @return list<string> The default group keys.
     */
    public static function defaultGroupKeys(): array
    {
        return ContentAbilities::DEFAULT_GROUPS;
    }

    /**
     * Ability names registered during this request.
     *
     * @return list<string> Fully-qualified ability names, e.g. `wp-mcp/get-posts`.
     */
    public static function registeredAbilityNames(): array
    {
        return self::$registered;
    }
}
