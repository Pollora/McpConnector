<?php

declare(strict_types=1);

use Pollora\McpConnector\Server\McpExposure;

describe('whether an ability may be exposed', function (): void {
    it('is what the MCP Adapter would answer', function (array $meta, bool $allowed, bool $explicit): void {
        $ability = new WP_Ability('acme/tool', 'Tool', 'A tool.', 'tools', $meta);

        expect(McpExposure::allows($ability))->toBe($allowed)
            ->and(McpExposure::isExplicit($ability))->toBe($explicit);
    })->with([
        'said for MCP' => [['mcp' => ['public' => true]], true, true],
        'refused for MCP' => [['mcp' => ['public' => false]], false, true],
        'refused for MCP, public in general' => [['public' => true, 'mcp' => ['public' => false]], false, true],
        'said for MCP, private in general' => [['public' => false, 'mcp' => ['public' => true]], true, true],
        'public in general' => [['public' => true], true, false],
        'public in general, MCP left null' => [['public' => true, 'mcp' => ['public' => null]], true, false],
        'public in general, loosely' => [['public' => 1], false, false],
        'malformed MCP metadata' => [['public' => true, 'mcp' => 'yes'], false, false],
        'nothing said' => [[], false, false],
    ]);
});
