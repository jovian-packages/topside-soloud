<?php

namespace Jovian\Media\SoLoud\Media;

use SoLoud\Wav;
use SoLoud\Soloud;
use SoLoud\WavStream;
use SoLoud\AudioSource;
use Surface\Contracts\Media\Sound;
use Surface\Contracts\Media\PlaysSounds;

/**
 * Sounds mixed and played by SoLoud, on a thread of its own.
 */
class SoLoudEngine implements PlaysSounds
{
    /** Opened with the first sound. */
    private ?Soloud $engine = null;

    private float $volume = 1.0;

    /** @var list<SoLoudVoice> the voices that have not ended */
    private array $voices = [];

    public function load(string $file, bool $stream = false): ?Sound
    {
        $results = null;

        if ($this->open()) {
            $source = $stream ? new WavStream() : new Wav();

            if ($source->load($file) === 0) {
                $results = new SoLoudSound($this, $source);
            }
        }

        return $results;
    }

    public function setVolume(float $volume): void
    {
        $this->volume = $volume;
        $this->engine?->setGlobalVolume($volume);
    }

    public function turn(): void
    {
        $this->voices = array_values(array_filter($this->voices, fn(SoLoudVoice $voice) => !$voice->ended()));
    }

    public function playing(): bool
    {
        return array_any($this->voices, fn(SoLoudVoice $voice) => $voice->playing());
    }

    public function release(): void
    {
        foreach ($this->voices as $voice) {
            $voice->stop();
        }

        $this->voices = [];
        $this->engine?->deinit();
        $this->engine = null;
    }

    /**
     * A new voice of a sound. It is made paused, so that it cannot end before it is set up.
     */
    public function voice(SoLoudSound $sound, AudioSource $source, float $volume, bool $loop): ?SoLoudVoice
    {
        $results = null;

        // play() would turn a centered sound down to place it between the speakers; this one does not.
        $handle = $this->engine?->playBackground($source, $volume, true);

        // With no voice free SoLoud answers an error code, which is no voice's handle.
        if (!is_null($handle) && $this->engine->isValidVoiceHandle($handle)) {
            // SoLoud holds a voice still while it is too quiet to hear, and then it would never end.
            $this->engine->setInaudibleBehavior($handle, true, false);
            $this->engine->setLooping($handle, $loop);
            $this->engine->setPause($handle, false);
            $this->voices[] = $results = new SoLoudVoice($sound, $this->engine, $handle);
        }

        return $results;
    }

    /**
     * Stops the voices of a sound that is let go.
     */
    public function stopVoices(SoLoudSound $sound): void
    {
        foreach ($this->voices as $voice) {
            if ($voice->sound === $sound) {
                $voice->stop();
            }
        }
    }

    /**
     * Opens the system's sound device, once.
     */
    private function open(): bool
    {
        if (is_null($this->engine)) {
            $engine = new Soloud();

            if ($engine->init() === 0) {
                $this->engine = $engine;
                $engine->setGlobalVolume($this->volume);
            }
        }

        return !is_null($this->engine);
    }
}
