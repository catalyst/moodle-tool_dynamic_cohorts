<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace tool_dynamic_cohorts;

use advanced_testcase;

/**
 * Unit tests for observer class.
 *
 * @package     tool_dynamic_cohorts
 * @copyright   2024 Catalyst IT
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers     \tool_dynamic_cohorts\observer
 */
final class observer_test extends advanced_testcase {
    /**
     * Cohort for testing
     * @var \stdClass
     */
    protected $cohort;

    /**
     * Initial set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->cohort = $this->getDataGenerator()->create_cohort();
    }

    /**
     * Test that user creation event triggers rule processing for that user.
     */
    public function test_user_creation_triggers_rule_processing(): void {
        global $DB;

        set_config('realtime', 1, 'tool_dynamic_cohorts');

        $rule = new rule(0, (object)['name' => 'Test rule 1', 'enabled' => 1, 'cohortid' => $this->cohort->id, 'realtime' => 1]);
        $rule->save();

        $condition = condition_base::get_instance(0, (object)[
            'classname' => 'tool_dynamic_cohorts\local\tool_dynamic_cohorts\condition\user_profile',
        ]);

        // Condition username starts with user to catch both users.
        $condition->set_config_data([
            'profilefield' => 'username',
            'username_operator' => condition_base::TEXT_STARTS_WITH,
            'username_value' => 'user',
        ]);

        $record = $condition->get_record();
        $record->set('ruleid', $rule->get('id'));
        $record->set('sortorder', 0);
        $record->save();

        $this->assertEquals(0, $DB->count_records('cohort_members', ['cohortid' => $this->cohort->id]));

        $this->getDataGenerator()->create_user(['username' => 'user1']);
        $this->getDataGenerator()->create_user(['username' => 'user2']);

        $this->assertEquals(2, $DB->count_records('cohort_members', ['cohortid' => $this->cohort->id]));
    }

    /**
     * Test that user updating event triggers rule processing for that user.
     */
    public function test_user_updating_triggers_rule_processing(): void {
        global $DB;

        set_config('realtime', 1, 'tool_dynamic_cohorts');

        $user1 = $this->getDataGenerator()->create_user(['username' => 'user1']);
        $user2 = $this->getDataGenerator()->create_user(['username' => 'user2']);

        $rule = new rule(0, (object)['name' => 'Test rule 1', 'enabled' => 1, 'cohortid' => $this->cohort->id, 'realtime' => 1]);
        $rule->save();

        $condition = condition_base::get_instance(0, (object)[
            'classname' => 'tool_dynamic_cohorts\local\tool_dynamic_cohorts\condition\user_profile',
        ]);

        // Condition username starts with user to catch both users.
        $condition->set_config_data([
            'profilefield' => 'username',
            'username_operator' => condition_base::TEXT_STARTS_WITH,
            'username_value' => 'user',
        ]);

        $record = $condition->get_record();
        $record->set('ruleid', $rule->get('id'));
        $record->set('sortorder', 0);
        $record->save();

        $this->assertEquals(0, $DB->count_records('cohort_members', ['cohortid' => $this->cohort->id]));

        $this->update_user($user1);
        $this->assertEquals(1, $DB->count_records('cohort_members', ['cohortid' => $this->cohort->id]));

        $this->update_user($user2);
        $this->assertEquals(2, $DB->count_records('cohort_members', ['cohortid' => $this->cohort->id]));
    }

    /**
     * Update a user without changing the password.
     *
     * user_update_user() is deprecated since Moodle 5.3 in favour of \core\user::update_user().
     *
     * @param \stdClass $user User to update.
     */
    private function update_user(\stdClass $user): void {
        global $CFG;

        if (method_exists(\core\user::class, 'update_user')) {
            \core\user::update_user($user, false);
        } else {
            require_once($CFG->dirroot . '/user/lib.php');
            user_update_user($user, false);
        }
    }

    /**
     * Test that user creation event doesn't trigger rule processing for that user if realtime processing is disabled globally.
     */
    public function test_realtime_rule_processing_when_disabled_globally(): void {
        global $DB;

        set_config('realtime', 0, 'tool_dynamic_cohorts');

        $rule = new rule(0, (object)['name' => 'Test rule 1', 'enabled' => 1, 'cohortid' => $this->cohort->id, 'realtime' => 1]);
        $rule->save();

        $condition = condition_base::get_instance(0, (object)[
            'classname' => 'tool_dynamic_cohorts\local\tool_dynamic_cohorts\condition\user_profile',
        ]);

        // Condition username starts with user to catch both users.
        $condition->set_config_data([
            'profilefield' => 'username',
            'username_operator' => condition_base::TEXT_STARTS_WITH,
            'username_value' => 'user',
        ]);

        $record = $condition->get_record();
        $record->set('ruleid', $rule->get('id'));
        $record->set('sortorder', 0);
        $record->save();

        $this->assertEquals(0, $DB->count_records('cohort_members', ['cohortid' => $this->cohort->id]));

        $this->getDataGenerator()->create_user(['username' => 'user1']);
        $this->getDataGenerator()->create_user(['username' => 'user2']);

        $this->assertEquals(0, $DB->count_records('cohort_members', ['cohortid' => $this->cohort->id]));
    }

    /**
     * Test that user creation event doesn't trigger rule processing for that user if realtime processing is disabled for the rule.
     */
    public function test_realtime_rule_processing_when_disabled_for_a_rule(): void {
        global $DB;

        set_config('realtime', 1, 'tool_dynamic_cohorts');

        $rule = new rule(0, (object)['name' => 'Test rule 1', 'enabled' => 1, 'realtime' => 0, 'cohortid' => $this->cohort->id]);
        $rule->save();

        $condition = condition_base::get_instance(0, (object)[
            'classname' => 'tool_dynamic_cohorts\local\tool_dynamic_cohorts\condition\user_profile',
        ]);

        // Condition username starts with user to catch both users.
        $condition->set_config_data([
            'profilefield' => 'username',
            'username_operator' => condition_base::TEXT_STARTS_WITH,
            'username_value' => 'user',
        ]);

        $record = $condition->get_record();
        $record->set('ruleid', $rule->get('id'));
        $record->set('sortorder', 0);
        $record->save();

        $this->assertEquals(0, $DB->count_records('cohort_members', ['cohortid' => $this->cohort->id]));

        $this->getDataGenerator()->create_user(['username' => 'user1']);
        $this->getDataGenerator()->create_user(['username' => 'user2']);

        $this->assertEquals(0, $DB->count_records('cohort_members', ['cohortid' => $this->cohort->id]));
    }
}
