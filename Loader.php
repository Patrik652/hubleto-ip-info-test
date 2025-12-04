<?php

namespace Hubleto\App\Custom\IpInfoTest;

class Loader extends \Hubleto\Framework\App
{

  /**
   * Inits the app: adds routes, settings, calendars, hooks, menu items, ...
   *
   * @return void
   *
   */
  public function init(): void
  {
    parent::init();

    $this->router()->get([
      // Main page routes
      '/^ip-info-test\/?$/' => Controllers\IpInfoTest::class,
      '/^ip-info-test\/add\/?$/' => ['controller' => Controllers\IpInfoTest::class, 'vars' => ['recordId' => -1]],
      '/^ip-info-test(\/(?<recordId>\d+))?\/?$/' => Controllers\IpInfoTest::class,

      // API routes
      '/^ip-info-test\/api\/get-ip-info\/?$/' => Controllers\Api\GetIpInfo::class,
      '/^ip-info-test\/api\/save-to-favorites\/?$/' => Controllers\Api\SaveToFavorites::class,
      '/^ip-info-test\/api\/list-favorites\/?$/' => Controllers\Api\ListFavorites::class,
      '/^ip-info-test\/api\/timezone-stats\/?$/' => Controllers\Api\GetTimezoneStats::class,
    ]);

    // Optional: Register settings if Settings app exists
    try {
      /** @var \Hubleto\App\Community\Settings\Loader $settingsApp */
      $settingsApp = $this->appManager()->getApp(\Hubleto\App\Community\Settings\Loader::class);
      $settingsApp->addSetting($this, [
        'title' => $this->translate('IP Info Test'),
        'icon' => 'fas fa-globe',
        'url' => 'ip-info-test'
      ]);
    } catch (\Exception $e) {
      // Settings app not available, skip
    }
  }

  /**
   * Install database tables
   *
   * @param int $round Installation round
   * @return void
   */
  public function installTables(int $round): void
  {
    if ($round == 1) {
      $mIpInfo = $this->getModel(Models\IpInfo::class);

      $mIpInfo->dropTableIfExists()->install();

      // Optional: Insert test data
      // $mIpInfo->record->recordCreate([
      //   'ip_address' => '8.8.8.8',
      //   'country' => 'United States',
      //   'country_code' => 'US',
      //   'city' => 'Mountain View',
      //   'timezone' => 'America/Los_Angeles',
      // ]);
    }
  }

  /**
   * Implements fulltext search functionality for IP info
   *
   * @param array $expressions List of expressions to be searched and glued with logical 'or'.
   *
   * @return array
   *
   */
  public function search(array $expressions): array
  {
    $mIpInfo = $this->getModel(Models\IpInfo::class);
    $qIpInfo = $mIpInfo->record->prepareReadQuery();

    foreach ($expressions as $e) {
      $qIpInfo = $qIpInfo->where(function($q) use ($e) {
        $q->orWhere('ip_info_favorites.ip_address', 'like', '%' . $e . '%');
        $q->orWhere('ip_info_favorites.country', 'like', '%' . $e . '%');
        $q->orWhere('ip_info_favorites.city', 'like', '%' . $e . '%');
      });
    }

    $ipInfos = $qIpInfo->get()->toArray();

    $results = [];

    foreach ($ipInfos as $ipInfo) {
      $results[] = [
        "id" => $ipInfo['id'],
        "label" => $ipInfo['ip_address'] . ' - ' . $ipInfo['country'],
        "url" => 'ip-info-test/' . $ipInfo['id'],
        "description" => $ipInfo['city'] . ', ' . $ipInfo['timezone'],
      ];
    }

    return $results;
  }

}
