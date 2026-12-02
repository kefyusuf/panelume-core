<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Contracts\Foundation\Application;
use Panelume\Notifications\Buses\CacheEventBus;
use Panelume\Notifications\Buses\RedisPubSubBus;
use Panelume\Notifications\Contracts\EventBus as EventBusContract;
use Panelume\Notifications\SseEventBus;

class EventBusBindingRegistrar
{
    public function __construct(private Application $app) {}

    public function register(): void
    {
        $this->app->singleton(CacheEventBus::class, function () {
            return new CacheEventBus;
        });

        $this->app->singleton(RedisPubSubBus::class, function () {
            return new RedisPubSubBus;
        });

        $this->app->singleton(SseEventBus::class, function () {
            return new SseEventBus;
        });

        $this->app->bind(EventBusContract::class, SseEventBus::class);
    }
}
