<?php

declare(strict_types=1);

namespace Panelume\Access;

use InvalidArgumentException;
use Panelume\Panel\Panel;
use ValueError;

final readonly class PanelRouteMetadata
{
    public const ACTION_KEY = '_fastpanel_access';

    public const ENTRY_ACTION_KEY = '_fastpanel_authentication_entry';

    private const MEMBERS = ['owned', 'panel_id', 'channel', 'operation'];

    public function __construct(
        public string $panelId,
        public AccessChannel $channel,
        public PanelOperation $operation,
    ) {
        if ($panelId === '') {
            throw new InvalidArgumentException('Panel route metadata requires a panel ID.');
        }
    }

    public static function forPanel(
        Panel $panel,
        AccessChannel $channel,
        PanelOperation $operation,
    ): self {
        return new self($panel->id, $channel, $operation);
    }

    public static function hydrate(mixed $metadata, PanelOperationRegistry $operations): self
    {
        if (! is_array($metadata)
            || count($metadata) !== count(self::MEMBERS)
            || array_diff(self::MEMBERS, array_keys($metadata)) !== []
            || $metadata['owned'] !== true
            || ! is_string($metadata['panel_id'])
            || ! is_string($metadata['channel'])
            || ! is_string($metadata['operation'])) {
            throw new InvalidArgumentException('Invalid Panelume route access metadata.');
        }

        try {
            $channel = AccessChannel::from($metadata['channel']);
        } catch (ValueError $exception) {
            throw new InvalidArgumentException('Invalid Panelume route access channel.', previous: $exception);
        }

        return new self(
            $metadata['panel_id'],
            $channel,
            $operations->resolve($metadata['operation']),
        );
    }

    /**
     * @return array{owned: true, panel_id: string, channel: string, operation: string}
     */
    public function toScalar(): array
    {
        return [
            'owned' => true,
            'panel_id' => $this->panelId,
            'channel' => $this->channel->value,
            'operation' => $this->operation->canonicalKey(),
        ];
    }
}
