<?php

namespace App\Http\Controllers\Voyager;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LimitIterator;
use SplFileObject;
use TCG\Voyager\Facades\Voyager;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use App\Models\Sites;

class LoggingController extends VoyagerBaseController
{
    private $columns = [
        'donorUsersURL' => '%s user\'s URL',
        'donorUsersStatus' => '%s user\'s status',
        'donorVideoURL' => '%s video URL',
        'donorVideoStatus' => '%s video status',
        'ourVideoURL' => '%s video URL',
    ];

    private $pageSteps = [
        25 => 25,
        50 => 50,
        100 => 100,
    ];

    private $userCodes = [
        0 => 'Not verified. Skipped.',
        1 => 'Verified. Processing.',
    ];

    private $parsingCodes = [
        0 => 'Retrieved successfully.',
        1 => 'Some lists or fragments were retrieved with errors. Skipped.',
        2 => 'Original video preview was retrieved with errors. Skipped.',
        3 => 'No .m3u8 URLs were found in webpage. Possibly IP is banned. Skipped.',
        4 => 'This video was retrived earlier.',
        5 => 'Error retrieving webpage. Skipped.',
    ];

    //***************************************
    //               ____
    //              |  _ \
    //              | |_) |
    //              |  _ <
    //              | |_) |
    //              |____/
    //
    //      Browse our Data Type (B)READ
    //
    //****************************************

    public function index(Request $request)
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole(['admin', 'superadmin']))
            return redirect('/');

        $minDate = date('Y-m-d', strtotime('-1 week'));
        $logFiles = Storage::disk(config('voyager.storage.disk'))->allFiles('logs');
        $logsToDelete = [];

        foreach ($logFiles as $logFile) {
            $logFileName = pathinfo($logFile, PATHINFO_FILENAME);

            if ($logFileName < $minDate)
                $logsToDelete[] = $logFile;
        }

        if (!empty($logsToDelete))
            Storage::disk(config('voyager.storage.disk'))->delete($logsToDelete);

        $sites = Sites::pluck('url', 'id')->toArray();

        foreach ($sites as $key => $site) {
            $sites[$key] = [
                'log_folder' => str_replace('www.', '',  preg_replace('/\.[^\.]+$/i', '', parse_url($site, PHP_URL_HOST))),
                'url' => $site
            ];

        }

        $site_id = 0;

        if ($request->has('site_id'))
            $site_id = $request->site_id;
        
        $page = 1;

        if ($request->has('page'))
            $page = $request->page;
        
        $perPage = 25;

        if ($request->has('per_page'))
            $perPage = $request->per_page;

        $pageSteps = $this->pageSteps;

        $logData = $columns = $yesterday = $tomorrow = [];

        $total = $min = $max = 0;

        $logDate = date('Y-m-d');

        if ($site_id && $request->has('log_date')) {
            if (Storage::disk(config('voyager.storage.disk'))->exists('logs/' . $sites[$site_id]['log_folder'] . DIRECTORY_SEPARATOR . $request->log_date . '.csv')) {
                $file = new SplFileObject(Storage::disk(config('voyager.storage.disk'))->path('logs/' . $sites[$site_id]['log_folder'] . DIRECTORY_SEPARATOR . $request->log_date . '.csv'));
                $fileIterator = new LimitIterator($file, (($page - 1) * $perPage), $perPage);
                foreach($fileIterator as $line) {
                    $tempString = str_getcsv($line, '^');

                    if (array_key_exists($tempString[1], $this->userCodes))
                        $tempString[1] = $this->userCodes[$tempString[1]];

                    if (array_key_exists($tempString[3], $this->parsingCodes))
                        $tempString[3] = $this->parsingCodes[$tempString[3]];

                    $logData[] = $tempString;
                }
            }

            $columns = $this->columns;

            foreach ($columns as $column => $title) {
                switch ($column) {
                    case 'ourVideoURL':
                        $columns[$column] = sprintf($title, env('APP_NAME'));
                        break;
                    default:
                        $columns[$column] = sprintf($title, mb_strtoupper($sites[$site_id]['log_folder'], 'UTF-8'));
                        break;
                }
            }

            if (Storage::disk(config('voyager.storage.disk'))->exists('logs/' . $sites[$site_id]['log_folder'] . DIRECTORY_SEPARATOR . $request->log_date . '.csv')) {
                $handleFile = fopen(Storage::disk(config('voyager.storage.disk'))->path('logs/' . $sites[$site_id]['log_folder'] . DIRECTORY_SEPARATOR . $request->log_date . '.csv'), "r");

                while (!feof($handleFile)) {
                    $line = fgets($handleFile, 4096);
                    $total += substr_count($line, PHP_EOL);
                }

                fclose($handleFile);
            }

            $min = (($page - 1) * $perPage) + 1;
            $max = min($page * $perPage, $total);

            $logDate = $request->log_date;
        }

        $logDateArr = explode('-', $logDate);
        $logDateTimestamp = mktime(0, 0, 0, $logDateArr[1]  , $logDateArr[2], $logDateArr[0]);

        if ($site_id && $logDate > $minDate) {
            $yesterday['log_date'] = date('Y-m-d', $logDateTimestamp - 86400);
            
            $yesterdayTotal = 0;

            if (Storage::disk(config('voyager.storage.disk'))->exists('logs/' . $sites[$site_id]['log_folder'] . DIRECTORY_SEPARATOR . $yesterday['log_date'] . '.csv')) {
                $yesterdayHandleFile = fopen(Storage::disk(config('voyager.storage.disk'))->path('logs/' . $sites[$site_id]['log_folder'] . DIRECTORY_SEPARATOR . $yesterday['log_date'] . '.csv'), "r");

                while (!feof($yesterdayHandleFile)) {
                    $yesterdayLine = fgets($yesterdayHandleFile, 4096);
                    $yesterdayTotal += substr_count($yesterdayLine, PHP_EOL);
                }
            }

            $yesterday['page'] = ceil($yesterdayTotal / $perPage);
        }

        if ($site_id && $logDate < date('Y-m-d')) {
            $tomorrow['log_date'] = date('Y-m-d', $logDateTimestamp + 86400);
        }

        $paginator = new LengthAwarePaginator($logData, $total, $perPage, $page, ['path' => route('voyager.logging.index')]);

        $view = 'vendor.voyager.logging';

        return Voyager::view($view, compact('sites', 'site_id', 'columns', 'logData', 'perPage', 'pageSteps', 'min', 'max', 'total', 'logDate', 'minDate', 'paginator', 'yesterday', 'tomorrow'));
    }
}

