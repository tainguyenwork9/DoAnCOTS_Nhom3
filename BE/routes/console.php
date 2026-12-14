<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('vds:giai-phong-giu-cho')->everyMinute()->withoutOverlapping();
Schedule::command('vds:gia-lap-gps')->everyMinute()->withoutOverlapping();
