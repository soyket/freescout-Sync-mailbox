<?php

namespace Modules\QuickMailboxSync\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mailbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Modules\QuickMailboxSync\Support\SyncRequests;

class MailboxSyncController extends Controller
{
    public function show($mailboxId, SyncRequests $requests)
    {
        $mailbox = $this->authorizedMailbox($mailboxId);
        $ready = Schema::hasTable(SyncRequests::TABLE);
        $sync = $ready ? $requests->status((int) $mailbox->getKey()) : null;

        return view('quickmailboxsync::status', [
            'mailbox' => $mailbox,
            'ready' => $ready,
            'sync' => $sync,
            'message' => session('quickmailboxsync_message') ?? ($sync ? $this->statusMessage($sync->status) : null),
        ]);
    }

    public function syncNow(Request $request, $mailboxId, SyncRequests $requests)
    {
        $mailbox = $this->authorizedMailbox($mailboxId);
        abort_unless(Schema::hasTable(SyncRequests::TABLE), 503, 'The module database migration is pending.');
        $lock = $requests->syncNow($mailbox);
        $result = $requests->status((int) $mailbox->getKey());
        $message = $lock === null && $result && $result->status === 'queued'
            ? __('Queued. FreeScout could not open its sync lock. Check that PHP can access storage/app and supports flock.')
            : $this->statusMessage($result ? $result->status : null);

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        $path = parse_url(route('quickmailboxsync.show', ['mailbox_id' => $mailbox->getKey()]), PHP_URL_PATH);

        return redirect()->away($path, 303)
            ->with('quickmailboxsync_message', $message);
    }

    private function statusMessage(?string $status): string
    {
        $messages = [
            'queued' => __('Queued. The fetcher is busy. Try again or wait for the scheduler.'),
            'running' => __('Fetching mail for this mailbox.'),
            'completed' => __('Mailbox checked. Check your FreeScout inbox for any new messages.'),
            'failed' => __('The fetch reported an error. Check the FreeScout app and email fetching logs.'),
            'interrupted' => __('The previous fetch was interrupted. You can request another sync.'),
            'unavailable' => __('This mailbox was unavailable when the fetch started.'),
            'skipped' => __('FreeScout skipped this mailbox before connecting to IMAP.'),
        ];

        return $messages[$status] ?? __('FreeScout did not record a result. Check the application log.');
    }

    private function authorizedMailbox($mailboxId): Mailbox
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin(), 403);

        $mailbox = Mailbox::findOrFail($mailboxId);
        abort_unless(SyncRequests::canFetch($mailbox), 404);

        return $mailbox;
    }
}
