<?php

namespace App\Commands;

use App\Models\Address;
use App\Models\Cadastre;
use App\Models\Email;
use App\Models\Entity;
use App\Models\PhoneNumber;
use App\Models\SearchCode;
use App\Services\SearchCodesService;
use Goutte\Client;
use LaravelZero\Framework\Commands\Command;
use Carbon\Carbon;
use Carbon\CarbonInterval;
use Symfony\Component\HttpClient\HttpClient;

class ScrapeStatusCommand extends Command
{
    protected $signature = 'scrape:status';

    protected $description = 'Show status of the scrape';

    const TIME_PER_REQUEST_SECONDS = 1;

    public function handle(SearchCodesService $searchCodesService): void
    {
        $recordedSearchCodes = SearchCode::pluck('code')->toArray();
        if (empty($recordedSearchCodes)) {
            $this->warn("No scraping have been started.");
            return;
        }

        $downloadedPages = SearchCode::selectRaw('SUM(downloaded_pages) AS downloaded_pages')->value('downloaded_pages');
        $remainingPages = SearchCode::selectRaw('SUM(total_pages - downloaded_pages) AS remaining_pages')->value('remaining_pages');
        $averagePagesPerCode = SearchCode::avg('total_pages');
        $allSearchCodes = $searchCodesService->getAllCodes();
        $notRecordedCodes = array_diff($allSearchCodes, $recordedSearchCodes);
        $remainingPages += count($notRecordedCodes) * $averagePagesPerCode;
        $secondsPerRequest = config('mezabaze.wait_seconds') + self::TIME_PER_REQUEST_SECONDS;
        $estimatedSeconds = $remainingPages * $secondsPerRequest;
        $totalPages = $downloadedPages + $remainingPages;

        if (!$remainingPages) {
            $this->info("Scraping is complete. All pages have been downloaded.");
            return;
        }

        $this->info(number_format($downloadedPages) . ' (' . floor($downloadedPages / $totalPages * 100) . '%) pages out of ~' . number_format($totalPages) . ' scraped');
        $this->info(CarbonInterval::seconds($estimatedSeconds)->cascade()->forHumans(['parts' => 2]) . ' estimated to complete at ' . $secondsPerRequest . ' seconds per request');

        $this->info('Memory limit: ' . ini_get('memory_limit'));
    }
}
