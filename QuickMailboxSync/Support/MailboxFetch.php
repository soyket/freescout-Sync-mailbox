<?php

namespace Modules\QuickMailboxSync\Support;

use App\Console\Commands\FetchEmails;

class MailboxFetch extends FetchEmails
{
    private $reportedError = false;
    private $attempted = false;

    public function fetch($mailbox)
    {
        $this->attempted = true;

        return parent::fetch($mailbox);
    }

    public function error($string, $verbosity = null)
    {
        $this->reportedError = true;
        parent::error($string, $verbosity);
    }

    public function reportedError(): bool
    {
        return $this->reportedError;
    }

    public function attempted(): bool
    {
        return $this->attempted;
    }
}
