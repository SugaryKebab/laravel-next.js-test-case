<?php

use Illuminate\Support\Facades\Schedule;

// Her gun saat 06:00'da kurlari ceker
Schedule::command('rates:fetch')->dailyAt('06:00');
