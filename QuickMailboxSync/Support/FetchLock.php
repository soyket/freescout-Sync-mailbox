<?php

namespace Modules\QuickMailboxSync\Support;

class FetchLock
{
    private $path;
    private $handle;

    public function __construct(string $path)
    {
        $this->path = $path;
    }

    public static function forMailboxFetch(): self
    {
        return new self(storage_path('app/quickmailboxsync-fetch.lock'));
    }

    /**
     * Return true for an acquired lock, false when busy and null when unavailable.
     */
    public function acquire(): ?bool
    {
        if ($this->handle !== null) {
            return false;
        }

        if (!function_exists('flock')) {
            return null;
        }

        $handle = @fopen($this->path, 'r') ?: @fopen($this->path, 'c');
        if (!$handle) {
            return null;
        }

        if (!flock($handle, LOCK_EX | LOCK_NB, $wouldBlock)) {
            fclose($handle);
            return $wouldBlock ? false : null;
        }

        $this->handle = $handle;

        return true;
    }

    public function release(): void
    {
        if ($this->handle !== null) {
            fclose($this->handle);
            $this->handle = null;
        }
    }
}
