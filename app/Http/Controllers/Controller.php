<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Sites belong to the browser session that created them (no login needed for this scope). */
    protected function authorizeOwner(Request $request, Site $site): void
    {
        abort_unless(hash_equals($site->owner_token, (string) $request->session()->get('owner_token')), 404);
    }
}
