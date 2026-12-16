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
 * Tests for the warning about shortcodes that are used without the shortcode password.
 *
 * @package local_musi
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_musi;

use advanced_testcase;
use mod_booking\shortcodes_handler;

/**
 * Tests for the warning about shortcodes that are used without the shortcode password.
 *
 * The shortcodes of local_musi do not enforce the shortcode password of mod_booking yet. They are
 * rendered in any case, admins get a warning above them when the password is missing.
 *
 * @package local_musi
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_musi\shortcodes
 */
final class shortcodes_password_warning_test extends advanced_testcase {
    /** @var string CSS class that marks the warning in the output. */
    private const WARNINGCLASS = 'mod-booking-shortcode-nopassword-warning';

    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
    }

    /**
     * Renders the shortcode of this test.
     *
     * @param array $args arguments of the shortcode
     * @return string
     */
    private function render(array $args = []): string {
        return shortcodes::showallsports('showallsports', $args, null, (object)[], fn($text) => $text);
    }

    /**
     * Without a shortcode password, an admin sees the warning directly above the shortcode.
     */
    public function test_admin_is_warned_when_no_password_is_set(): void {
        $this->setAdminUser();
        $warning = shortcodes_handler::missing_password_warning('showallsports');
        $this->assertStringContainsString(
            get_string('shortcodeswithoutpasswordwarning', 'mod_booking', (object)[
                'shortcode' => 'showallsports',
                'url' => (new \moodle_url(
                    '/admin/settings.php',
                    ['section' => 'modsettingbooking'],
                    'admin-shortcodespassword'
                ))->out(),
            ]),
            $warning
        );

        $output = $this->render();
        $this->assertStringStartsWith($warning, $output);
        $this->assertStringContainsString(get_string('nosportsdivision', 'local_musi'), substr($output, strlen($warning)));
        $this->assertSame(1, substr_count($output, self::WARNINGCLASS));
    }

    /**
     * With a shortcode password, the shortcode is still rendered without it, but the admin is warned.
     * With the password there is no warning.
     */
    public function test_admin_is_warned_when_shortcode_has_not_the_password(): void {
        $this->setAdminUser();
        set_config('shortcodespassword', 'top_secret123', 'booking');

        foreach ([[], ['password' => 'wrong']] as $args) {
            $output = $this->render($args);
            $this->assertStringStartsWith(shortcodes_handler::missing_password_warning('showallsports', $args), $output);
            $this->assertStringContainsString('without the shortcode password', $output);
            $this->assertStringContainsString(get_string('nosportsdivision', 'local_musi'), $output);
        }

        $output = $this->render(['password' => 'top_secret123']);
        $this->assertStringNotContainsString(self::WARNINGCLASS, $output);
        $this->assertStringContainsString(get_string('nosportsdivision', 'local_musi'), $output);
    }

    /**
     * Other users never see the warning.
     */
    public function test_other_users_are_not_warned(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $output = $this->render();
        $this->assertStringNotContainsString(self::WARNINGCLASS, $output);
        $this->assertStringContainsString(get_string('nosportsdivision', 'local_musi'), $output);

        set_config('shortcodespassword', 'top_secret123', 'booking');
        $this->assertStringNotContainsString(self::WARNINGCLASS, $this->render());
    }

    /**
     * The newsletter links are exempt: they show no warning, also to admins.
     */
    public function test_newsletter_shortcodes_show_no_warning(): void {
        $this->setAdminUser();
        foreach (['newslettersubscribe', 'newsletterunsubscribe'] as $shortcode) {
            $output = shortcodes::$shortcode($shortcode, [], null, (object)[], fn($text) => $text);
            $this->assertStringNotContainsString(self::WARNINGCLASS, $output);
            $this->assertStringContainsString('/local/musi/newsletter.php', $output);
        }
    }

    /**
     * The pages of this plugin render their shortcodes as trusted: no warning there, while the same
     * shortcode in a text shows it.
     */
    public function test_shortcodes_rendered_by_pages_show_no_warning(): void {
        filter_set_global_state('shortcodes', TEXTFILTER_ON);
        $this->setAdminUser();

        $this->assertStringContainsString(self::WARNINGCLASS, format_text('[showallsports]', FORMAT_HTML));
        $output = shortcodes_handler::render_trusted('[showallsports]', FORMAT_HTML);
        $this->assertStringNotContainsString(self::WARNINGCLASS, $output);
        $this->assertStringNotContainsString('[showallsports]', $output, 'The shortcode was rendered.');
    }
}
