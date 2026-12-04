<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('instaweb:ping', function () {
    $this->info('InstaWeb is alive.');
})->purpose('Sanity check');
