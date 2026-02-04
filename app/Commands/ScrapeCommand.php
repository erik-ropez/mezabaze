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
use Symfony\Component\HttpClient\HttpClient;

class ScrapeCommand extends Command
{
    protected $signature = 'scrape';

    protected $description = 'Scrape the database';

    private Client $client;

    public function handle(SearchCodesService $searchCodesService): void
    {
        $this->client = new Client(HttpClient::create([
            'headers' => [
                'User-Agent' => config('mezabaze.user_agent'),
            ],
        ]));

        $this->login();

        do {
            $downloadedSearchCodes = SearchCode::whereRaw('downloaded_pages = total_pages')->pluck('code')->toArray();
            $allSearchCodes = $searchCodesService->getAllCodes();
            $remainingSearchCodes = array_diff($allSearchCodes, $downloadedSearchCodes);

            if (empty($remainingSearchCodes)) {
                $this->info("All search codes have been fully downloaded.");
                return;
            }

            $searchCode = $remainingSearchCodes[array_rand($remainingSearchCodes)];
            $this->info("Processing search code: $searchCode");

            $searchCode = SearchCode::firstOrNew(
                ['code' => $searchCode],
                ['downloaded_pages' => 0, 'total_pages' => 0]
            );

            if ($searchCode->downloaded_pages) {
                $crawler = $this->client->request('GET', $searchCode->next_page_url);
            } else {
                $crawler = $this->search($searchCode->code);
            }

            $data = $this->getDataFromPage($crawler);
            $this->storeData($data);

            $searchCode->total_pages = (int) $crawler->filter('.page-link:not(.next)')->last()->text();
            $searchCode->next_page_url = $crawler->filter('.page-link.next')->attr('href');
            $searchCode->downloaded_pages += 1;
            $searchCode->save();

            $this->info("Search code {$searchCode->code} updated: {$searchCode->downloaded_pages}/{$searchCode->total_pages} pages downloaded.");

            $this->info("Waiting for " . config('mezabaze.wait_seconds') . " seconds before next request...");
            sleep(config('mezabaze.wait_seconds'));
        } while (true);
    }

    private function login()
    {
        $this->info("Logging in");
        $crawler = $this->client->request('GET', config('mezabaze.url'));
        $form = $crawler->selectButton('Ienākt')->form();
        return $this->client->submit($form, ['username' => config('mezabaze.username'), 'password' => config('mezabaze.password')]);
    }

    private function search($ownerCode)
    {
        $this->info("Searching for owner code: $ownerCode");
        $crawler = $this->client->request('GET', config('mezabaze.url') . '/index.php?controller=search&method=index');
        $form = $crawler->selectButton('Meklēt')->form();
        return $this->client->submit($form, ['owner_code' => $ownerCode]);
    }

    private function getDataFromPage($crawler)
    {
        return $crawler->filter('#owners_table > tbody > tr:not([class])')->each(function ($node) {
            $person = [
                'name' => trim($node->children()->eq(1)->filter('.owner-name')->text()),
                'identifier' => trim($node->children()->eq(1)->filter('div')->text()),
                'phone_numbers' => array_filter(array_map('trim', explode(',', $node->children()->eq(2)->text()))),
                'emails' => array_filter(array_map('trim', explode(',', $node->children()->eq(3)->text()))),
                'addresses' => array_filter(
                    array_map(
                        fn ($x) => trim(strip_tags($x)),
                        explode('<br>', $node->children()->eq(4)->html())
                    )
                ),
            ];

            $person['cadastres'] = $node->children()->eq(5)->filter('tbody tr')->each (function ($node) {
                return array_map(
                    fn ($x) => trim($x) == '-' ? null : trim($x),
                    [
                        'name' => $node->children()->eq(0)->text(),
                        'identifier' => $node->children()->eq(1)->text(),
                        'inventory' => $node->children()->eq(2)->text(),
                    ]
                );
            });

            return $person;
        });
    }

    private function storeData($data)
    {
        foreach ($data as $entityData) {
            if (empty($entityData['identifier'])) {
                continue;
            }

            $entity = Entity::updateOrCreate(
                ['identifier' => $entityData['identifier']],
                ['name' => $entityData['name']]
            );

            $phoneNumberIdsAndTypes = array_map(
                function ($value) {
                    [$number, $type] = $this->parseDetail($value);
                    return [
                        PhoneNumber::firstOrCreate(['number' => $number])->id,
                        ['type' => $type],
                    ];
                },
                $entityData['phone_numbers']
            );
            $entity->phoneNumbers()->sync(array_combine(array_column($phoneNumberIdsAndTypes, 0), array_column($phoneNumberIdsAndTypes, 1)));

            $emailIdsAndTypes = array_map(
                function ($value) {
                    [$email, $type] = $this->parseDetail($value);
                    return [
                        Email::firstOrCreate(['email' => $email])->id,
                        ['type' => $type],
                    ];
                },
                $entityData['emails'] ?? []
            );
            $entity->emails()->sync(array_combine(array_column($emailIdsAndTypes, 0), array_column($emailIdsAndTypes, 1)));

            $addressIdsAndTypes = array_map(
                function ($value) {
                    [$address, $type] = $this->parseDetail($value);
                    return [
                        Address::firstOrCreate(['address' => $address])->id,
                        ['type' => $type],
                    ];
                },
                $entityData['addresses'] ?? []
            );
            $entity->addresses()->sync(array_combine(array_column($addressIdsAndTypes, 0), array_column($addressIdsAndTypes, 1)));

            $cadastres = array_map(
                function ($value) {
                    return
                        Cadastre::updateOrCreate(
                            ['identifier' => $value['identifier']],
                            ['name' => $value['name'], 'inventory_at' => $this->parseInventoryAt($value['inventory'])]
                        )->id;
                },
                $entityData['cadastres'] ?? []
            );
            $entity->cadastres()->sync($cadastres);
        }
    }

    private function parseDetail(string $value): ?array
    {
        if (preg_match('/^(.*?)\s*\(([^)]*)\)$/', $value, $matches) === 1) {
            $rawValue = trim($matches[1]);
            $type = trim($matches[2]);
            return [$rawValue, $type];
        }
        return [$value, ''];
    }

    private function parseInventoryAt(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('d.m.Y', $value)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function getAllSearchCodes(): array
    {
        $daysInMonth = [31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        $codes = [];

        foreach ($daysInMonth as $monthIndex => $days) {
            $month = $monthIndex + 1;
            for ($day = 1; $day <= $days; $day++) {
                $codes[] = sprintf('%02d%02d', $day, $month);
            }
        }

        return $codes;
    }
}
