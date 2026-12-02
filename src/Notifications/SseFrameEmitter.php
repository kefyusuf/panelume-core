<?php

declare(strict_types=1);

namespace Panelume\Notifications;

use Closure;

final class SseFrameEmitter
{
    private Closure $flush;

    public function __construct(?Closure $flush = null)
    {
        $this->flush = $flush ?? static function (): void {
            if (ob_get_level() > 0) {
                @ob_flush();
            }

            flush();
        };
    }

    public function emit(string $event, mixed $data): void
    {
        echo 'event: '.$event."\n";
        echo 'data: '.json_encode($data)."\n"."\n";
        ($this->flush)();
    }
}
