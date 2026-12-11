<?php

declare(strict_types=1);

namespace Panelume\Panel;

use Panelume\Access\AccessChannel;
use Panelume\Access\GatePanelAccessPolicy;
use Panelume\Access\PanelAccessPolicy;
use Panelume\Access\PanelOperation;
use Panelume\Resources\Resource;

class Panel
{
    private readonly PanelAccessPolicy $accessPolicy;

    /** @var array<string, list<string>> */
    private readonly array $channelGuards;

    /** @var list<string> */
    private readonly array $publicOperations;

    public function __construct(
        public readonly string $id,
        public readonly string $prefix,
        public readonly array $middleware,
        public readonly array $resources = ['*'],
        public readonly array $pages = ['*'],
        public readonly array $branding = ['title' => 'Panelume'],
        public readonly array $authConfig = [
            'enabled' => true,
            'guards' => ['web'],
        ],
        public readonly string $mode = 'full',
        ?PanelAccessPolicy $accessPolicy = null,
        array $channelGuards = [],
        array $publicOperations = [],
    ) {
        if (trim($prefix, '/') === '') {
            throw new PanelConfigurationException("Panel [{$id}] prefix cannot be empty.");
        }

        if (array_key_exists('access_policy', $authConfig)) {
            throw new PanelConfigurationException('Panel authConfig cannot contain access_policy metadata.');
        }

        if (array_key_exists('channel_guards', $authConfig)) {
            throw new PanelConfigurationException('Panel channel_guards must be declared at the panel top level.');
        }

        $this->accessPolicy = $accessPolicy ?? new GatePanelAccessPolicy;
        $this->channelGuards = $this->validateChannelGuards($channelGuards);
        $this->publicOperations = $this->validatePublicOperations($publicOperations);
    }

    public static function fromConfig(string $id, array $config): self
    {
        return (new PanelFactory)->fromConfig($id, $config);
    }

    public static function fromLegacyConfig(array $config): self
    {
        return (new PanelFactory)->fromLegacyConfig($config);
    }

    public function hasResource(Resource $resource): bool
    {
        return $this->resources === ['*'] || in_array($resource::class, $this->resources, true);
    }

    public function authEnabled(): bool
    {
        return $this->authConfig['enabled'] ?? true;
    }

    public function authRegistrationEnabled(): bool
    {
        return $this->authEnabled() && ($this->authConfig['registration'] ?? config('fastpanel.auth.registration', false)) === true;
    }

    public function authGuards(): array
    {
        return $this->authConfig['guards'] ?? ['web'];
    }

    /** @return list<string> */
    public function authGuardsFor(AccessChannel $channel): array
    {
        if (! array_key_exists($channel->value, $this->channelGuards)) {
            throw new PanelConfigurationException("Panel [{$this->id}] requires an explicit channel guard policy for [{$channel->value}].");
        }

        return $this->channelGuards[$channel->value];
    }

    /** @return array<string, list<string>> */
    public function channelGuards(): array
    {
        return $this->channelGuards;
    }

    public function accessPolicy(): PanelAccessPolicy
    {
        return $this->accessPolicy;
    }

    /** @return list<string> */
    public function publicOperations(): array
    {
        return $this->publicOperations;
    }

    public function allowsPublicOperation(PanelOperation|string $operation): bool
    {
        $key = $operation instanceof PanelOperation
            ? $operation->canonicalKey()
            : $operation;

        return in_array($key, $this->publicOperations, true);
    }

    public function isHeadless(): bool
    {
        return $this->mode === 'headless';
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'prefix' => $this->prefix,
            'branding' => $this->branding,
            'mode' => $this->mode,
            'auth' => $this->authConfig,
            'navigation' => [],
        ];
    }

    /**
     * @param  array<mixed>  $configured
     * @return array<string, list<string>>
     */
    private function validateChannelGuards(array $configured): array
    {
        $knownChannels = array_column(AccessChannel::cases(), 'value');
        $validated = [];

        foreach ($configured as $channel => $guards) {
            if (! is_string($channel) || ! in_array($channel, $knownChannels, true)) {
                throw new PanelConfigurationException('Panel channel_guards contains an unknown channel.');
            }

            if (! is_array($guards) || ! array_is_list($guards)) {
                throw new PanelConfigurationException("Panel channel guard policy [{$channel}] must be a list.");
            }

            $unique = [];
            foreach ($guards as $guard) {
                if (! is_string($guard) || $guard === '') {
                    throw new PanelConfigurationException("Panel channel guard policy [{$channel}] contains an invalid guard name.");
                }

                if (isset($unique[$guard])) {
                    throw new PanelConfigurationException("Panel channel guard policy [{$channel}] contains duplicate guard [{$guard}].");
                }

                $unique[$guard] = true;
            }

            $validated[$channel] = $guards;
        }

        return $validated;
    }

    /**
     * @param  array<mixed>  $configured
     * @return list<string>
     */
    private function validatePublicOperations(array $configured): array
    {
        if (! array_is_list($configured)) {
            throw new PanelConfigurationException("Panel [{$this->id}] public operations must be a list.");
        }

        $unique = [];

        foreach ($configured as $operation) {
            if (! is_string($operation) || $operation === '' || str_contains($operation, '*')) {
                throw new PanelConfigurationException("Panel [{$this->id}] public operation selection is invalid.");
            }

            try {
                PanelOperation::assertCanonicalKey($operation);
            } catch (\InvalidArgumentException) {
                throw new PanelConfigurationException("Panel [{$this->id}] public operation selection is invalid.");
            }

            if (isset($unique[$operation])) {
                throw new PanelConfigurationException("Panel [{$this->id}] public operation [{$operation}] is duplicated.");
            }

            $unique[$operation] = true;
        }

        return $configured;
    }
}
