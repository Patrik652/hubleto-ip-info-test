<?php

namespace Hubleto\App\Custom\IpInfoTest\Models;

use Hubleto\Framework\Db\Column\Boolean;
use Hubleto\Framework\Db\Column\DateTime;
use Hubleto\Framework\Db\Column\Decimal;
use Hubleto\Framework\Db\Column\Json;
use Hubleto\Framework\Db\Column\Varchar;

class IpInfo extends \Hubleto\Erp\Model
{
  public bool $isExtendableByCustomColumns = true;

  public string $table = 'ip_info_favorites';
  public string $recordManagerClass = RecordManagers\IpInfo::class;

  public ?string $lookupSqlValue = "
    concat(
      {%TABLE%}.ip_address, ' - ',
      ifnull({%TABLE%}.country, ''), ' (',
      ifnull({%TABLE%}.city, ''), ')'
    )
  ";
  public ?string $lookupUrlDetail = 'ip-info-test/{%ID%}';

  public array $relations = [];

  public function describeColumns(): array
  {
    return array_merge([
      'ip_address' => (new Varchar($this, $this->translate('IP Address')))
        ->setRequired()
        ->setDefaultVisible()
        ->setMaxLength(45), // IPv4: 15 chars, IPv6: 39 chars

      'country' => (new Varchar($this, $this->translate('Country')))
        ->setDefaultVisible()
        ->setMaxLength(100),

      'country_code' => (new Varchar($this, $this->translate('Country Code')))
        ->setMaxLength(10),

      'city' => (new Varchar($this, $this->translate('City')))
        ->setDefaultVisible()
        ->setMaxLength(100),

      'region' => (new Varchar($this, $this->translate('Region')))
        ->setMaxLength(100),

      'timezone' => (new Varchar($this, $this->translate('Timezone')))
        ->setDefaultVisible()
        ->setMaxLength(50),

      'latitude' => (new Decimal($this, $this->translate('Latitude'), 10, 8)),

      'longitude' => (new Decimal($this, $this->translate('Longitude'), 11, 8)),

      'isp' => (new Varchar($this, $this->translate('ISP')))
        ->setMaxLength(255),

      'organization' => (new Varchar($this, $this->translate('Organization')))
        ->setMaxLength(255),

      'as_number' => (new Varchar($this, $this->translate('AS Number')))
        ->setMaxLength(50),

      'raw_response' => (new Json($this, $this->translate('Raw API Response')))
        ->setReadonly(),

      'date_created' => (new DateTime($this, $this->translate('Date Created')))
        ->setReadonly()
        ->setRequired()
        ->setDefaultValue(date("Y-m-d H:i:s"))
        ->setDefaultVisible(),

      'is_favorite' => (new Boolean($this, $this->translate('Favorite')))
        ->setDefaultValue(1)
        ->setDefaultVisible(),

    ], parent::describeColumns());
  }

  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $description = parent::describeTable();
    $description->ui['title'] = $this->translate('IP Info Favorites');
    $description->ui['addButtonText'] = $this->translate('Add IP Lookup');
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->hide(['footer']);

    return $description;
  }

  public function describeForm(): \Hubleto\Framework\Description\Form
  {
    $description = parent::describeForm();

    // Make most fields readonly (filled by API)
    $description->inputs['country']->setReadonly();
    $description->inputs['country_code']->setReadonly();
    $description->inputs['city']->setReadonly();
    $description->inputs['region']->setReadonly();
    $description->inputs['timezone']->setReadonly();
    $description->inputs['latitude']->setReadonly();
    $description->inputs['longitude']->setReadonly();
    $description->inputs['isp']->setReadonly();
    $description->inputs['organization']->setReadonly();
    $description->inputs['as_number']->setReadonly();

    return $description;
  }

  public function onBeforeCreate(array $record): array
  {
    $record['date_created'] = date('Y-m-d H:i:s');
    if (!isset($record['is_favorite'])) {
      $record['is_favorite'] = 1;
    }
    return $record;
  }

}
