<li @if (Route::currentRouteName() === 'quickmailboxsync.show') class="active" @endif>
    <a href="{{ parse_url(route('quickmailboxsync.show', ['mailbox_id' => $mailbox->id]), PHP_URL_PATH) }}">
        <i class="glyphicon glyphicon-refresh" aria-hidden="true"></i> {{ __('Sync Mailbox') }}
    </a>
</li>
