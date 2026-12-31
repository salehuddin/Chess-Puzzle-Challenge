<?php

namespace App\Http\Controllers;

use App\Services\Settings;
use App\Support\Legal;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LegalController extends Controller
{
    public function show(Request $request, string $page): View
    {
        $public = Legal::isPublic($page);

        abort_unless($public || $request->user()?->isStaff(), 404);

        return view("legal.{$page}", [
            'page' => $page,
            'title' => Legal::PAGES[$page]['title'],
            'draft' => ! $public,
            'paymentsOpen' => Settings::paymentsOpen(),
        ]);
    }
}
