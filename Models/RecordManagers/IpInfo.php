<?php

namespace Hubleto\App\Custom\IpInfoTest\Models\RecordManagers;

class IpInfo extends \Hubleto\Erp\RecordManager
{
  public $table = 'ip_info_favorites';

  /**
   * Prepare read query with custom ordering and filtering
   */
  public function prepareReadQuery(mixed $query = null, int $level = 0): mixed
  {
    $query = parent::prepareReadQuery($query, $level);

    // Order by most recent first
    $query = $query->orderBy('date_created', 'desc');

    // Optional: Filter by favorite status
    $hubleto = \Hubleto\Erp\Loader::getGlobalApp();
    if ($hubleto->router()->urlParamAsInteger("onlyFavorites") > 0) {
      $query = $query->where($this->table . '.is_favorite', 1);
    }

    return $query;
  }

  /**
   * Validation before creating new record
   */
  public function recordBeforeCreate(array $record): array
  {
    // Validate IP address format
    if (isset($record['ip_address'])) {
      if (!filter_var($record['ip_address'], FILTER_VALIDATE_IP)) {
        throw new \Exception('Invalid IP address format');
      }

      // Check for duplicates
      $existing = $this->where('ip_address', $record['ip_address'])->first();
      if ($existing) {
        throw new \Exception('IP address already exists in favorites');
      }
    }

    return parent::recordBeforeCreate($record);
  }

}
