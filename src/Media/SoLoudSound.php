<?php

namespace Jovian\Media\SoLoud\Media;

use SoLoud\Wav;
use SoLoud\WavStream;
use Surface\Contracts\Media\Sound;
use Surface\Contracts\Media\Voice;

class SoLoudSound implements Sound
{
    private readonly float $duration;

    /**
     * @param Wav|WavStream|null $source null once it was let go
     */
    public function __construct(
        private readonly SoLoudEngine $engine,
        private Wav|WavStream|null $source,
    ) {
        $this->duration = $source->getLength();
    }

    public function play(float $volume = 1.0, bool $loop = false): ?Voice
    {
        return $this->source ? $this->engine->voice($this, $this->source, $volume, $loop) : null;
    }

    public function duration(): ?float
    {
        return $this->duration;
    }

    public function release(): void
    {
        $this->engine->stopVoices($this);
        $this->source = null;
    }
}
