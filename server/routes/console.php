<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('kolabriva:health', function () {
    $this->info('Kolabriva console is available.');
})->purpose('Check that the Kolabriva command environment is available');
