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

namespace local_musi\table;

use advanced_testcase;
use cache_helper;
use context_system;
use mod_booking\singleton_service;
use moodle_url;
use stdClass;

/**
 * Tests the gear menu of the booking options in the M:USI lists (shortcodes).
 *
 * Every capability for own booking options (mod/booking:...ownoption) has to open the menu with its
 * entry for the teachers of the option - and only for them.
 *
 * @package local_musi
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_musi\table\musi_table::col_action
 */
final class musi_table_col_action_test extends advanced_testcase {
    /** @var string[] The css class of every entry of the menu that depends on a capability. */
    private const ENTRIES = [
        'edit' => 'dropdown-item editoption',
        'duplicate' => 'dropdown-item duplicateoption',
        'sendmail' => 'dropdown-item sendmailtoallbookedusers',
        'managebookings' => 'dropdown-item manageresponses',
        'teachersreport' => 'optiondates_teachers_report.php',
        'cancel' => 'dropdown-item cancelownoption',
        'cashiercancel' => 'dropdown-item cancelallusers',
    ];

    /** @var stdClass The booking instance. */
    private stdClass $booking;

    /**
     * Set up.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        $this->setAdminUser();
        singleton_service::destroy_instance();
        cache_helper::purge_all();

        set_config('teachersallowmailtobookedusers', 1, 'booking');

        $course = $this->getDataGenerator()->create_course();
        $this->booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);
    }

    /**
     * Tear down.
     */
    protected function tearDown(): void {
        parent::tearDown();
        singleton_service::destroy_instance();
    }

    /**
     * Each capability for own options shows the gear with exactly its entry to the teacher of the option.
     *
     * @dataProvider ownoption_capabilities_provider
     * @param string $capability
     * @param string[] $expected keys of ENTRIES that have to be in the menu
     */
    public function test_capability_shows_its_entry_to_the_teacher(string $capability, array $expected): void {
        $teacher = $this->user_with([$capability]);
        $option = $this->create_option('Own option', $teacher);
        // The mail link needs somebody to write to.
        $this->book_a_student($option);

        $this->setUser($teacher);
        $html = $this->render_menu($option);

        $this->assertStringContainsString('fa-gear', $html, "$capability has to open the gear menu.");
        foreach (self::ENTRIES as $key => $needle) {
            if (in_array($key, $expected)) {
                $this->assertStringContainsString($needle, $html, "$capability has to show the entry \"$key\".");
            } else {
                $this->assertStringNotContainsString($needle, $html, "$capability must not show the entry \"$key\".");
            }
        }
    }

    /**
     * The capabilities for own booking options and the entries they open.
     *
     * @return array
     */
    public static function ownoption_capabilities_provider(): array {
        return [
            'editownoption' => ['mod/booking:editownoption', ['edit']],
            'duplicateownoption' => ['mod/booking:duplicateownoption', ['duplicate']],
            'sendmailownoption' => ['mod/booking:sendmailownoption', ['sendmail']],
            'managebookingsownoption' => ['mod/booking:managebookingsownoption', ['managebookings']],
            'editteachersownoption' => ['mod/booking:editteachersownoption', ['teachersreport']],
            'cancelownoption' => ['mod/booking:cancelownoption', ['cancel']],
        ];
    }

    /**
     * "Own" means teacher of the option: with all the capabilities but without being a teacher
     * of the option, there is no menu at all.
     */
    public function test_no_menu_for_options_of_other_teachers(): void {
        $otherteacher = $this->getDataGenerator()->create_user();
        $option = $this->create_option('Option of somebody else', $otherteacher);
        $this->book_a_student($option);

        $user = $this->user_with(array_column(self::ownoption_capabilities_provider(), 0));
        $this->setUser($user);
        $html = $this->render_menu($option);

        $this->assertStringNotContainsString('fa-gear', $html);
        $this->assertStringNotContainsString('dropdown-item', $html);
    }

    /**
     * A user without any of the capabilities gets no gear, also as teacher of the option.
     */
    public function test_no_menu_without_capabilities(): void {
        $teacher = $this->user_with([]);
        $option = $this->create_option('Own option', $teacher);

        $this->setUser($teacher);
        $html = $this->render_menu($option);

        $this->assertStringNotContainsString('fa-gear', $html);
    }

    /**
     * In the M:USI lists an option with a price is only cancelled by cashiers:
     * cancelownoption does not show the entry there, and there is no empty gear.
     */
    public function test_cancelownoption_does_not_cancel_options_with_a_price(): void {
        $teacher = $this->user_with(['mod/booking:cancelownoption']);
        $option = $this->create_option('Option with a price', $teacher);
        $this->add_price($option, 10);

        $this->setUser($teacher);
        $html = $this->render_menu($option);

        $this->assertStringNotContainsString(self::ENTRIES['cancel'], $html);
        $this->assertStringNotContainsString('confirm_cancel', $html);
        $this->assertStringNotContainsString('fa-gear', $html, 'A menu without entries must not show the gear.');
    }

    /**
     * A price of zero is no price: the teacher may cancel.
     */
    public function test_cancelownoption_cancels_options_with_a_price_of_zero(): void {
        $teacher = $this->user_with(['mod/booking:cancelownoption']);
        $option = $this->create_option('Option for free', $teacher);
        $this->add_price($option, 0);

        $this->setUser($teacher);
        $html = $this->render_menu($option);

        $this->assertStringContainsString(self::ENTRIES['cancel'], $html);
        $this->assertStringContainsString('mod_booking/confirm_cancel', $html);
    }

