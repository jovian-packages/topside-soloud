<?php

namespace Jovian\Media\SoLoud\Providers;

use Surface\Media\SoundEngineManager;
use Voyager\NutsAndBolts\ServiceProvider;
use Jovian\Media\SoLoud\Media\SoLoudEngine;

class SoLoudServiceProvider extends ServiceProvider
{
    /**
     * Adds this library's sound engine to topside's manager, for config.media.sounds to name.
     */
    public function register(): void
    {
        $this->callAfterResolving(
            SoundEngineManager::class,
            fn(SoundEngineManager $engines) => $engines->extend('soloud', fn() => new SoLoudEngine()),
        );
    }
}
