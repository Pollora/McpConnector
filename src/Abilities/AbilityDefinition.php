<?php

declare(strict_types=1);

namespace Pollora\McpConnector\Abilities;

defined('ABSPATH') || exit;

// The name third-party groups are written against; the type now lives in pollora/content-abilities.
class_alias(\Pollora\ContentAbilities\Domain\Model\AbilityDefinition::class, __NAMESPACE__ . '\\AbilityDefinition');
