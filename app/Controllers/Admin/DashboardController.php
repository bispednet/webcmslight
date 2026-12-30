<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Services\Auth\CmsAccess;
use App\Services\Operations\Dashboard;

final class DashboardController extends Controller
{
    public function index(): void
    {
        header('Cache-Control: no-store, private');
        if (!CmsAccess::allows('/admin/dashboard')) {
            http_response_code(403);
            return;
        }
        $this->view('admin/dashboard', [
            'title'=>'Riepilogo operativo',
            'dashboard'=>(new Dashboard(Database::connection()))->read(),
        ]);
    }
}
