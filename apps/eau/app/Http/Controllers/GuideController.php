<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\View\View;

class GuideController extends Controller
{
    public function show(): View
    {
        return view('guide.index');
    }
}
