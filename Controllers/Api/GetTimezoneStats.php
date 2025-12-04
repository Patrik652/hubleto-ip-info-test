<?php

namespace Hubleto\App\Custom\IpInfoTest\Controllers\Api;

use Hubleto\App\Custom\IpInfoTest\Models\IpInfo;
use Illuminate\Support\Facades\DB;

class GetTimezoneStats extends \Hubleto\Erp\Controllers\ApiController
{
  /**
   * Get statistics grouped by timezone (Bonus #2)
   *
   * @return array JSON response with timezone statistics
   */
  public function renderJson(): array
  {
    try {
      /** @var IpInfo */
      $mIpInfo = $this->getModel(IpInfo::class);

      // Aggregate by timezone
      $stats = $mIpInfo->record
        ->select([
          'timezone',
          DB::raw('COUNT(*) as count'),
          DB::raw('GROUP_CONCAT(DISTINCT country SEPARATOR ", ") as countries'),
          DB::raw('GROUP_CONCAT(DISTINCT city SEPARATOR ", ") as cities'),
          DB::raw('MIN(date_created) as first_lookup'),
          DB::raw('MAX(date_created) as last_lookup'),
        ])
        ->whereNotNull('timezone')
        ->groupBy('timezone')
        ->orderBy('count', 'desc')
        ->get()
        ->toArray();

      // Calculate total count
      $totalCount = array_sum(array_column($stats, 'count'));

      // Add percentage to each timezone
      foreach ($stats as &$stat) {
        $stat['percentage'] = $totalCount > 0
          ? round(($stat['count'] / $totalCount) * 100, 2)
          : 0;
      }

      // Get top timezone
      $topTimezone = !empty($stats) ? $stats[0] : null;

      return [
        'status' => 'success',
        'stats' => $stats,
        'summary' => [
          'total_records' => $totalCount,
          'unique_timezones' => count($stats),
          'top_timezone' => $topTimezone ? [
            'timezone' => $topTimezone['timezone'],
            'count' => $topTimezone['count'],
            'percentage' => $topTimezone['percentage']
          ] : null,
        ]
      ];

    } catch (\Exception $e) {
      return [
        'status' => 'error',
        'message' => 'Failed to fetch timezone statistics: ' . $e->getMessage()
      ];
    }
  }
}
