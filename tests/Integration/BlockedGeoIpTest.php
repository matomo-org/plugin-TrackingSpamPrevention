<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\TrackingSpamPrevention\tests\Integration;

use Piwik\Plugins\TrackingSpamPrevention\BlockedGeoIp;
use Piwik\Plugins\TrackingSpamPrevention\Configuration;
use Piwik\Plugins\TrackingSpamPrevention\SystemSettings;
use Piwik\Plugins\UserCountry\LocationProvider;
use Piwik\Tests\Framework\TestCase\IntegrationTestCase;

/**
 * @group TrackingSpamPrevention
 * @group BlockedGeoIpTest
 * @group Plugins
 */
class BlockedGeoIpTest extends IntegrationTestCase
{
    /**
     * @var BlockedGeoIp
     */
    private $blockedGeoIp;

    public function setUp(): void
    {
        parent::setUp();

        $settings = new SystemSettings();
        $settings->organisationBlockList->setValue(['mytest']);

        $this->blockedGeoIp = new BlockedGeoIp($settings);
    }

    public function test_detectLocation()
    {
        $this->assertEquals([  'country_code' => 'xx',
        'continent_code' => 'unk',
        'continent_name' => 'General_Unknown',
        'country_name' => 'General_Unknown'], $this->blockedGeoIp->detectLocation('127.0.0.1', 'en'));
    }

    public function test_isExcludedCountry_noCountriesGiven()
    {
        $this->assertFalse($this->blockedGeoIp->isExcludedCountry('127.0.0.1', 'en', [], []));
    }

    public function test_isExcludedCountry_excludedCountriesGiven()
    {
        // this IP matches country "xx"
        $this->assertTrue($this->blockedGeoIp->isExcludedCountry('127.0.0.1', 'en', ['fr', 'xx'], []));
        $this->assertFalse($this->blockedGeoIp->isExcludedCountry('127.0.0.1', 'en', ['de', 'nz'], []));
    }

    public function test_isExcludedCountry_includedCountriesGiven()
    {
        // this IP matches country "xx"
        $this->assertFalse($this->blockedGeoIp->isExcludedCountry('127.0.0.1', 'en', [], ['fr', 'xx']));
        $this->assertTrue($this->blockedGeoIp->isExcludedCountry('127.0.0.1', 'en', [], ['de', 'nz']));
    }

    public function test_isExcluded()
    {
        $this->assertFalse($this->blockedGeoIp->isExcludedProvider('127.0.0.1', 'en'));
    }

    public function test_isExcludedProvider_matchesBeijingBaiduNetcomOnTheDefaultList()
    {
        // setUp() leaves a custom list in the shared settings storage, so put the default list back explicitly
        $settings = new SystemSettings();
        $settings->organisationBlockList->setValue(Configuration::DEFAULT_GEOIP_MATCH_PROVIDERS);

        $blockedGeoIp = $this->makeGeoIpDetecting('Beijing Baidu Netcom Science and Technology Co., Ltd.', $settings);

        $this->assertTrue($blockedGeoIp->isExcludedProvider('127.0.0.1', 'en'));
    }

    public function test_isExcludedProvider_ignoresBeijingBaiduNetcomWithACustomList()
    {
        $settings = new SystemSettings();
        $settings->organisationBlockList->setValue(['my custom org']);

        $blockedGeoIp = $this->makeGeoIpDetecting('Beijing Baidu Netcom Science and Technology Co., Ltd.', $settings);

        $this->assertFalse($blockedGeoIp->isExcludedProvider('127.0.0.1', 'en'));
    }

    public function test_isExcluded_When_UserCountryPluginIsDisabled()
    {
        \Piwik\Plugin\Manager::getInstance()->deactivatePlugin('UserCountry');
        $this->assertFalse($this->blockedGeoIp->isExcludedProvider('127.0.0.1', 'en'));
    }

    /**
     * The test geolocation provider reports no organisation, so the organisation has to be supplied
     * to exercise the matching at all.
     */
    private function makeGeoIpDetecting(string $organisation, SystemSettings $settings): BlockedGeoIp
    {
        return new class ($settings, $organisation) extends BlockedGeoIp {
            private $organisation;

            public function __construct(SystemSettings $settings, string $organisation)
            {
                parent::__construct($settings);
                $this->organisation = $organisation;
            }

            public function detectLocation($ip, $language)
            {
                return [LocationProvider::ORG_KEY => $this->organisation];
            }
        };
    }
}
