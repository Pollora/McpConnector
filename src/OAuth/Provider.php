<?php

declare(strict_types=1);

namespace Pollora\McpConnector\OAuth;

use Pollora\McpConnector\Server\ExternalScopeGate;
use Pollora\McpConnector\Server\ServerRegistry;
use Pollora\McpConnector\Settings;
use Pollora\OAuthServer\Configuration;
use Pollora\OAuthServer\Names;
use Pollora\OAuthServer\OAuthServer;

defined('ABSPATH') || exit;

/**
 * The OAuth server of pollora/oauth-server, set up the way this plugin always ran it.
 *
 * Every name below is the one the plugin stored data under before the server became a library: the
 * clients, tokens, schedule and filters of a site that upgrades stay where they were. Changing one
 * would sign every connected client out, so a test pins them.
 */
final class Provider
{
    private static ?OAuthServer $server = null;

    private function __construct()
    {
    }

    /**
     * The server, built on first use.
     */
    public static function server(): OAuthServer
    {
        return self::$server ??= new OAuthServer(self::configuration());
    }

    /**
     * Forget the server built so far. Meant for tests.
     */
    public static function forget(): void
    {
        self::$server = null;
    }

    /**
     * Where this plugin stores what the server keeps, and the hooks it offers.
     */
    public static function names(): Names
    {
        return new Names(
            clientsOption: 'mcp_connector_oauth_clients',
            accessTokensOption: 'mcp_connector_oauth_access_tokens',
            refreshTokensOption: 'mcp_connector_oauth_refresh_tokens',
            codePrefix: 'mcp_connector_oauth_code_',
            registrationPrefix: 'mcp_connector_reg_rate_',
            lockPrefix: 'mcp_connector_lock_',
            cronHook: 'mcp_connector_purge_expired_grants',
            nonceAction: 'mcp_connector_authorize',
            maxClientsFilter: 'mcp_connector_max_registered_clients',
            rateLimitFilter: 'mcp_connector_registration_rate_limit',
            documentPrefix: 'mcp_connector_oauth_client_doc_',
            clientHostFilter: 'mcp_connector_oauth_client_host_allowed',
        );
    }

    /**
     * What the plugin decides for the server. The settings are read at each request, not once at boot.
     */
    public static function configuration(): Configuration
    {
        return new Configuration(
            restNamespace: 'mcp-connector/v1',
            resourceUrl: static fn (): string => ServerRegistry::endpointUrl(),
            resourceRoute: ServerRegistry::ROUTE_NAMESPACE,
            tokenRoutes: ['mcp', 'wp-abilities'],
            capability: static fn (): string => Settings::current()->requiredCapability,
            registrationOpen: static fn (): bool => Settings::current()->dynamicRegistrationOpen,
            names: self::names(),
            scopes: static fn (): array => ExternalScopeGate::declaredScopes(),
        );
    }
}
