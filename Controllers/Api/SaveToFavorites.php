<?php

namespace Hubleto\App\Custom\IpInfoTest\Controllers\Api;

use Hubleto\App\Custom\IpInfoTest\Models\IpInfo;

class SaveToFavorites extends \Hubleto\Erp\Controllers\ApiController
{
  /**
   * Save IP info to database favorites
   *
   * @return array JSON response
   */
  public function renderJson(): array
  {
    // Get data from POST request
    $dataJson = $this->router()->urlParam('data');

    if (empty($dataJson)) {
      return [
        'status' => 'error',
        'message' => 'No data provided'
      ];
    }

    try {
      // Parse JSON data
      $data = json_decode($dataJson, true);

      if (!$data) {
        return [
          'status' => 'error',
          'message' => 'Invalid JSON data'
        ];
      }

      // Validate required field
      if (empty($data['ip'])) {
        return [
          'status' => 'error',
          'message' => 'IP address is required'
        ];
      }

      /** @var IpInfo */
      $mIpInfo = $this->getModel(IpInfo::class);

      // Check if IP already exists
      $existing = $mIpInfo->record
        ->where('ip_address', $data['ip'])
        ->first();

      if ($existing) {
        return [
          'status' => 'error',
          'message' => 'IP address already exists in favorites',
          'existingId' => $existing->id
        ];
      }

      // Prepare record for database
      $record = [
        'ip_address' => $data['ip'],
        'country' => $data['country'] ?? null,
        'country_code' => $data['countryCode'] ?? null,
        'city' => $data['city'] ?? null,
        'region' => $data['region'] ?? null,
        'timezone' => $data['timezone'] ?? null,
        'latitude' => isset($data['lat']) ? (float)$data['lat'] : null,
        'longitude' => isset($data['lon']) ? (float)$data['lon'] : null,
        'isp' => $data['isp'] ?? null,
        'organization' => $data['org'] ?? null,
        'as_number' => $data['as'] ?? null,
        'raw_response' => json_encode($data),
        'is_favorite' => 1,
        'date_created' => date('Y-m-d H:i:s'),
      ];

      // Create new record
      $saved = $mIpInfo->record->recordCreate($record);

      return [
        'status' => 'success',
        'message' => 'IP info saved to favorites',
        'id' => $saved['id'],
        'data' => $saved
      ];

    } catch (\Exception $e) {
      return [
        'status' => 'error',
        'message' => 'Failed to save: ' . $e->getMessage()
      ];
    }
  }
}
