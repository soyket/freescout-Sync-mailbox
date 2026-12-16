# Changelog

## 1.1.3

- Submit sync requests on the page's current origin so HTTPS installations keep using HTTPS, including subdirectory installations.

## 1.1.2

- Give the sync page its own URL so FreeScout's inbox route does not intercept it.

## 1.1.1

- Show progress and request errors. Distinguish mailboxes skipped by the native fetcher from completed checks.

## 1.1.0

- Start a mailbox check immediately when the fetcher is free, with the scheduler as a fallback.

## 1.0.0

- Add an administrator-only IMAP mailbox sync queue and status page.
