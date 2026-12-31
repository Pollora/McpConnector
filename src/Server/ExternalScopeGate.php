<?php

declare(strict_types=1);

namespace Pollora\McpConnector\Server;

use Pollora\McpConnector\Settings;
use Pollora\McpConnector\Support\Failure;
use Pollora\OAuthServer\Scope;

defined('ABSPATH') || exit;

/**
 * Applies the OAuth scope gate to the abilities other plugins register.
 *
 * The abilities of this plugin refuse a write to a token granted only the
 * `read` scope. An ability published by another plugin, and selected for the
 * MCP server, goes through that plugin's own permission callback, which knows
 * nothing about scopes: a read-only token could call it, whatever it changes.
 *
 * Every ability that does not claim `readonly` in its annotations is therefore
 * wrapped, as it is registered, with the same check. A request that carries no
 * token is not affected: the scope is only recorded for a bearer token.
 *
 * An ability may name a scope of its own in `meta.oauth_scope`, such as
 * `adi:run`, with the sentence for the consent screen in
 * `meta.oauth_scope_description`. A token then needs that scope, in place of
 * `write`, and needs it to read too.
 */
final class ExternalScopeGate
{
    /**
     * @param Settings $settings The plugin settings, for the namespace of its own abilities.
     */
    public function __construct(private readonly Settings $settings)
    {
    }

    /**
     * Attach the filter that wraps the permission callback of an ability being registered.
     */
    public function register(): void
    {
        add_filter('wp_register_ability_args', $this->gate(...), 10, 2);
    }

    /**
     * Wrap the permission callback of an ability that may change the site.
     *
     * @param mixed $args The registration arguments of the ability.
     * @param mixed $name The ability name, `namespace/slug`.
     *
     * @return mixed The arguments, with a gated permission callback when the ability is not read-only.
     */
    public function gate(mixed $args, mixed $name): mixed
    {
        if (! is_array($args) || ! is_string($name) || str_starts_with($name, $this->settings->abilityNamespace . '/')) {
            return $args;
        }

        $permission = $args['permission_callback'] ?? null;
        $scope = self::namedScope($args['meta'] ?? null);

        if (! is_callable($permission) || ($scope === null && self::claimsReadOnly($args))) {
            return $args;
        }

        $args['permission_callback'] = static function (mixed ...$arguments) use ($permission, $scope): mixed {
            if ($scope === null && ! Scope::currentAllowsWrite()) {
                return Failure::forbidden(
                    'change the site: the connected application was granted read-only access',
                );
            }

            if ($scope !== null && ! Scope::currentAllows($scope)) {
                return Failure::forbidden(sprintf(
                    'do this: the connected application was not granted "%s". Connect it again and grant it',
                    $scope,
                ));
            }

            return $permission(...$arguments);
        };

        return $args;
    }

    /**
     * The scopes the registered abilities name, with their sentences, for the
     * authorization server to offer.
     *
     * @return array<string, string>
     */
    public static function declaredScopes(): array
    {
        if (! function_exists('wp_get_abilities') || ! did_action('init')) {
            return [];
        }

        $scopes = [];

        foreach (wp_get_abilities() as $ability) {
            $meta = $ability->get_meta();
            $scope = self::namedScope($meta);
            $description = $meta['oauth_scope_description'] ?? null;

            if ($scope !== null && is_string($description) && McpExposure::allows($ability)) {
                $scopes[$scope] = $description;
            }
        }

        return $scopes;
    }

    /**
     * The scope an ability names. Always `owner:right`: none can pass for `read` or
     * `write` and so ask for less than the rule it replaces.
     */
    private static function namedScope(mixed $meta): ?string
    {
        $scope = is_array($meta) ? ($meta['oauth_scope'] ?? null) : null;

        return is_string($scope) && preg_match('/^[a-z0-9_-]+:[a-z0-9_-]+\z/', $scope) === 1 ? $scope : null;
    }

    /**
     * Whether the ability says, in its annotations, that it changes nothing.
     *
     * An ability that does not say so is treated as one that writes.
     *
     * @param array<mixed> $args The registration arguments.
     */
    private static function claimsReadOnly(array $args): bool
    {
        $meta = $args['meta'] ?? null;
        $annotations = is_array($meta) ? ($meta['annotations'] ?? null) : null;

        return is_array($annotations) && isset($annotations['readonly']) && (bool) $annotations['readonly'];
    }
}
