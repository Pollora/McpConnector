<?php

declare(strict_types=1);

namespace Pollora\McpConnector\Server;

defined('ABSPATH') || exit;

/**
 * Reads whether an ability may be exposed over MCP.
 *
 * The answer lives in the ability's own metadata. Its provider writes it at
 * registration, and the MCP Access screen of the official AI plugin rewrites it
 * there with what the site owner chose. Reading it once abilities are registered
 * therefore respects both, without depending on that plugin.
 */
final class McpExposure
{
    /**
     * Whether an ability may be exposed, as the MCP Adapter understands it.
     *
     * An explicit `meta.mcp.public` wins; without one, the ability's general
     * `meta.public` flag decides. This is the rule of the adapter's own
     * `McpAbilityExposure`, repeated because the settings screen has to answer
     * while the adapter is not active.
     *
     * @param \WP_Ability $ability The ability, once registered.
     *
     * @return bool True when it may be exposed.
     */
    public static function allows(\WP_Ability $ability): bool
    {
        $meta = $ability->get_meta();
        $mcp = $meta['mcp'] ?? [];

        if (! is_array($mcp)) {
            return false;
        }

        return isset($mcp['public']) ? (bool) $mcp['public'] : ($meta['public'] ?? false) === true;
    }

    /**
     * Whether somebody decided about MCP for this ability, rather than in general.
     *
     * `meta.public` says that an ability is fit for outside use. That is not the
     * same as saying that a chat model should have it.
     *
     * @param \WP_Ability $ability The ability, once registered.
     *
     * @return bool True when `meta.mcp.public` is set, to either value.
     */
    public static function isExplicit(\WP_Ability $ability): bool
    {
        $mcp = $ability->get_meta()['mcp'] ?? [];

        return is_array($mcp) && isset($mcp['public']);
    }
}
