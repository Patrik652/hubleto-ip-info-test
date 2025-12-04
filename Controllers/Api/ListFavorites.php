<?php

namespace Hubleto\App\Custom\IpInfoTest\Controllers\Api;

use Hubleto\App\Custom\IpInfoTest\Models\IpInfo;

class ListFavorites extends \Hubleto\Erp\Controllers\ApiController
{
  /**
   * List all IP info favorites
   *
   * @return array JSON response with list of favorites
   */
  public function renderJson(): array
  {
    try {
      /** @var IpInfo */
      $mIpInfo = $this->getModel(IpInfo::class);

      // Optional: Filter by favorite status
      $onlyFavorites = $this->router()->urlParamAsInteger('onlyFavorites');

      $query = $mIpInfo->record;

      if ($onlyFavorites > 0) {
        $query = $query->where('is_favorite', 1);
      }

      // Get all records (already ordered by date_created DESC in RecordManager)
      $favorites = $query->get()->toArray();

      return [
        'status' => 'success',
        'data' => $favorites,
        'count' => count($favorites),
      ];

    } catch (\Exception $e) {
      return [
        'status' => 'error',
        'message' => 'Failed to fetch favorites: ' . $e->getMessage()
      ];
    }
  }
}
