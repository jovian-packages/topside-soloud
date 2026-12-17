<?php

namespace Jovian\Media\SoLoud\Media;

use SoLoud\Soloud;
use Surface\Contracts\Media\Voice;

class SoLoudVoice implements Voice
{
    /**
     * @param Soloud|null $engine null once it was stopped
     * @param int $handle SoLoud's name for the voice, which is no longer valid once it has ended
     */
    public function __construct(
        public readonly SoLoudSound $sound,
        private ?Soloud $engine,
        private readonly int $handle,
    ) {}

    public function stop(): void
    {
        $this->engine?->stop($this->handle);
        $this->engine = null;
    }

    public function pause(): void
    {
        $this->engine?->setPause($this->handle, true);
    }

    public function resume(): void
    {
        $this->engine?->setPause($this->handle, false);
    }

    public function setVolume(float $volume): void
    {
        $this->engine?->setVolume($this->handle, $volume);
    }

    public function playing(): bool
    {
        return !$this->ended() && !$this->engine->getPause($this->handle);
    }

    public function ended(): bool
    {
        return !($this->engine?->isValidVoiceHandle($this->handle) ?? false);
    }
}
