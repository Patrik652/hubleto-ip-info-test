<?php

namespace Hubleto\App\Custom\IpInfoTest\Controllers\Api;

class GetIpInfo extends \Hubleto\Erp\Controllers\ApiController
{
  /**
   * Fetch IP geolocation info from external API
   *
   * @return array JSON response
   */
  public function renderJson(): array
  {
    $ip = $this->router()->urlParam('ip');

    // Validate IP address
    if (empty($ip)) {
      return [
        'status' => 'error',
        'message' => 'IP address is required'
      ];
    }

    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
      return [
        'status' => 'error',
        'message' => 'Invalid IP address format'
      ];
    }

    try {
      // Call external API
      $apiUrl = "http://api.techniknews.net/ipgeo/{$ip}";

      // Set timeout context
      $context = stream_context_create([
        'http' => [
          'timeout' => 5,  // 5 seconds timeout
          'ignore_errors' => true
        ]
      ]);

      $response = @file_get_contents($apiUrl, false, $context);

      if ($response === false) {
        return [
          'status' => 'error',
          'message' => 'Failed to connect to IP lookup service'
        ];
      }

      $data = json_decode($response, true);

      if (!$data) {
        return [
          'status' => 'error',
          'message' => 'Invalid response from IP lookup service'
        ];
      }

      // Check if API returned error
      if (isset($data['error']) || isset($data['status']) && $data['status'] === 'fail') {
        return [
          'status' => 'error',
          'message' => $data['message'] ?? 'IP lookup failed'
        ];
      }

      // Normalize response (different APIs may have different field names)
      $normalizedData = [
        'ip' => $data['ip'] ?? $data['query'] ?? $ip,
        'country' => $data['country'] ?? $data['country_name'] ?? null,
        'countryCode' => $data['countryCode'] ?? $data['country_code'] ?? null,
        'city' => $data['city'] ?? null,
        'region' => $data['region'] ?? $data['regionName'] ?? null,
        'timezone' => $data['timezone'] ?? null,
        'lat' => $data['lat'] ?? $data['latitude'] ?? null,
        'lon' => $data['lon'] ?? $data['longitude'] ?? null,
        'isp' => $data['isp'] ?? null,
        'org' => $data['org'] ?? $data['organization'] ?? null,
        'as' => $data['as'] ?? $data['asn'] ?? null,
      ];

      return [
        'status' => 'success',
        'data' => $normalizedData,
        'raw' => $data  // Include raw response for debugging
      ];

    } catch (\Exception $e) {
      return [
        'status' => 'error',
        'message' => 'Exception: ' . $e->getMessage()
      ];
    }
  }
}
