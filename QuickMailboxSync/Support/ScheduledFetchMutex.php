<?php

namespace Modules\QuickMailboxSync\Support;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Mutex;

class ScheduledFetchMutex implements Mutex
{
    private $nativeMutex;
    private $lock;

    public function __construct(Mutex $nativeMutex, FetchLock $lock)
    {
        $this->nativeMutex = $nativeMutex;
        $this->lock = $lock;
    }

    public function create(Event $event)
    {
        // Let standard mail fetches continue if the extra lock is unavailable.
        if ($this->lock->acquire() === false) {
            return false;
        }

        try {
            if ($this->nativeMutex->create($event)) {
                return true;
            }
        } catch (\Throwable $exception) {
            $this->lock->release();
            throw $exception;
        }

        $this->lock->release();

        return false;
    }

    public function exists(Event $event)
    {
        return $this->nativeMutex->exists($event);
    }

    public function forget(Event $event)
    {
        try {
            $this->nativeMutex->forget($event);
        } finally {
            $this->lock->release();
        }
    }
}
