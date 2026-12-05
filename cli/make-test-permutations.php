<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Completion Progress block test permutations generator.
 *
 * @package    block_completion_progress
 * @copyright  2026 Jonathon Fowler <fowlerj@usq.edu.au>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require_once(dirname(__DIR__, 3) . '/config.php');
require_once("$CFG->libdir/clilib.php");
require_once("$CFG->libdir/phpunit/classes/util.php");
require_once("$CFG->dirroot/course/lib.php");

[$options, $unrecognized] = cli_get_params(
    ['course' => null, 'help' => false],
    ['h' => 'help']
);

if ($options['help'] || empty($options['course'])) {
    cli_writeln("usage: php make-test-permutations.php --course=id");
    exit(0);
}
if (!debugging('', DEBUG_DEVELOPER)) {
    cli_error('error: debugging level is not set to DEBUG_DEVELOPER');
}

/** @var int Section visibility - visible. */
const SECTION_VISIBLE         = 0b0000;
/** @var int Section visibility - hidden. */
const SECTION_HIDDEN          = 0b0001;
/** @var int Section availability - visible if unavailable. */
const SECTION_AVVISIBLE       = 0b0000;
/** @var int Section availability - hidden if unavailable. */
const SECTION_AVHIDDEN        = 0b0010;
/** @var int Section availability bit - past-dated condition. */
const SECTION_AVPAST_BIT      = 0b0100;
/** @var int Section availability bit - future-dated condition. */
const SECTION_AVFUTURE_BIT    = 0b1000;
/** @var int Section availability - past-dated condition, visible if unavailable. */
const SECTION_AVPASTVISIBLE   = (SECTION_AVVISIBLE | SECTION_AVPAST_BIT);
/** @var int Section availability - past-dated condition, hidden if unavailable. */
const SECTION_AVPASTHIDDEN    = (SECTION_AVHIDDEN | SECTION_AVPAST_BIT);
/** @var int Section availability - future-dated condition, visible if unavailable. */
const SECTION_AVFUTUREVISIBLE = (SECTION_AVVISIBLE | SECTION_AVFUTURE_BIT);
/** @var int Section availability - future-dated condition, hidden if unavailable. */
const SECTION_AVFUTUREHIDDEN  = (SECTION_AVHIDDEN | SECTION_AVFUTURE_BIT);

/** @var int Activity visibility mask. */
const ACTIVITY_VIS_MASK         = 0b00011;
/** @var int Activity visibility - visible. */
const ACTIVITY_VISIBLE         = 0b00000;
/** @var int Activity visibility - hidden. */
const ACTIVITY_HIDDEN          = 0b00001;
/** @var int Activity visibility - hidden but available. */
const ACTIVITY_STEALTH         = 0b00010;
/** @var int Activity availability - visible if unavailable. */
const ACTIVITY_AVVISIBLE       = 0b00000;
/** @var int Activity availability - hidden if unavailable. */
const ACTIVITY_AVHIDDEN        = 0b00100;
/** @var int Activity availability bit - past-dated condition. */
const ACTIVITY_AVPAST_BIT      = 0b01000;
/** @var int Activity availability bit - future-dated condition. */
const ACTIVITY_AVFUTURE_BIT    = 0b10000;
/** @var int Activity availability - past-dated condition, visible if unavailable. */
const ACTIVITY_AVPASTVISIBLE   = (ACTIVITY_AVVISIBLE | ACTIVITY_AVPAST_BIT);
/** @var int Activity availability - past-dated condition, hidden if unavailable. */
const ACTIVITY_AVPASTHIDDEN    = (ACTIVITY_AVHIDDEN | ACTIVITY_AVPAST_BIT);
/** @var int Activity availability - future-dated condition, visible if unavailable. */
const ACTIVITY_AVFUTUREVISIBLE = (ACTIVITY_AVVISIBLE | ACTIVITY_AVFUTURE_BIT);
/** @var int Activity availability - future-dated condition, hidden if unavailable. */
const ACTIVITY_AVFUTUREHIDDEN  = (ACTIVITY_AVHIDDEN | ACTIVITY_AVFUTURE_BIT);

