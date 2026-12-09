<?php

use App\Console\Commands\GrabEPGData;
use Illuminate\Support\Facades\Schedule;

Schedule::command("app:grab-epg")->everyTwoHours();
Schedule::command("storage:clean-old uploads guide")->weekly();
Schedule::command('chat:prune')->hourly();
