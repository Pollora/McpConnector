<?php

declare(strict_types=1);

use Pollora\McpConnector\OAuth\Provider;
use Pollora\McpConnector\Settings;
use Pollora\OAuthServer\OAuthServer;

beforeEach(function (): void {
    Provider::forget();
    Settings::forget();
});

afterEach(function (): void {
    Provider::forget();
    Settings::forget();
});

describe('the names the server stores things under', function (): void {
    // Each of these is where a site that connected a client before the server became a library keeps
    // its clients, tokens and schedule. Renaming one signs every connected client out: the values
    // are pinned here, in full, on purpose.
    it('are the ones the plugin has always used', function (): void {
        expect(get_object_vars(Provider::names()))->toBe([
            'clientsOption' => 'mcp_connector_oauth_clients',
            'accessTokensOption' => 'mcp_connector_oauth_access_tokens',
            'refreshTokensOption' => 'mcp_connector_oauth_refresh_tokens',
            'codePrefix' => 'mcp_connector_oauth_code_',
            'registrationPrefix' => 'mcp_connector_reg_rate_',
            'lockPrefix' => 'mcp_connector_lock_',
            'cronHook' => 'mcp_connector_purge_expired_grants',
            'nonceAction' => 'mcp_connector_authorize',
            'maxClientsFilter' => 'mcp_connector_max_registered_clients',
            'rateLimitFilter' => 'mcp_connector_registration_rate_limit',
            'documentPrefix' => 'mcp_connector_oauth_client_doc_',
            'clientHostFilter' => 'mcp_connector_oauth_client_host_allowed',
        ]);
    });

    it('are the ones uninstall.php deletes', function (): void {
        $uninstall = (string) file_get_contents(dirname(__DIR__, 3) . '/uninstall.php');

        foreach ([Provider::names()->clientsOption, Provider::names()->accessTokensOption, Provider::names()->refreshTokensOption] as $option) {
            expect($uninstall)->toContain("delete_option('{$option}')");
        }

        expect($uninstall)->toContain("wp_clear_scheduled_hook('" . Provider::names()->cronHook . "')");
    });
});

describe('the configuration of the server', function (): void {
    it('keeps the REST namespace and the routes a token alone may reach', function (): void {
        $config = Provider::configuration();

        expect($config->restNamespace)->toBe('mcp-connector/v1')
            ->and($config->resourceRoute)->toBe('mcp')
            ->and($config->tokenRoutes)->toBe(['mcp', 'wp-abilities']);
    });

    it('asks the settings each time who may approve a request and whether clients may register', function (): void {
        $config = Provider::configuration();

        $this->setSettings(['required_capability' => 'manage_options', 'dynamic_registration_open' => false]);
        Settings::forget();

        expect(($config->capability)())->toBe('manage_options')
            ->and(($config->registrationOpen)())->toBeFalse();

        $this->setSettings(['dynamic_registration_open' => true]);
        Settings::forget();

        expect(($config->registrationOpen)())->toBeTrue();
    });

    it('announces the MCP endpoint as the protected resource', function (): void {
        expect((Provider::configuration()->resourceUrl)())->toBe(Pollora\McpConnector\Server\ServerRegistry::endpointUrl());
    });

    it('builds one server and keeps it', function (): void {
        expect(Provider::server())->toBeInstanceOf(OAuthServer::class)->toBe(Provider::server());
    });
});
