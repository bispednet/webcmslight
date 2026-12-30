<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\Telephony\Devices;
use App\Services\Telephony\Guides;
use App\Services\Telephony\Operators;
use App\Services\Telephony\Offers;
use App\Support\I18n;

final class TelephonyController extends Controller
{
    public function index(?string $slug=null): void
    {
        $locale=I18n::currentLocale();
        $operators=array_map(static fn(array $operator): array=>['name'=>$operator['name']],Operators::all());
        if ($slug!==null && !isset($operators[$slug])) {
            http_response_code(404);
            require BASE_PATH.'/public/errors/404.php';
            return;
        }
        $db=Database::connection();
        $guide=$slug!==null?Guides::for($slug,$locale):null;
        $offers=(new Offers($db))->current($locale,$slug);
        $devices=$slug===null?(new Devices($db))->selection():[];
        $this->view('public/telephony',compact('slug','locale','operators','guide','offers','devices'));
    }
}
