<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Support\I18n;

final class EnergyController extends Controller
{
    public function index(): void
    {
        $this->view('public/energy',['locale'=>I18n::currentLocale()]);
    }
}