    /**
     * A cancelled option without a price offers the teacher to undo the cancelling.
     */
    public function test_cancelownoption_offers_undo_for_a_cancelled_option(): void {
        $teacher = $this->user_with(['mod/booking:cancelownoption']);
        $option = $this->create_option('Cancelled option', $teacher);
        $option->status = 1;

        $this->setUser($teacher);
        $html = $this->render_menu($option);

        $this->assertStringContainsString('dropdown-item undocancelownoption', $html);
        $this->assertStringNotContainsString(self::ENTRIES['cancel'], $html);
    }

    /**
     * Cashiers keep cancelling the shopping cart way, with and without a price.
     */
    public function test_cashier_cancels_the_shopping_cart_way(): void {
        if (!class_exists('local_shopping_cart\shopping_cart')) {
            $this->markTestSkipped('The cashier capability comes with local_shopping_cart.');
        }
        $cashier = $this->user_with(['local/shopping_cart:cashier']);
        $option = $this->create_option('Option with a price', $this->getDataGenerator()->create_user());
        $this->add_price($option, 10);

        $this->setUser($cashier);
        $html = $this->render_menu($option);

        $this->assertStringContainsString('fa-gear', $html);
        $this->assertStringContainsString(self::ENTRIES['cashiercancel'], $html);
        $this->assertStringContainsString('local_shopping_cart/menu', $html);
    }

    /**
     * The menu is not cached per user: a capability that is given to the role
     * takes effect with the next rendering, also with the cache of the M:USI tables turned on.
     */
    public function test_new_capability_takes_effect_with_active_cache(): void {
        set_config('musicachebookingoptionsettings', 1, 'local_musi');

        $roleid = $this->getDataGenerator()->create_role();
        $teacher = $this->getDataGenerator()->create_user();
        role_assign($roleid, $teacher->id, context_system::instance());
        $option = $this->create_option('Own option', $teacher);

        $this->setUser($teacher);
        $this->assertStringNotContainsString('fa-gear', $this->render_menu($option));

        assign_capability('mod/booking:editownoption', CAP_ALLOW, $roleid, context_system::instance(), true);

        $html = $this->render_menu($option);
        $this->assertStringContainsString('fa-gear', $html);
        $this->assertStringContainsString(self::ENTRIES['edit'], $html);
    }

    /**
     * Managers (mod/booking:updatebooking) get the entries to edit, duplicate, manage and the teachers report.
     */
    public function test_updatebooking_shows_the_entries(): void {
        $manager = $this->user_with(['mod/booking:updatebooking']);
        $option = $this->create_option('Option', $this->getDataGenerator()->create_user());

        $this->setUser($manager);
        $html = $this->render_menu($option);

        foreach (['edit', 'duplicate', 'managebookings', 'teachersreport'] as $key) {
            $this->assertStringContainsString(self::ENTRIES[$key], $html, "updatebooking has to show \"$key\".");
        }
        $this->assertStringContainsString('copyoptionid=' . $option->id, $html);
    }

    /**
     * Renders the gear menu of the option for the current user.
     *
     * @param stdClass $option record of the booking option
     * @return string
     */
    private function render_menu(stdClass $option): string {
        singleton_service::destroy_instance();
        $table = new musi_table('musi_table_col_action_test_' . random_string(8));
        $table->define_baseurl(new moodle_url('/local/musi/dashboard.php'));
        // The star for favorites is not part of the menu.
        $table->showfavoritestoggle = false;
        return $table->col_action($option);
    }

    /**
     * Creates a user with a role that has exactly the given capabilities, assigned in the system.
     *
     * @param string[] $capabilities
     * @return stdClass
     */
    private function user_with(array $capabilities): stdClass {
        $roleid = $this->getDataGenerator()->create_role();
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, context_system::instance(), true);
        }
        $user = $this->getDataGenerator()->create_user();
        role_assign($roleid, $user->id, context_system::instance());
        return $user;
    }

    /**
     * Creates a booking option with a teacher.
     *
     * @param string $text
     * @param stdClass $teacher
     * @return stdClass record of the booking option
     */
    private function create_option(string $text, stdClass $teacher): stdClass {
        global $DB;

        $this->setAdminUser();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $plugingenerator->create_option((object) [
            'bookingid' => $this->booking->id,
            'text' => $text,
            'description' => 'Test',
            'maxanswers' => 5,
            'teachersforoption' => $teacher->username,
        ]);
        return $DB->get_record('booking_options', ['id' => $option->id], '*', MUST_EXIST);
    }

    /**
     * Gives the option a price in the default price category.
     *
     * @param stdClass $option
     * @param float $price
     * @return void
     */
    private function add_price(stdClass $option, float $price): void {
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->create_pricecategory([
            'ordernum' => 1,
            'name' => 'default',
            'identifier' => 'default',
            'defaultvalue' => 99,
            'pricecatsortorder' => 1,
        ]);
        $plugingenerator->create_price([
            'area' => 'option',
            'itemname' => $option->text,
            'pricecategoryidentifier' => 'default',
            'price' => $price,
            'currency' => 'EUR',
        ]);
        cache_helper::purge_by_event('setbackprices');
        cache_helper::purge_all();
    }

    /**
     * Books a student into the option.
     *
     * @param stdClass $option
     * @return void
     */
    private function book_a_student(stdClass $option): void {
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $this->booking->course, 'student');
        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        $bookingoption = singleton_service::get_instance_of_booking_option($settings->cmid, $option->id);
        $this->setAdminUser();
        $bookingoption->user_submit_response($student, 0, 0, 0, MOD_BOOKING_VERIFIED);
        singleton_service::destroy_instance();
    }
}
