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
 * External service unit tests for block_completion_progress.
 *
 * @package    block_completion_progress
 * @copyright  2026 Jonathon Fowler <fowlerj@usq.edu.au>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_completion_progress;

use block_completion_progress\completion_progress;
use block_completion_progress\defaults;

/**
 * External service unit tests for block_completion_progress.
 *
 * @package    block_completion_progress
 * @copyright  2026 Jonathon Fowler <fowlerj@usq.edu.au>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class external_test extends \advanced_testcase {
    /**
     * Pre-class setup.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/completion_progress/block_completion_progress.php');
        parent::setUpBeforeClass();
    }

    /**
     * Pre-test setup.
     */
    protected function setUp(): void {
        $this->resetAfterTest(true);

        set_config('enablecompletion', 1);

        parent::setUp();
    }

    /**
     * Test calling the get_blockinstance_data service with course/blockinstance disparity.
     * @covers \block_completion_progress\external\get_blockinstance_data
     */
    public function test_get_blockinstance_data_course_blockinstance_sanity(): void {
        global $USER;

        $generator = $this->getDataGenerator();

        // Add a block in course 1.
        $course1 = $generator->create_course(['enablecompletion' => 1]);
        $generator->create_module('assign', [
            'course' => $course1->id,
            'completionsubmit' => 1,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
        ]);
        $context1 = \context_course::instance($course1->id);
        $blockinfo1 = [
            'parentcontextid' => $context1->id,
            'pagetypepattern' => 'course-view-*',
            'showinsubcontexts' => 0,
            'defaultweight' => 5,
            'timecreated' => time(),
            'timemodified' => time(),
            'defaultregion' => 'side-post',
            'configdata' => base64_encode(serialize((object)[
                'orderby' => defaults::ORDERBY,
                'longbars' => defaults::LONGBARS,
                'progressBarIcons' => 0, // Non-default.
                'showpercentage' => defaults::SHOWPERCENTAGE,
                'progressTitle' => "",
                'activitiesincluded' => defaults::ACTIVITIESINCLUDED,
            ])),
        ];
        $blockinstance1 = $this->getDataGenerator()->create_block('completion_progress', $blockinfo1);

        // Add another course.
        $course2 = $generator->create_course(['enablecompletion' => 1]);
        $generator->create_module('page', [
            'course' => $course2->id,
            'completion' => COMPLETION_TRACKING_MANUAL,
        ]);
        $teacher2 = $generator->create_and_enrol($course2, 'teacher');

        $this->setUser($teacher2);
        $USER->ignoresesskey = true;

        // Ensure the service can't be called with a course/instance relationship disparity.
        $result = \core_external\external_api::call_external_function(
            'block_completion_progress_get_blockinstance_data',
            [
                'courseid' => $course2->id,
                'instanceid' => $blockinstance1->id,
                'userid' => $teacher2->id,
            ]
        );
        $this->assertTrue($result['error']);
        $this->assertSame('errorinvalidblockinstanceid', $result['exception']->errorcode);
    }

    /**
     * Test calling the get_blockinstance_data service with a blockinstance denied by group membership.
     * @covers \block_completion_progress\external\get_blockinstance_data
     */
    public function test_get_blockinstance_data_group_sanity(): void {
        global $USER;

        $generator = $this->getDataGenerator();

        // Add a block with a group limitation.
        $course = $generator->create_course(['enablecompletion' => 1]);
        $generator->create_module('page', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_MANUAL,
        ]);
        $context = \context_course::instance($course->id);
        $group = $generator->create_group(['courseid' => $course->id, 'idnumber' => 'g1']);
        $blockinfo = [
            'parentcontextid' => $context->id,
            'pagetypepattern' => 'course-view-*',
            'showinsubcontexts' => 0,
            'defaultweight' => 5,
            'timecreated' => time(),
            'timemodified' => time(),
            'defaultregion' => 'side-post',
            'configdata' => base64_encode(serialize((object)[
                'orderby' => defaults::ORDERBY,
                'longbars' => defaults::LONGBARS,
                'progressBarIcons' => 0, // Non-default.
                'showpercentage' => defaults::SHOWPERCENTAGE,
                'progressTitle' => "",
                'activitiesincluded' => defaults::ACTIVITIESINCLUDED,
                'group' => 'group-' . $group->id,
            ])),
        ];
        $blockinstance = $this->getDataGenerator()->create_block('completion_progress', $blockinfo);
        $teacher = $generator->create_and_enrol($course, 'teacher');

        $this->setUser($teacher);
        $USER->ignoresesskey = true;

        // Ensure the service can't be called with a course/instance relationship disparity.
        $result = \core_external\external_api::call_external_function(
            'block_completion_progress_get_blockinstance_data',
            [
                'courseid' => $course->id,
                'instanceid' => $blockinstance->id,
                'userid' => $teacher->id,
            ]
        );
        $this->assertTrue($result['error']);
        $this->assertSame('notmemberofgroup', $result['exception']->errorcode);
    }
}
