<?php

namespace Hubleto\App\Custom\IpInfoTest\Controllers;

class IpInfoTest extends \Hubleto\Erp\Controller
{
  /**
   * Get breadcrumbs for navigation
   *
   * @return array
   */
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      ['url' => 'ip-info-test', 'content' => $this->translate('IP Info Test')],
    ]);
  }

  /**
   * Prepare view for rendering
   *
   * @return void
   */
  public function prepareView(): void
  {
    parent::prepareView();
    $this->setView('@Hubleto:App:Custom:IpInfoTest/IpInfoTest.twig');
  }

}
