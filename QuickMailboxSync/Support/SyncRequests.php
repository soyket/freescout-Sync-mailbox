<?php

namespace Modules\QuickMailboxSync\Support;

use App\Mailbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

class SyncRequests
{
    public const TABLE = 'quickmailboxsync_requests';

    public static function canFetch(Mailbox $mailbox): bool
    {
        return (int) $mailbox->in_protocol === Mailbox::IN_PROTOCOL_IMAP
            && $mailbox->isActive() && $mailbox->isInActive();
    }

    public function status(int $mailboxId)
    {
        return DB::table(self::TABLE)->where('mailbox_id', $mailboxId)->first();
    }

    public function syncNow(Mailbox $mailbox): ?bool
    {
        $this->enqueue($mailbox);
        return $this->runPending((int) $mailbox->getKey());
    }

    private function enqueue(Mailbox $mailbox): void
    {
        $mailboxId = (int) $mailbox->getKey();

        DB::transaction(function () use ($mailboxId) {
            $mailbox = Mailbox::where('id', $mailboxId)->lockForUpdate()->first();
            if (!$mailbox || !self::canFetch($mailbox)) {
                abort(409, 'This mailbox is no longer eligible for a sync.');
            }

            $query = DB::table(self::TABLE)->where('mailbox_id', $mailboxId);
            $request = $query->lockForUpdate()->first();
            if ($request && in_array($request->status, ['queued', 'running'], true)) {
                return;
            }

            $fields = ['status' => 'queued', 'requested_at' => now(), 'finished_at' => null];
            if ($request) {
                $query->update($fields);
            } else {
                DB::table(self::TABLE)->insert(['mailbox_id' => $mailboxId] + $fields);
            }
        }, 3);
    }

    public function runPending(?int $mailboxId = null): ?bool
    {
        $lock = FetchLock::forMailboxFetch();
        $acquired = $lock->acquire();
        if ($acquired !== true) {
            return $acquired;
        }

        try {
            if (Schema::hasTable(self::TABLE)) {
                $this->runNext($mailboxId);
            }
        } catch (\Throwable $exception) {
            \Log::error('Quick Mailbox Sync could not process its queue.', ['exception' => $exception]);
        } finally {
            $lock->release();
        }

        return true;
    }

    private function runNext(?int $mailboxId): void
    {
        // Any running request left by an earlier process was interrupted.
        DB::table(self::TABLE)->where('status', 'running')->update([
            'status' => 'interrupted',
            'finished_at' => now(),
        ]);

        $pending = DB::table(self::TABLE)->where('status', 'queued');
        if ($mailboxId !== null) {
            $pending->where('mailbox_id', $mailboxId);
        }
        $request = $pending->orderBy('requested_at')->orderBy('mailbox_id')->first();
        if (!$request) {
            return;
        }

        $query = DB::table(self::TABLE)->where('mailbox_id', $request->mailbox_id);
        $query->update(['status' => 'running']);

        $status = 'failed';
        try {
            $mailbox = Mailbox::find($request->mailbox_id);
            if (!$mailbox || !self::canFetch($mailbox)) {
                $status = 'unavailable';
            } else {
                $fetch = new MailboxFetch();
                $fetch->setLaravel(app());
                $exit = $fetch->run(new ArrayInput([
                    '--mailboxes' => (string) $mailbox->getKey(),
                    '--unseen' => (string) (int) config('app.fetch_unseen', 1),
                ]), new NullOutput());
                if ($exit === 0 && !$fetch->reportedError()) {
                    $status = $fetch->attempted() ? 'completed' : 'skipped';
                }
            }
        } catch (\Throwable $exception) {
            \Log::error('Quick Mailbox Sync failed for mailbox '.$request->mailbox_id, [
                'exception' => $exception,
            ]);
        } finally {
            $query->update(['status' => $status, 'finished_at' => now()]);
        }
    }
}
