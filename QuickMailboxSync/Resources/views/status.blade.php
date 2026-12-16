@extends('layouts.app')

@section('title_full', __('Sync Mailbox').' - '.$mailbox->name)

@section('sidebar')
    @include('partials/sidebar_menu_toggle')
    @include('mailboxes/sidebar_menu')
@endsection

@section('content')
    <div class="section-heading">{{ __('Sync Mailbox') }} · {{ $mailbox->name }}</div>

    @if (!$ready)
        <div class="alert alert-warning">
            {{ __('The module database migration is pending. Run Migrate DB under Manage → System → Tools.') }}
        </div>
    @else
        <div id="quickmailboxsync-status" class="alert alert-info" role="status"
            data-waiting="{{ __('Checking mailbox…') }}"
            data-error="{{ __('FreeScout could not return a sync result.') }}"
            @if (!$message) hidden @endif>
            {{ $message }}
        </div>

        @if ($sync && in_array($sync->status, ['queued', 'running'], true))
            <a class="btn btn-default" href="{{ parse_url(route('quickmailboxsync.show', ['mailbox_id' => $mailbox->id]), PHP_URL_PATH) }}">
                {{ __('Refresh Status') }}
            </a>
        @endif
        @if (!$sync || $sync->status !== 'running')
            <form id="quickmailboxsync-form" method="post">
                {{ csrf_field() }}
                <button class="btn btn-primary" type="submit">
                    {{ $sync && $sync->status === 'queued' ? __('Try Now') : __('Sync Now') }}
                </button>
                <p class="help-block">{{ __('The page may take a moment while FreeScout checks this mailbox.') }}</p>
            </form>
        @endif
    @endif
@endsection

@section('javascript')
    (function () {
        var form = document.getElementById('quickmailboxsync-form');
        if (!form || !window.fetch) {
            return;
        }

        var status = document.getElementById('quickmailboxsync-status');
        var button = form.querySelector('button[type="submit"]');

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            button.disabled = true;
            status.hidden = false;
            status.textContent = status.dataset.waiting;

            window.fetch(window.location.href, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                body: new FormData(form)
            }).then(function (response) {
                if (!response.ok || response.redirected) {
                    throw new Error(response.redirected ? 'redirect' : 'HTTP ' + response.status);
                }

                return response.json();
            }).then(function (result) {
                status.textContent = result.message || status.dataset.error;
            }).catch(function (error) {
                status.textContent = status.dataset.error + ' (' + error.message + ')';
            }).then(function () {
                button.disabled = false;
            });
        });
    }());
@endsection
