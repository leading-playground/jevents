<?php
/** Create an editable JEvents calendar at snapshot build time. SPDX-License-Identifier: GPL-2.0-or-later */
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Category;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;

final class Files_EventLabInstallerScript
{
    private const WEEKS = 104;

    public function install(): bool
    {
        $container = Factory::getContainer();
        $db = $container->get(DatabaseInterface::class);
        $users = $db->setQuery('SELECT id FROM #__users LIMIT 2')->loadColumn();
        if (!Factory::getApplication()->isClient('cli') || count($users) !== 1
            || $db->setQuery('SELECT COUNT(*) FROM #__jevents_icsfile')->loadResult()
            || $db->setQuery('SELECT COUNT(*) FROM #__jevents_vevent')->loadResult()) {
            throw new RuntimeException('Event Lab requires an empty JEvents calendar in a new single-user CLI build.');
        }
        // Keep the site menu above the calendar and the administrator login untouched.
        $db->setQuery("UPDATE #__modules SET published=0 WHERE client_id=0 AND module='mod_login' AND position='sidebar-right'")->execute();
        $db->setQuery("UPDATE #__modules SET position='menu', showtitle=0 WHERE client_id=0 AND module='mod_menu' AND position='sidebar-right'")->execute();
        if (!copy(__DIR__ . '/user.css', JPATH_ROOT . '/media/templates/site/cassiopeia/css/user.css')) {
            throw new RuntimeException('Could not install the Event Lab calendar stylesheet.');
        }

        $admin = (int) $users[0];
        $category = new Category($db);
        $category->setCurrentUser($container->get(UserFactoryInterface::class)->loadUserById($admin));
        $category->setLocation(1, 'last-child');
        if (!$category->save([
            'extension' => 'com_jevents', 'parent_id' => 1, 'title' => 'Workshops',
            'alias' => 'workshops', 'path' => 'workshops', 'language' => '*',
            'published' => 1, 'access' => 1, 'params' => ['catcolour' => '#136A85', 'admin' => $admin],
        ])) {
            throw new RuntimeException('Could not create the Workshops category.');
        }
        $cat = (int) $category->id;
        $now = gmdate('Y-m-d H:i:s');
        $calendar = (object) [
            'label' => 'Community workshops', 'filename' => 'Workshops', 'icaltype' => 2,
            'isdefault' => 1, 'catid' => $cat, 'access' => 1, 'state' => 1,
            'created' => $now, 'refreshed' => $now, 'created_by' => $admin,
        ];
        $db->insertObject('#__jevents_icsfile', $calendar, 'ics_id');

        // JEvents normally asks the first administrator to choose a calendar owner.
        $extension = $db->setQuery("SELECT extension_id, params FROM #__extensions WHERE type='component' AND element='com_jevents'")->loadObject();
        $params = json_decode($extension->params ?: '{}', true);
        $params['jevadmin'] = $admin;
        $params['com_calViewName'] = 'flat';
        $params['com_calForceCatColorEventForm'] = 0;
        $params['icaltimezonelive'] = 'UTC';
        $extension->params = json_encode($params, JSON_THROW_ON_ERROR);
        $db->updateObject('#__extensions', $extension, 'extension_id');

        // A JEvents series joins an event, a detail record, a rule and its individual dates.
        $series = [
            ['Tuesday', 'TU', '18:00', 'Joomla workshop', 'Studio A', 'Bring a laptop and build a simple event page together.', '#176B87'],
            ['Saturday', 'SA', '10:00', 'Photo walk', 'Market Square', 'Meet by the fountain for a guided photo walk. A phone camera is fine.', '#A44028'],
        ];
        foreach ($series as [$day, $weekday, $time, $title, $place, $description, $colour]) {
            $first = new DateTimeImmutable("first $day of this month $time", new DateTimeZone('UTC'));
            $start = $first->getTimestamp();
            $uid = strtolower($weekday) . '-workshop@eventlab.example';
            $raw = serialize([
                'UID' => $uid, 'SUMMARY' => $title, 'DESCRIPTION' => $description, 'LOCATION' => $place,
                'DTSTART' => $start, 'DTEND' => $start + 3600,
                'RRULE' => ['FREQ' => 'WEEKLY', 'INTERVAL' => 1, 'BYDAY' => $weekday, 'COUNT' => self::WEEKS],
            ]);
            $detail = (object) [
                'summary' => $title, 'description' => $description, 'location' => $place, 'color' => $colour,
                'dtstart' => $start, 'dtend' => $start + 3600, 'duration' => 3600,
                'created' => $now, 'modified' => $now, 'rawdata' => $raw, 'url' => '', 'extra_info' => '',
            ];
            $db->insertObject('#__jevents_vevdetail', $detail, 'evdet_id');
            $event = (object) [
                'uid' => $uid, 'catid' => $cat, 'icsid' => $calendar->ics_id, 'detail_id' => $detail->evdet_id,
                'created' => $now, 'refreshed' => $now, 'created_by' => $admin, 'state' => 1,
                'access' => 1, 'rawdata' => $raw, 'tzid' => 'UTC',
            ];
            $db->insertObject('#__jevents_vevent', $event, 'ev_id');
            $map = (object) ['evid' => $event->ev_id, 'catid' => $cat];
            $db->insertObject('#__jevents_catmap', $map);
            $rule = (object) [
                'eventid' => $event->ev_id, 'freq' => 'WEEKLY', 'rinterval' => 1, 'until' => 0,
                'count' => self::WEEKS, 'byday' => $weekday, 'irregulardates' => '[]',
            ];
            $db->insertObject('#__jevents_rrule', $rule);
            for ($week = 0; $week < self::WEEKS; ++$week) {
                $date = $start + $week * 604800;
                $repeat = (object) [
                    'eventid' => $event->ev_id, 'eventdetail_id' => $detail->evdet_id,
                    'startrepeat' => gmdate('Y-m-d H:i:s', $date), 'endrepeat' => gmdate('Y-m-d H:i:s', $date + 3600),
                    'duplicatecheck' => md5($event->ev_id . $date),
                ];
                $db->insertObject('#__jevents_repetition', $repeat);
            }
        }
        return true;
    }
}
