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

use context_system;
use dml_missing_record_exception;
use moodle_url;
use PHPUnit\Framework\Attributes\CoversFunction;
use required_capability_exception;
use tool_dynamic_cohorts\local\tool_dynamic_cohorts\condition\user_profile;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/admin/tool/dynamic_cohorts/lib.php');

/**
 * Unit tests for tool_dynamic_cohorts lib callbacks.
 *
 * @package     tool_dynamic_cohorts
 * @copyright   2024 Catalyst IT
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversFunction('tool_dynamic_cohorts_output_fragment_condition_form')]
#[CoversFunction('tool_dynamic_cohorts_output_fragment_matching_users')]
final class lib_test extends \advanced_testcase {
    /**
     * Test condition form fragment throws exception for user without manage capability.
     */
    public function test_output_fragment_condition_form_without_permission(): void {
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $this->expectException(required_capability_exception::class);
        $this->expectExceptionMessage('Sorry, but you do not currently have permissions to do that (Manage rules).');

        tool_dynamic_cohorts_output_fragment_condition_form([
            'classname' => user_profile::class,
        ]);
    }

    /**
     * Test condition form fragment renders for user with manage capability.
     */
    public function test_output_fragment_condition_form_with_permission(): void {
        global $PAGE;
        $this->resetAfterTest();

        $this->setAdminUser();
        $PAGE->set_url(new moodle_url('/admin/tool/dynamic_cohorts/index.php'));

        $output = tool_dynamic_cohorts_output_fragment_condition_form([
            'classname' => user_profile::class,
        ]);

        $this->assertNotEmpty($output);
        $this->assertStringContainsString('profilefield', $output);
    }

    /**
     * Test condition form fragment with assigned role capability and defaults.
     */
    public function test_output_fragment_condition_form_with_role_capability(): void {
        global $PAGE;
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $syscontext = context_system::instance();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('tool/dynamic_cohorts:manage', CAP_ALLOW, $roleid, $syscontext->id);
        role_assign($roleid, $user->id, $syscontext->id);
        $this->setUser($user);

        $PAGE->set_url(new moodle_url('/admin/tool/dynamic_cohorts/index.php'));

        $defaults = [
            'configdata' => json_encode([
                'profilefield' => 'username',
                'username_operator' => user_profile::TEXT_IS_EQUAL_TO,
                'username_value' => 'testuser',
            ]),
        ];

        $output = tool_dynamic_cohorts_output_fragment_condition_form([
            'classname' => user_profile::class,
            'defaults' => json_encode($defaults),
        ]);

        $this->assertNotEmpty($output);
        $this->assertStringContainsString('profilefield', $output);
    }

    /**
     * Test matching users fragment throws exception for user without manage capability.
     */
    public function test_output_fragment_matching_users_without_permission(): void {
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $this->expectException(required_capability_exception::class);
        $this->expectExceptionMessage('Sorry, but you do not currently have permissions to do that (Manage rules).');

        tool_dynamic_cohorts_output_fragment_matching_users([
            'ruleid' => 1,
        ]);
    }

    /**
     * Test matching users fragment renders for user with manage capability.
     */
    public function test_output_fragment_matching_users_with_permission(): void {
        global $PAGE;
        $this->resetAfterTest();

        $this->setAdminUser();
        $PAGE->set_url(new moodle_url('/admin/tool/dynamic_cohorts/index.php'));

        $cohort = $this->getDataGenerator()->create_cohort();
        $rule = new rule(0, (object)['name' => 'Test rule 1', 'cohortid' => $cohort->id]);
        $rule->save();

        $output = tool_dynamic_cohorts_output_fragment_matching_users([
            'ruleid' => $rule->get('id'),
        ]);

        $this->assertNotEmpty($output);
    }

    /**
     * Test matching users fragment for non-admin user with assigned role capability.
     */
    public function test_output_fragment_matching_users_with_role_capability(): void {
        global $PAGE;
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $syscontext = context_system::instance();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('tool/dynamic_cohorts:manage', CAP_ALLOW, $roleid, $syscontext->id);
        role_assign($roleid, $user->id, $syscontext->id);
        $this->setUser($user);

        $PAGE->set_url(new moodle_url('/admin/tool/dynamic_cohorts/index.php'));

        $cohort = $this->getDataGenerator()->create_cohort();
        $rule = new rule(0, (object)['name' => 'Test rule 2', 'cohortid' => $cohort->id]);
        $rule->save();

        $output = tool_dynamic_cohorts_output_fragment_matching_users([
            'ruleid' => $rule->get('id'),
        ]);

        $this->assertNotEmpty($output);
    }

    /**
     * Test matching users fragment throws exception when rule does not exist.
     */
    public function test_output_fragment_matching_users_missing_rule(): void {
        $this->resetAfterTest();

        $this->setAdminUser();

        $this->expectException(dml_missing_record_exception::class);

        tool_dynamic_cohorts_output_fragment_matching_users([
            'ruleid' => 999999,
        ]);
    }
}
