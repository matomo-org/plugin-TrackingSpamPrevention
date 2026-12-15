<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\TrackingSpamPrevention;

use Piwik\Config;
use Piwik\Container\StaticContainer;
use Piwik\Updater;
use Piwik\Updates as PiwikUpdates;

/**
 * 5.2.4 migrations:
 *  - Adds the default-list entries added after 5.2.0 to a stored `organisation_block_list` that is an
 *    unchanged copy of an older default list. Saving the General Settings section stores the displayed
 *    default list, so such copies are common and would otherwise never get the new entries. A list an
 *    admin changed is left alone, and an unset setting already follows the default list.
 */
class Updates_5_2_4 extends PiwikUpdates
{
    public function doUpdate(Updater $updater)
    {
        $this->addLaterDefaultsToStoredDefaultList();
    }

    private function addLaterDefaultsToStoredDefaultList(): void
    {
        $settings = StaticContainer::get(SystemSettings::class);
        $setting = $settings->organisationBlockList;

        // a config override shadows the stored value and makes the setting unwritable
        $pluginConfig = Config::getInstance()->TrackingSpamPrevention;
        if (is_array($pluginConfig) && array_key_exists($setting->getName(), $pluginConfig)) {
            return;
        }

        // an unset setting reports the current default list, which lacks nothing
        $organisations = $setting->getValue();
        if (!is_array($organisations) || empty($organisations)) {
            return;
        }

        $defaults = Configuration::DEFAULT_GEOIP_MATCH_PROVIDERS;
        if (array_diff($organisations, $defaults) !== []) {
            return;
        }

        $missing = array_diff($defaults, $organisations);
        if ($missing === [] || array_diff($missing, Configuration::DEFAULT_GEOIP_MATCH_PROVIDERS_ADDED_AFTER_5_2_0) !== []) {
            return;
        }

        // updates run as super user, but force writability in case that detection fails
        $setting->setIsWritableByCurrentUser(true);
        $setting->setValue(array_values(array_merge($organisations, $missing)));

        // save the setting alone: SystemSettings::save() would read the unchanged `block_clouds` setting as
        // toggled and sync or clear the blocked IP ranges
        $setting->save();
    }
}
