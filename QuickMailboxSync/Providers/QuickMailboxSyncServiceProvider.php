<?php

namespace Modules\QuickMailboxSync\Providers;

use Eventy;
use Illuminate\Console\Scheduling\CacheMutex;
use Illuminate\Console\Scheduling\Mutex;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\QuickMailboxSync\Http\Controllers\MailboxSyncController;
use Modules\QuickMailboxSync\Support\FetchLock;
use Modules\QuickMailboxSync\Support\ScheduledFetchMutex;
use Modules\QuickMailboxSync\Support\SyncRequests;

class QuickMailboxSyncServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $root = dirname(__DIR__);
        $this->loadViewsFrom($root.'/Resources/views', 'quickmailboxsync');
        $this->loadMigrationsFrom($root.'/Database/Migrations');

        if (!$this->app->routesAreCached()) {
            Route::group([
                'prefix' => \Helper::getSubdirectory(),
                'middleware' => ['web', 'auth'],
            ], function () {
                // FreeScout matches GET /mailbox/{id}/{folder_id} to its inbox.
                Route::get('quick-mailbox-sync/{mailbox_id}', MailboxSyncController::class.'@show')
                    ->where('mailbox_id', '[1-9][0-9]*')->name('quickmailboxsync.show');
                Route::post('quick-mailbox-sync/{mailbox_id}', MailboxSyncController::class.'@syncNow')
                    ->where('mailbox_id', '[1-9][0-9]*')->name('quickmailboxsync.enqueue');
            });
        }

        Eventy::addAction('mailboxes.settings.menu', function ($mailbox) {
            $user = auth()->user();
            if ($user && $user->isAdmin() && SyncRequests::canFetch($mailbox)) {
                echo view('quickmailboxsync::menu', ['mailbox' => $mailbox])->render();
            }
        }, 30);

        Eventy::addFilter('schedule', [$this, 'scheduleSync'], 30);
    }

    public function scheduleSync($schedule)
    {
        foreach ($schedule->events() as $event) {
            if (strpos($event->command ?? '', 'freescout:fetch-emails ') === false) {
                continue;
            }

            $lock = FetchLock::forMailboxFetch();
            $mutexType = $this->app->bound(Mutex::class) ? Mutex::class : CacheMutex::class;
            $event->preventOverlapsUsing(new ScheduledFetchMutex($this->app->make($mutexType), $lock));
            $schedule->call(function () {
                $this->app->make(SyncRequests::class)->runPending();
            })->name('quickmailboxsync:process')->everyMinute();

            break;
        }

        return $schedule;
    }
}
