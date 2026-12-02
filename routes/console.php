<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('recurring:run')->hourly();
Schedule::command('activity:prune')->daily();
Schedule::command('capture:expire-drafts')->hourly();
Schedule::command('attachments:prune')->daily();
Schedule::command('inbound-messages:prune')->daily();