$sectionmodes = [
    'future hidden avail' => SECTION_AVFUTUREHIDDEN,
    'past hidden avail' => SECTION_AVPASTHIDDEN,
    'future visible avail' => SECTION_AVFUTUREVISIBLE,
    'past visible avail' => SECTION_AVPASTVISIBLE,
    'unset' => 0,
];
$activitymodes = [
    'visible' => ACTIVITY_VISIBLE,
    'hidden' => ACTIVITY_HIDDEN,
    'stealth' => ACTIVITY_STEALTH,
    'future hidden avail' => ACTIVITY_AVFUTUREHIDDEN,
    'past hidden avail' => ACTIVITY_AVPASTHIDDEN,
    'future visible avail' => ACTIVITY_AVFUTUREVISIBLE,
    'past visible avail' => ACTIVITY_AVPASTVISIBLE,
];

$generator = phpunit_util::get_data_generator();

$now = time();
$pasttime = strtotime('-1 month', $now);
$futuretime = strtotime('+1 month', $now);
$course = get_course($options['course']);

$sectnum = 1;
foreach ($sectionmodes as $sectmodedesc => $sectmode) {
    $sectiondef = [
        'course' => $course->id,
        'section' => $sectnum,
        'name' => "Section: $sectmodedesc",
    ];
    if ($sectmode & SECTION_HIDDEN) {
        $sectiondef['visible'] = 0;
    }
    if ($sectmode & (SECTION_AVPAST_BIT | SECTION_AVFUTURE_BIT)) {
        $sectiondef['availability'] = [
            'op' => '&',
            'c' => [['type' => 'date', 'd' => '>=', 't' => null]],
            'showc' => [true],
        ];
        if ($sectmode & SECTION_AVHIDDEN) {
            $sectiondef['availability']['showc'] = [false]; // Hidden bit set.
        }
        if ($sectmode & SECTION_AVPAST_BIT) {
            $sectiondef['availability']['c'][0]['t'] = $pasttime;
        } else if ($sectmode & SECTION_AVFUTURE_BIT) {
            $sectiondef['availability']['c'][0]['t'] = $futuretime;
        } else {
            throw new \coding_exception('expected either past or future');
        }
        $sectiondef['availability'] = json_encode($sectiondef['availability']);
    }
    $section = $generator->create_course_section($sectiondef);
    course_update_section($course, $section, $sectiondef);
    $sectnum++;

    foreach ($activitymodes as $actmodedesc => $actmode) {
        $activityvisible = 1;
        $activityvisibleoncourse = 1;
        switch ($actmode & ACTIVITY_VIS_MASK) {
            case ACTIVITY_HIDDEN:
                $activityvisible = 0;
                break;
            case ACTIVITY_STEALTH:
                $activityvisibleoncourse = 0;
                break;
            case ACTIVITY_VISIBLE:
                break;
            default:
                throw new \coding_exception('expected stealth, hidden, or visible');
        }
        $activityavailability = null;
        if ($actmode & (ACTIVITY_AVPAST_BIT | ACTIVITY_AVFUTURE_BIT)) {
            $activityavailability = [
                'op' => '&',
                'c' => [['type' => 'date', 'd' => '>=', 't' => null]],
                'showc' => [true],
            ];
            if ($actmode & ACTIVITY_AVHIDDEN) {
                $activityavailability['showc'] = [false]; // Hidden bit set.
            }
            switch ($actmode & (ACTIVITY_AVPAST_BIT | ACTIVITY_AVFUTURE_BIT)) {
                case ACTIVITY_AVPAST_BIT:
                    $activityavailability['c'][0]['t'] = $pasttime;
                    break;
                case ACTIVITY_AVFUTURE_BIT:
                    $activityavailability['c'][0]['t'] = $futuretime;
                    break;
                default:
                    throw new \coding_exception('expected either past or future');
            }
            $activityavailability = json_encode($activityavailability);
        }

        $activity = $generator->create_module('page', [
            'course' => $course->id,
            'section' => $section->sectionnum,
            'completion' => COMPLETION_TRACKING_MANUAL,
            'visible' => $activityvisible,
            'visibleoncoursepage' => $activityvisibleoncourse,
            'availability' => $activityavailability,
            'name' => "Section: $sectmodedesc / Activity: $actmodedesc",
        ]);
    }
}
