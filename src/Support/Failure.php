<?php

declare(strict_types=1);

namespace Pollora\McpConnector\Support;

use WP_Error;

defined('ABSPATH') || exit;

/**
 * Builds the `WP_Error` objects abilities return when they cannot proceed.
 *
 * Returning a `WP_Error` rather than an array with an `error` key matters: the
 * MCP Adapter recognises it and answers with `isError: true`, which is how a
 * client learns the call failed. An error-shaped success payload looks like a
 * successful call that happened to return the word "error", and models act on it.
 *
 * Messages are written for a model that will read them and decide what to do
 * next, so they say what was wrong and, where there is one, what would work.
 */
final class Failure
{
    /**
     * Not instantiable: every member is a static factory.
     */
    private function __construct()
    {
    }

    /**
     * The caller is authenticated but not allowed to do this.
     *
     * @param string $action What was attempted, phrased as an infinitive without "to".
     *
     * @return \WP_Error The error.
     */
    public static function forbidden(string $action): \WP_Error
    {
        return new \WP_Error(
            'mcp_connector_forbidden',
            sprintf(
                /* translators: %s: the attempted action. */
                __('The authenticated user is not allowed to %s.', 'amphibee-mcp-connector'),
                $action,
            ),
            ['status' => 403],
        );
    }
}
