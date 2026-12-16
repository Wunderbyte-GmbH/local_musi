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

use cache;
use mod_booking\booking_answers\booking_answers;
use coding_exception;
use context_module;
use dml_exception;
use html_writer;
use local_wunderbyte_table\wunderbyte_table;
use mod_booking\booking_bookit;
use mod_booking\table\bookingoptions_wbtable;
use mod_booking\booking_option;
use mod_booking\option\dates_handler;
use mod_booking\output\col_availableplaces;
use mod_booking\output\col_teacher;
use mod_booking\price;
use mod_booking\singleton_service;
use moodle_exception;
use moodle_url;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/../../lib.php');
require_once($CFG->libdir . '/tablelib.php');

defined('MOODLE_INTERNAL') || die();

/**
 * Search results for managers are shown in a table (student search results use the template searchresults_student).
 *
 * @package local_musi
 * @copyright 2025 Wunderbyte Gmbh <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class musi_table extends bookingoptions_wbtable {
    /** @var array $displayoptions */
    public $displayoptions = [];

    /** @var array<int, array<int, \stdClass>> Page-scoped ledger records keyed [userid][optionid]. */
    private $receiptledgercache = [];

    /** @var array<int, string[]>|null Page-scoped installment identifiers keyed by schistoryid. */
    private $installmentidentifiercache = null;

    /**
     * Set display options for the table.
     *
     * @param array $displayoptions
     * @return void
     */
    public function set_display_options(array $displayoptions) {

        // Units, e.g. "(UE: 1,3)".
        if (isset($displayoptions['showunits'])) {
            // Do not use empty here!!
            $this->displayoptions['showunits'] = (bool) $displayoptions['showunits'];
            // We need this for mustache tow work.
            if (!$this->displayoptions['showunits']) {
                unset($this->displayoptions['showunits']);
            }
        }

        // Max. answers. Do not use empty here but isset.
        if (!isset($displayoptions['showmaxanwers'])) {
            $this->displayoptions['showmaxanwers'] = true; // Max. answers are shown by default.
        } else {
            $this->displayoptions['showmaxanwers'] = (bool) $displayoptions['showmaxanwers'];
            // We need this for mustache tow work.
            if (!$this->displayoptions['showmaxanwers']) {
                unset($this->displayoptions['showmaxanwers']);
            }
        }

        // Number of places on the notification list, e.g. "(Benach. 4)".
        // If the argument is not set at all, the global setting of mod_booking decides.
        $shownotificationlist = col_availableplaces::normalize_bool_option($displayoptions['shownotificationlist'] ?? null);
        if (isset($shownotificationlist)) {
            $this->displayoptions['shownotificationlist'] = $shownotificationlist;
        }

        // Additional text to be displayed in col price.
        if (isset($displayoptions['additionalpricetext'])) {
            $this->displayoptions['additionalpricetext'] = true;
        }
    }

    /**
     * This function is called for each data row to allow processing of the
     * showdates value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing collapsible dates
     * @throws coding_exception
     */
    public function col_showdates($values) {
        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "musi_table function col_dates: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        // NOTE: Do not use $this->cmid and $this->context because it might be that booking options come from different instances!
        // So we always need to retrieve them via singleton service for the current booking option ($values->id).
        $optionid = $values->id;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        // If $settings->cmid is missing, we show the settings object in debug mode, so we can investigate what happens.
        if (empty($settings->cmid)) {
            $debugmessage = "musi_table function col_dates: ";
            $debugmessage .= "cmid is missing from settings object - settings: ";
            $debugmessage .= json_encode($settings);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $cmid = $settings->cmid;
        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        $ret = '';
        if ($this->is_downloading()) {
            $datestrings = dates_handler::return_array_of_sessions_datestrings($optionid);
            $ret = implode(' | ', $datestrings);
        } else {
            // Only use caching if enabled in settings.
            if (get_config('local_musi', 'musicachebookingoptionsettings')) {
                $lang = current_language();
                $cache = cache::make('mod_booking', 'bookingoptionsettings');
                $cachekey = $optionid;
                $bocache = $cache->get($cachekey);
                $lang = current_language();
                $bokey = "cachecolshowdates$lang";
            }
            if (
                !get_config('local_musi', 'musicachebookingoptionsettings')
                || !empty($settings->selflearningcourse)
                || !$ret = ($bocache->{$bokey} ?? false)
            ) {
                // Use the renderer to output this column.
                $data = new \mod_booking\output\col_coursestarttime($optionid, $booking);
                /** @var \mod_booking\output\renderer $output */
                $output = singleton_service::get_renderer('mod_booking');
                $ret = $output->render_col_coursestarttime($data);
                if (
                    empty($settings->selflearningcourse)
                    && get_config('local_musi', 'musicachebookingoptionsettings')
                    && !empty($bocache)
                ) {
                    $bocache->{$bokey} = $ret;
                    $cache->set($cachekey, $bocache);
                }
            }
        }
        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * bookedslots value: the slots the current user has booked for a slot booking option.
     *
     * @param object $values Contains object with all the values of record.
     * @return string the booked slots of the current user, empty for all other option types
     */
    public function col_bookedslots($values) {
        if (empty($values->id)) {
            return '';
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id);
        if ((int)($settings->type ?? MOD_BOOKING_OPTIONTYPE_DEFAULT) !== MOD_BOOKING_OPTIONTYPE_SLOTBOOKING) {
            return '';
        }

        // The slot branch of bookingoptions_wbtable::col_showdates renders the booked slots of the current user.
        // The output is user specific, so it must not be stored in the option settings cache like col_showdates does.
        return parent::col_showdates($values);
    }

    /**
     * This function is called for each data row to allow processing of the
     * invisible value. It's called 'invisibleoption' so it does not interfere with
     * the bootstrap class 'invisible'.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $invisible Returns visibility of the booking option as string.
     * @throws coding_exception
     */
    public function col_invisibleoption($values) {

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        if (!empty($settings->invisible)) {
            return get_string('invisibleoption', 'local_musi');
        } else {
            return '';
        }
    }

    /**
     * This function is called for each data row to allow processing of the
     * image value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string the image url as string
     * @throws dml_exception
     */
    public function col_image($values) {

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        if (empty($settings->imageurl)) {
            return null;
        }

        return $settings->imageurl;
    }

    /**
     * This function is called for each data row to allow processing of the
     * teacher value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $string Return name of the booking option.
     * @throws dml_exception
     */
    public function col_teacher($values) {

        // Render col_teacher using a template.
        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);
        // The flag "last" for the separator of the template is set by col_teacher.
        $data = new col_teacher($values->id, $settings);
        /** @var \local_musi\output\renderer $output */
        $output = singleton_service::get_renderer('local_musi');
        return $output->render_col_teacher($data);
    }

    /**
     * Returns the index of a user specific entry in the cache of a booking option.
     *
     * The rendered html does not only depend on the user we buy for, but also on the user who looks at it:
     * A cashier or a teacher buying for a student gets links and numbers the student must never see.
     * So both users are part of the index. Without buying for someone else, both are the same user.
     *
     * @param int $buyforuserid
     * @return string
     */
    private static function get_user_cache_index(int $buyforuserid): string {
        global $USER;
        return (int) $USER->id . '_' . $buyforuserid;
    }

    /**
     * This function is called for each data row to allow processing of the
     * price value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $string Return name of the booking option.
     * @throws dml_exception
     */
    public function col_price($values) {
        global $USER;
        if (
            isloggedin()
            && get_config('local_musi', 'musicachebookingoptionsanswers')
        ) {
            $cache = cache::make('mod_booking', 'bookingoptionsanswers');
            $cachekey = $values->id;
            $bacache = $cache->get($cachekey);
            $lang = current_language();
            // The rendered view has to be part of the key: the very same booking option produces a
            // different button per view (a modal opener in the cards view, an inline collapse in the
            // list views - see booking | turnoffmodals). Without it, [allekurseliste] and
            // [allekursekarten] would share one cache entry and whichever page is opened first wins.
            $bakey = "cachecolprice{$lang}_v" . $this->return_current_viewparam();
            $buyforuserid = !empty($this->foruserid) ? $this->foruserid : $USER->id;
            $user = singleton_service::get_instance_of_user($buyforuserid);
            $cacheindex = self::get_user_cache_index((int) $user->id);

            // This is our fast way out.
            // We store a user specific cache in the booking answer.
            if (
                !empty($bacache)
                && isset($bacache->{$bakey}[$cacheindex]['html'])
                && $bacache->{$bakey}[$cacheindex]['expirationtime'] > time()
            ) {
                return $bacache->{$bakey}[$cacheindex]['html'];
            }
        }

        // Render col_price using a template.
        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);
        $buyforuserid = !empty($this->foruserid) ? $this->foruserid : $USER->id;
        // Pass on the inline start page and the view which is actually rendered, exactly like the
        // parent does. Without the viewparam, mod_booking has to fall back to the view configured in
        // the booking instance, so the pre booking pages of a list shortcode ([allekurseliste]) of a
        // cards instance would wrongly open in a modal instead of inline (booking | turnoffmodals).
        $html = booking_bookit::render_bookit_button(
            $settings,
            $buyforuserid,
            $this->inlinestartpage,
            $this->return_current_viewparam()
        );

        if (get_config('local_musi', 'musicachebookingoptionsanswers') && !empty($bacache)) {
            $expirationseconds = get_config('local_musi', 'musicacheexpirationtimeinseconds');
            if (empty($expirationseconds) || $expirationseconds < 1) {
                // We use a default setting of one hour.
                $expirationseconds = 3600;
            }
            $bacache->{$bakey}[$cacheindex]['html'] = $html;
            $bacache->{$bakey}[$cacheindex]['expirationtime'] = time() + $expirationseconds;
            $cache->set($cachekey, $bacache);
        }
        if (isset($this->displayoptions['additionalpricetext']) && !empty($this->displayoptions['additionalpricetext'])) {
            $additionalpricetext = get_string('additionalpricetext', 'local_musi');
        } else {
            $additionalpricetext = '';
        }

        return $html . $additionalpricetext;
    }

    /**
     * This function is called for each data row to allow processing of the
     * receipt value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $string Return a link to the receipt (with icon and button)
     *                        or nothing if no receipt exists.
     * @throws dml_exception
     */
    public function col_receipt($values): string {
        global $OUTPUT;
        if (!class_exists('local_shopping_cart\shopping_cart')) {
            return '';
        }

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "musi_table function col_receipt: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $optionid = $values->id;

        // Use the "buyfor" user. So this works with cashier too.
        $user = price::return_user_to_buy_for();
        if (empty($user)) {
            return '';
        }
        $userid = $user->id;

        // Only use caching if enabled in settings.
        if (get_config('local_musi', 'musicachebookingoptionsanswers')) {
            $cache = cache::make('mod_booking', 'bookingoptionsanswers');
            $cachekey = $optionid;
            $bacache = $cache->get($cachekey);
            $bakey = "cachecolreceipt";
            // This is our fast way out.
            // We store a user specific cache in the booking answer.
            if (
                !empty($bacache)
                && isset($bacache->{$bakey}[$userid])
            ) {
                return $bacache->{$bakey}[$userid];
            }
        }

        $receipt = '';
        // Batch-loaded once for every option on the current page instead of one
        // query per rendered row (avoids an N+1 in receipt-bearing tables).
        $record = $this->get_latest_receipt_ledger((int) $optionid, (int) $userid);

        if (!empty($record)) {
            $url = new moodle_url(
                '/local/shopping_cart/receipt.php',
                [
                    'success' => 1,
                    'id' => $record->identifier,
                    'idcol' => 'identifier', // Use the identifier to create the receipt.
                    'userid' => $userid,
                    'paymentstatus' => $record->paymentstatus,
                ]
            );
            $labelstring = $record->paymentstatus == LOCAL_SHOPPING_CART_PAYMENT_CANCELED ?
                'cancelconfirmation' :
                'receipt';
            $icon = '<i class="fa fa-file-text-o" aria-hidden="true"></i>&nbsp;';
            $buttonclasses = 'musi-receipt-btn btn btn-secondary p-1 mt-2 mb-2 w-100';
            $receipt = html_writer::tag('a', $icon . get_string($labelstring, 'local_shopping_cart'), [
                'href' => $url->out(false),
                'target' => '_blank',
                'class' => $buttonclasses,
            ]);

            // For installments, we need to aggregate all receipts.
            $schistoryid = $record->schistoryid ?? 0;
            if (!empty($schistoryid) && $record->paymentstatus == LOCAL_SHOPPING_CART_PAYMENT_SUCCESS) {
                // Batch-loaded once per page (keyed by schistoryid) instead of one query per row.
                $additionalidentifiers = $this->get_installment_identifiers(
                    (int) $schistoryid,
                    (string) $record->identifier
                );
                if (!empty($additionalidentifiers)) {
                    $data = new stdClass(); // Data object to render installment receipts template.
                    $data->hasinstallments = true;
                    $data->installmentreceipturls[] = [
                        'identifier' => $record->identifier,
                        'installmentreceipturl' => $url,
                    ];
                    foreach ($additionalidentifiers as $additionalidentifier) {
                        $data->installmentreceipturls[] = [
                            'identifier' => $additionalidentifier,
                            'installmentreceipturl' => new moodle_url("/local/shopping_cart/receipt.php", [
                                'id' => $additionalidentifier,
                                'userid' => $userid,
                            ]),
                        ];
                    }
                    $data->buttonclasses = $buttonclasses;
                    $receipt = $OUTPUT->render_from_template(
                        'local_shopping_cart/installment_receipts',
                        $data
                    );
                }
            }
        }

        // After generating the link, we save it in user-specific cache.
        if (get_config('local_musi', 'musicachebookingoptionsanswers') && !empty($bacache)) {
            $bacache->{$bakey}[$userid] = $receipt;
            $cache->set($cachekey, $bacache);
        }
        return $receipt;
    }

    /**
     * Return the latest 'option' ledger record for a booking option and user.
     *
     * The records for every option currently on the page are fetched in a single
     * query the first time this is called for a given user and then served from
     * memory, so a receipt column costs one DB read per page instead of one per row.
     *
     * @param int $optionid booking option id (ledger itemid)
     * @param int $userid
     * @return \stdClass|null latest ledger row, or null if the user has none for this option
     */
    private function get_latest_receipt_ledger(int $optionid, int $userid): ?\stdClass {
        global $DB;

        if (!isset($this->receiptledgercache[$userid])) {
            // Option ids visible on the current page, plus the requested one as a fallback
            // (e.g. when the column is rendered outside the normal paged build).
            $optionids = [$optionid => $optionid];
            foreach (($this->rawdata ?? []) as $row) {
                if (!empty($row->id)) {
                    $optionids[(int) $row->id] = (int) $row->id;
                }
            }

            [$insql, $inparams] = $DB->get_in_or_equal($optionids, SQL_PARAMS_NAMED);
            $sql = "SELECT id, itemid, identifier, paymentstatus, schistoryid, timecreated
                      FROM {local_shopping_cart_ledger}
                     WHERE userid = :userid AND area = 'option' AND itemid $insql
                  ORDER BY timecreated DESC";
            $rows = $DB->get_records_sql($sql, ['userid' => $userid] + $inparams);

            $latest = [];
            foreach ($rows as $row) {
                // Ordered by timecreated DESC, so the first row seen per itemid is the latest.
                if (!isset($latest[(int) $row->itemid])) {
                    $latest[(int) $row->itemid] = $row;
                }
            }
            $this->receiptledgercache[$userid] = $latest;
        }

        return $this->receiptledgercache[$userid][$optionid] ?? null;
    }

    /**
     * Return the other successful-payment identifiers belonging to the same purchase
     * history (schistoryid) as a row's receipt, excluding the row's own identifier.
     *
     * Like the receipt lookup, this is batch-loaded once for every schistoryid present
     * on the current page (taken from the already-batched ledger records) and then
     * served from memory, so installment rows cost one DB read per page, not per row.
     *
     * @param int $schistoryid purchase history id of the row's receipt
     * @param string $ownidentifier the row's own identifier (excluded from the result)
     * @return string[] additional identifiers, newest first, deduplicated
     */
    private function get_installment_identifiers(int $schistoryid, string $ownidentifier): array {
        global $DB;

        if ($this->installmentidentifiercache === null) {
            // Collect the SUCCESS schistoryids present in the page's batched ledger records.
            $schistoryids = [];
            foreach ($this->receiptledgercache as $byoption) {
                foreach ($byoption as $rec) {
                    if (
                        !empty($rec->schistoryid)
                        && $rec->paymentstatus == LOCAL_SHOPPING_CART_PAYMENT_SUCCESS
                    ) {
                        $schistoryids[(int) $rec->schistoryid] = (int) $rec->schistoryid;
                    }
                }
            }

            $map = [];
            if (!empty($schistoryids)) {
                [$insql, $inparams] = $DB->get_in_or_equal($schistoryids, SQL_PARAMS_NAMED);
                $sql = "SELECT id, schistoryid, identifier
                          FROM {local_shopping_cart_ledger}
                         WHERE schistoryid $insql
                           AND identifier IS NOT NULL
                           AND paymentstatus = :paymentstatus
                      ORDER BY identifier DESC";
                $rows = $DB->get_records_sql(
                    $sql,
                    ['paymentstatus' => LOCAL_SHOPPING_CART_PAYMENT_SUCCESS] + $inparams
                );
                foreach ($rows as $row) {
                    $sid = (int) $row->schistoryid;
                    // Ordered by identifier DESC; keep first occurrence per value to dedupe (DISTINCT).
                    if (!isset($map[$sid]) || !in_array($row->identifier, $map[$sid], true)) {
                        $map[$sid][] = $row->identifier;
                    }
                }
            }
            $this->installmentidentifiercache = $map;
        }

        $identifiers = $this->installmentidentifiercache[$schistoryid] ?? [];

        // Exclude the row's own identifier (the caller adds it as a separate entry).
        return array_values(array_filter(
            $identifiers,
            static fn($identifier): bool => (string) $identifier !== $ownidentifier
        ));
    }

    /**
     * This function is called for each data row to allow processing of the
     * text value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $string Return name of the booking option.
     * @throws dml_exception
     */
    public function col_text($values) {

        $booking = singleton_service::get_instance_of_booking_by_bookingid($values->bookingid);
        $buyforuser = price::return_user_to_buy_for();

        if ($booking) {
            $url = new moodle_url('/mod/booking/optionview.php', ['optionid' => $values->id,
                                                                  'cmid' => $booking->cmid,
                                                                  'userid' => $buyforuser->id]);
        } else {
            $url = '#';
        }

        $title = $values->text;
        if (!empty($values->titleprefix)) {
            $title = $values->titleprefix . ' - ' . $values->text;
        }

        if (!$this->is_downloading()) {
            if (get_config('booking', 'openbookingdetailinsametab')) {
                // In this case, unset target blank to make sure, page opens in same tab.
                $title = "<div class='musi-table-option-title'><a href='$url'>$title</a></div>";
            } else {
                $title = "<div class='musi-table-option-title'><a href='$url' target='_blank'>$title</a></div>";
            }
        }

        return $title;
    }

    /**
     * This function is called for each data row to allow processing of the
     * description value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $ret the return string
     * @throws coding_exception
     */
    public function col_description($values) {

        // Run the description through the text filters (e.g. mediaplugin for embedded videos),
        // exactly like the detail view does. Otherwise raw <video> tags with YouTube URLs can't be played.
        $fulldescription = format_text($values->description);
        $ret = $fulldescription;

        if (!empty(get_config('local_musi', 'collapsedescriptionmaxlength'))) {
            // Use the renderer to output this column.
            $lang = current_language();
            $optionid = $values->id;

            $cachekey = "shortdescription$optionid$lang";
            $cache = cache::make($this->cachecomponent, $this->rawcachename);

            if (
                !$ret = $cache->get($cachekey)
            ) {
                $maxlength = (int) get_config('local_musi', 'collapsedescriptionmaxlength');
                $ret = $fulldescription;
                // Show collapsible for long descriptions.
                $shortdescription = strip_tags($ret, '<br>');
                if (strlen($shortdescription) > $maxlength) {
                    $ret =
                        '<div>
                            <a data-toggle="collapse" data-bs-toggle="collapse"
                                href="#collapseDescription' . $values->id . '" role="button"
                                aria-expanded="false" aria-controls="collapseDescription">
                                <i class="fa fa-info-circle" aria-hidden="true"></i>&nbsp;' .
                        get_string('showdescription', 'mod_booking') . '...</a>
                        </div>
                        <div class="collapse" id="collapseDescription' . $values->id . '">
                            <div class="card card-body border-1 mt-1 mb-1 me-3">' . $ret . '</div>
                        </div>';
                }

                $cache->set($cachekey, $ret);
            }
        }

        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * booking value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $coursestarttime Returns course start time as a readable string.
     * @throws coding_exception
     */
    public function col_bookings($values) {
        if (get_config('local_musi', 'musicachebookingoptionsanswers')) {
            $cache = cache::make('mod_booking', 'bookingoptionsanswers');
            $cachekey = $values->id;
            $bacache = $cache->get($cachekey);
            $lang = current_language();
            // The rendered html depends on the display options of the shortcode,
            // so two shortcodes with different options must not share the same cache entry.
            $nlkey = isset($this->displayoptions['shownotificationlist'])
                ? (int) $this->displayoptions['shownotificationlist']
                : 'default';
            $bakey = "cachecolbookings{$lang}_nl{$nlkey}";
            $user = price::return_user_to_buy_for();
            $cacheindex = self::get_user_cache_index((int) $user->id);

            // This is our fast way out.
            // We store a user specific cache in the booking answer.
            if (
                !empty($bacache)
                && isset($bacache->{$bakey}[$cacheindex])
            ) {
                return $bacache->{$bakey}[$cacheindex];
            }
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);
        $buyforuser = price::return_user_to_buy_for();

        $data = new col_availableplaces($values, $settings, $buyforuser);
        $data->apply_display_options($this->displayoptions);
        /** @var \mod_booking\output\renderer $output */
        $output = singleton_service::get_renderer('mod_booking');
        $html = $output->render_col_availableplaces($data);

        if (get_config('local_musi', 'musicachebookingoptionsanswers') && !empty($bacache)) {
            $bacache->{$bakey}[$cacheindex] = $html;
            $cache->set($cachekey, $bacache);
        }

        return $html;
    }

    /**
     * This function is called for each data row to allow processing of the
     * minanswers value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing the minanswers description and value
     * @throws coding_exception
     */
    public function col_minanswers($values) {
        $ret = null;
        if (!empty($values->minanswers)) {
            $ret = get_string('minanswers', 'mod_booking') . ": $values->minanswers";
        }
        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * location value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string location
     * @throws coding_exception
     */
    public function col_location($values) {

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        if (isset($settings->entity) && (count($settings->entity) > 0)) {
            $url = new moodle_url('/local/entities/view.php', ['id' => $settings->entity['id']]);
            // Full name of the entity (NOT the shortname). Reuses the shared mod_booking renderer so the
            // output is byte-identical to before for 1–2 levels and a breadcrumb only for 3+ (BC-6).
            $nametobeshown = \mod_booking\local\entities_tree_provider::render_location_name($settings->entity);

            return html_writer::tag('a', $nametobeshown, ['href' => $url->out(false)]);
        }

        return $settings->location;
    }

    /**
     * This function is called for each data row to allow processing of the
     * sports value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $sports Returns rendered sport.
     * @throws coding_exception
     */
    public function col_sport($values) {

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        if (isset($settings->customfields) && isset($settings->customfields['sport'])) {
            if (is_array($settings->customfields['sport'])) {
                return implode(", ", $settings->customfields['sport']);
            } else {
                return $settings->customfields['sport'];
            }
        }

        $context = context_module::instance($settings->cmid);

        // The error message should only be shown to admins.
        if (has_capability('moodle/site:config', $context)) {
            $message = get_string('youneedcustomfieldsport', 'local_musi');

            $message = "<div class='alert alert-danger'>$message</div>";

            return $message;
        }

        // Normal users won't notice the problem.
        return '';
    }

    /**
     * This function is called for each data row to allow processing of the
     * sportsdivision value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $sports Returns rendered sports division.
     * @throws coding_exception
     */
    public function col_sportsdivision($values) {
        // If sports division is missing, we return an empty string to avoid errors.
        if (empty($values->sportsdivision)) {
            return '';
        }
        if ($this->is_downloading()) {
            return $values->sportsdivision;
        }
        // For normal table, we show it as a link to sparten.php.
        return html_writer::link(new moodle_url('/local/musi/sparten.php'), $values->sportsdivision);
    }

    /**
     * This function is called for each data row to allow processing of the
     * booking option tags (botags).
     *
     * @param object $values Contains object with all the values of record.
     * @return string $sports Returns course start time as a readable string.
     * @throws coding_exception
     */
    public function col_botags($values) {

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        $botagsstring = '';

        if (isset($settings->customfields) && isset($settings->customfields['botags'])) {
            $botagsarray = $settings->customfields['botags'];
            if (!empty($botagsarray)) {
                if (!is_array($botagsarray)) {
                    $botagsarray = (array)$botagsarray;
                }
                foreach ($botagsarray as $botag) {
                    if (!empty($botag)) {
                        $botagsstring .=
                            "<span class='musi-table-botag rounded-sm bg-info text-light ps-1 pe-1 pb-0 pt-0 me-1'>
                            $botag
                            </span>";
                    } else {
                        continue;
                    }
                }
                if (!empty($botagsstring)) {
                    return $botagsstring;
                } else {
                    return '';
                }
            }
        }
        return '';
    }

    /**
     * This function is called for each data row to allow processing of the
     * associated Moodle course.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a link to the Moodle course - if there is one
     * @throws coding_exception
     */
    public function col_course($values) {

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);
        $ret = '';

        $moodleurl = new moodle_url('/course/view.php', ['id' => $settings->courseid]);
        $courseurl = $moodleurl->out(false);
        // If we download, we want to return the plain URL.
        if ($this->is_downloading()) {
            return $courseurl;
        }

        $buyforuser = price::return_user_to_buy_for();

        $answersobject = singleton_service::get_instance_of_booking_answers($settings);
        $status = $answersobject->user_status($buyforuser->id);

        $isteacherofthisoption = booking_check_if_teacher($values);

        if (!empty($settings->cmid)) {
            $context = context_module::instance($settings->cmid);
        } else {
            $context = $this->get_context();
        }

        if (
            !empty($settings->courseid)
            && (
                $status === 0 // MOD_BOOKING_STATUSPARAM_BOOKED.
                || has_capability('mod/booking:updatebooking', $context)
                || $isteacherofthisoption)
        ) {
            // The link will be shown to everyone who...
            // ...has booked this option.
            // ...is a teacher of this option.
            // ...has the system-wide "updatebooking" capability (admins).
            $gotomoodlecourse = get_string('tocoursecontent', 'local_musi');
            $ret = "<a href='$courseurl' target='_self' class='btn btn-primary p-1 mt-2 mb-2 w-100'>
                <i class='fa fa-graduation-cap fa-fw' aria-hidden='true'></i>&nbsp;&nbsp;$gotomoodlecourse
            </a>";
        }

        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * dayofweektime value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $dayofweektime String for date series, e.g. "Mon, 16:00 - 17:00"
     * @throws coding_exception
     */
    public function col_dayofweektime($values) {
        global $USER;
        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "musi_table function col_dayofweektime: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }
        if (get_config('local_musi', 'musicachebookingoptionsettings')) {
            $cache = cache::make('mod_booking', 'bookingoptionsettings');
            $cachekey = $values->id;
            $bocache = $cache->get($cachekey);
            $lang = current_language();
            $bokey = "cachecoldayofweektime$lang";

            // This is our fast way out.
            // We store a user specific cache in the booking option.
            if (
                !empty($bocache)
                && isset($bocache->{$bokey}[$USER->id])
            ) {
                return $bocache->{$bokey}[$USER->id];
            }
        }

        $ret = '';
        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);
        if (!empty($settings->dayofweektime)) {
            $ret = dates_handler::render_dayofweektime_strings($settings->dayofweektime, ' | ');
        }

        if (get_config('local_musi', 'musicachebookingoptionsettings') && !empty($bocache)) {
            $bocache->{$bokey}[$USER->id] = $ret;
            $cache->set($cachekey, $bocache);
        }

        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * courseendtime value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $courseendtime Returns course end time as a readable string.
     * @throws coding_exception
     */
    public function col_coursedates($values) {

        // Prepare date string.
        if ($values->coursestarttime != 0) {
            $returnarray[] = userdate($values->coursestarttime, get_string('strftimedatetime'));
        }

        // Prepare date string.
        if ($values->courseendtime != 0) {
            $returnarray[] = userdate($values->courseendtime, get_string('strftimedatetime'));
        }

        return implode(' - ', $returnarray);
    }

    /**
     * This function is called for each data row to add a link
     * for managing responses (booking_answers).
     *
     * @param object $values Contains object with all the values of record.
     * @return string $link Returns a link to report.php (manage responses).
     * @throws moodle_exception
     * @throws coding_exception
     */
    public function col_manageresponses($values) {
        global $CFG, $DB;

        // Link is empty on default.
        $link = '';

        $settings = singleton_service::get_instance_of_booking_option_settings($values->optionid, $values);
        $bookinganswers = singleton_service::get_instance_of_booking_answers($settings);

        if (booking_answers::count_places($bookinganswers->get_usersonlist()) > 0) {
            // Add a link to redirect to the booking option.
            $link = new moodle_url($CFG->wwwroot . '/mod/booking/report.php', [
                'id' => $values->cmid,
                'optionid' => $values->optionid,
            ]);
            // Use html_entity_decode to convert "&amp;" to a simple "&" character.
            if ($CFG->version >= 2023042400) {
                // Moodle 4.2 needs second param.
                $link = html_entity_decode($link->out(), ENT_QUOTES);
            } else {
                // Moodle 4.1 and older.
                $link = html_entity_decode($link->out(), ENT_COMPAT);
            }

            if (!$this->is_downloading()) {
                // Only format as a button if it's not an export.
                $link = '<a href="' . $link . '" class="btn btn-secondary">'
                    . get_string('bstmanageresponses', 'mod_booking')
                    . '</a>';
            }
        }
        // Do not show a link if there are no answers.

        return $link;
    }

    /**
     * This function is called for each data row to allow processing of the
     * "bookingopeningtime" value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing the booking opening time
     * @throws coding_exception
     */
    public function col_bookingopeningtime($values) {
        $bookingopeningtime = $values->bookingopeningtime;
        if (empty($bookingopeningtime)) {
            return '';
        }

        switch (current_language()) {
            case 'de':
                $renderedbookingopeningtime = date('d.m.Y, H:i', $bookingopeningtime);
                break;
            default:
                $renderedbookingopeningtime = date('M d, Y, H:i', $bookingopeningtime);
                break;
        }

        if ($this->is_downloading()) {
            $ret = $renderedbookingopeningtime;
        } else {
            $ret = get_string('bookingopeningtime', 'mod_booking') . ": " . $renderedbookingopeningtime;
        }
        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * "col_bookingclosingtime" value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing the booking closing time
     * @throws coding_exception
     */
    public function col_bookingclosingtime($values) {
        $bookingclosingtime = $values->bookingclosingtime;
        if (empty($bookingclosingtime)) {
            return '';
        }

        switch (current_language()) {
            case 'de':
                $renderedbookingclosingtime = date('d.m.Y, H:i', $bookingclosingtime);
                break;
            default:
                $renderedbookingclosingtime = date('M d, Y, H:i', $bookingclosingtime);
                break;
        }

        if ($this->is_downloading()) {
            $ret = $renderedbookingclosingtime;
        } else {
            $ret = get_string('bookingclosingtime', 'mod_booking') . ": " . $renderedbookingclosingtime;
        }
        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * "coursestarttime" value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing the course start time
     * @throws coding_exception
     */
    public function col_coursestarttime($values) {
        $coursestarttime = $values->coursestarttime;
        if (empty($coursestarttime)) {
            return '';
        }

        switch (current_language()) {
            case 'de':
                $renderedcoursestarttime = date('d.m.Y, H:i', $coursestarttime);
                break;
            default:
                $renderedcoursestarttime = date('M d, Y, H:i', $coursestarttime);
                break;
        }

        if ($this->is_downloading()) {
            $ret = $renderedcoursestarttime;
        } else {
            $ret = get_string('coursestarttime', 'mod_booking') . ": " . $renderedcoursestarttime;
        }
        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * "courseendtime" value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing the course end time
     * @throws coding_exception
     */
    public function col_courseendtime($values) {
        $courseendtime = $values->courseendtime;
        if (empty($courseendtime)) {
            return '';
        }

        switch (current_language()) {
            case 'de':
                $renderedcourseendtime = date('d.m.Y, H:i', $courseendtime);
                break;
            default:
                $renderedcourseendtime = date('M d, Y, H:i', $courseendtime);
                break;
        }

        if ($this->is_downloading()) {
            $ret = $renderedcourseendtime;
        } else {
            $ret = get_string('courseendtime', 'mod_booking') . ": " . $renderedcourseendtime;
        }
        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * responsiblecontact value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $string Return a link to the responsible contact's user profile.
     * @throws dml_exception
     */
    public function col_responsiblecontact($values) {
        $settings = singleton_service::get_instance_of_booking_option_settings($values->id);

        if (empty($settings->responsiblecontact)) {
            return '';
        }

        $contacts = [];
        foreach ($settings->responsiblecontactuser as $user) {
            if (empty($user)) {
                continue;
            }
            if (empty($user->firstname)) {
                debugging(
                    " musi_table function col_responsiblecontact:
                    firstname is missing for user with id $user->id in bookingoption $values->id ",
                    DEBUG_DEVELOPER
                );
                $user->firstname = '';
            }
            if (empty($user->lastname)) {
                debugging(
                    " musi_table function col_responsiblecontact:
                    lastname is missing for user with id $user->id in bookingoption $values->id ",
                    DEBUG_DEVELOPER
                );
                $user->lastname = '';
            }
            if (empty($user->email)) {
                debugging(
                    " musi_table function col_responsiblecontact:
                    email is missing for user with id $user->id in bookingoption $values->id ",
                    DEBUG_DEVELOPER
                );
                $user->email = '';
            }
            if (empty($user->firstname) && empty($user->lastname)) {
                continue;
            }

            $userstring = $user->firstname . ' ' . $user->lastname;
            if ($this->is_downloading()) {
                $contacts[] = $userstring . " (" . $user->email . ")";
            } else {
                $url = '';
                if (empty($settings->teacherids)) {
                    $settings->teacherids = [];
                }
                if (in_array($user->id, $settings->teacherids)) {
                    $url = new moodle_url('/mod/booking/teacher.php', ['teacherid' => $user->id]);
                } else {
                    $url = new moodle_url('/user/profile.php', ['id' => $user->id]);
                }
                $contacts[] = html_writer::link($url, $userstring);
            }
        }

        if (empty($contacts)) {
            return '';
        }

        return get_string('responsible', 'mod_booking') . ':&nbsp;' . implode(',&nbsp;', $contacts);
    }

    /**
     * This function is called for each data row to allow processing of the
     * "attachment" value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing a link to the attachment
     * @throws coding_exception
     */
    public function col_attachment($values) {
        return booking_option::render_attachments($values->id, 'local-musi-bookingoption-attachments d-block col-md-auto mb-3');
    }

    /**
     * This function is called for each data row to allow processing of the
     * action button.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $action Returns formatted action button.
     * @throws moodle_exception
     * @throws coding_exception
     */
    public function col_action($values) {
        global $USER;

        // The menu is not cached. What a user sees in it depends on roles and capabilities, which change
        // independently of the booking option, so a cache per option and user would show an outdated menu.
        $booking = singleton_service::get_instance_of_booking_by_bookingid($values->bookingid);

        $data = new stdClass();

        $data->optionid = $values->id;
        $data->componentname = 'mod_booking';
        $data->cmid = $booking->cmid;

        // We will have a number of modals on this site, therefore we have to distinguish them.
        // This is in case we render modal.
        $data->modalcounter = $values->id;
        $data->modaltitle = $values->text;

        $buyforuser = price::return_user_to_buy_for();

        $data->userid = $buyforuser->id;

        $data->showcancel = null;
        $data->showundocancel = null;

        $bosettings = empty($values->id)
            ? null
            : singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        if (!empty($bosettings->cmid)) {
            // NOTE: The options of a shortcode can come from different booking instances,
            // so the context is always the one of the booking option of this row.
            $context = context_module::instance($bosettings->cmid);

            // The same rules as in the menu of view.php (bookingoptions_wbtable::col_action of mod_booking).
            // "Own" means: the user is a teacher of the option.
            $canupdate = has_capability('mod/booking:updatebooking', $context);
            $isteacher = booking_check_if_teacher($values);
            $islimitededitor = $isteacher && has_capability('mod/booking:limitededitownoption', $context);
            $canviewreports = has_capability('mod/booking:viewreports', $context);

            // Edit the booking option.
            $allowedit = $canupdate || $islimitededitor
                || ($isteacher && has_capability('mod/booking:editownoption', $context));
            if ($allowedit && isset($bosettings->editoptionurl)) {
                $data->editoptionurl = $this->add_return_url($bosettings->editoptionurl);
            }

            // Send e-mail to all booked users.
            $allowsendmail = get_config('booking', 'teachersallowmailtobookedusers') && (
                $canupdate || $islimitededitor
                || ($isteacher && has_capability('mod/booking:sendmailownoption', $context))
            );
            if ($allowsendmail) {
                $mailtolink = booking_option::get_mailto_link_for_partipants($values->id);
                if (!empty($mailtolink)) {
                    $data->sendmailtoallbookedusers = true;
                    $data->mailtobookeduserslink = $mailtolink;
                }
            }

            // The simplified availability menu.
            if ($allowedit && has_capability('local/musi:editavailability', $context)) {
                $data->editavailability = true;
            }

            // Manage bookings and Bookings tracker.
            $canmanagebookings = $canviewreports || $canupdate || $islimitededitor
                || ($isteacher && has_capability('mod/booking:managebookingsownoption', $context));
            if ($canmanagebookings && isset($bosettings->manageresponsesurl)) {
                $data->manageresponsesurl = $bosettings->manageresponsesurl;
                if (get_config('booking', 'bookingstracker')) {
                    $data->bookingstrackerurl = $bosettings->bookingstrackerurl;
                }
            }

            // Teacher substitutions (optiondates-teachers-report).
            // The capabilities are the ones that optiondates_teachers_report.php itself requires.
            $caneditteachers = $canviewreports || $canupdate || $islimitededitor
                || ($isteacher && has_capability('mod/booking:editteachersownoption', $context));
            if ($caneditteachers && isset($bosettings->optiondatesteachersurl)) {
                $data->optiondatesteachersurl = $bosettings->optiondatesteachersurl;
            }

            // Duplicate the booking option. The form opens on a new option (-1) and copies this one.
            $canduplicate = $canupdate
                || ($isteacher && has_capability('mod/booking:duplicateownoption', $context));
            if ($canduplicate) {
                $duplicateurl = new moodle_url('/mod/booking/editoptions.php', [
                    'id' => $bosettings->cmid,
                    'optionid' => -1,
                    'copyoptionid' => $values->id,
                    'returnto' => 'url',
                    'returnurl' => $this->baseurl->out(),
                ]);
                $data->duplicateoptionurl = $duplicateurl->out(false);
            }

            // Cancel the booking option.
            if (has_capability('local/shopping_cart:cashier', $context)) {
                // Cashiers cancel the shopping cart way (with credits), no matter if there is a price.
                $this->add_cancel_link_for_cashier($data, $values);
            } else if (
                $isteacher
                && has_capability('mod/booking:cancelownoption', $context)
                && !$this->option_has_price((int)$values->id)
            ) {
                // In the M:USI lists, teachers may only cancel their own options when nobody paid for them:
                // an option with a price is cancelled by cashiers only, as the money has to be given back.
                $this->add_cancel_link_without_price($data, $values);
            }
        }

        // The gear is only rendered when the menu has at least one entry.
        $data->showmenu = !empty($data->editoptionurl)
            || !empty($data->sendmailtoallbookedusers)
            || !empty($data->editavailability)
            || !empty($data->manageresponsesurl)
            || !empty($data->optiondatesteachersurl)
            || !empty($data->duplicateoptionurl)
            || !empty($data->showcancel)
            || !empty($data->showundocancel);

        /** @var \local_musi\output\renderer $output */
        $output = singleton_service::get_renderer('local_musi');
        $html = $output->render_musi_bookingoption_menu($data);

        // Prepend the star toggle.
        // Wrap both in a flex container so star and gear appear side by side.
        if (isloggedin() && !isguestuser() && $this->showfavoritestoggle) {
            $isfavorite = booking_option::user_has_favorite($USER->id, $values->id);
            $favoritestoggle = $this->render_toggle_favorite_action_button(
                $values->id,
                $USER->id,
                $isfavorite,
                'text-primary'
            );
            $html = '<div class="d-flex align-items-center justify-content-end">' . $favoritestoggle . $html . '</div>';
        }

        return $html;
    }

    /**
     * Whether a booking option costs something: one of its price categories has a price above zero.
     * The price category of the current user does not matter - a teacher may have a free category
     * while the participants paid.
     *
     * @param int $optionid
     * @return bool
     */
    private function option_has_price(int $optionid): bool {
        foreach (price::get_prices_from_cache_or_db('option', $optionid) as $price) {
            if ((float)(((array)$price)['price'] ?? 0) > 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * Adds the menu entry for cashiers to cancel a booking option (or to undo the cancelling).
     * Cancelling goes the shopping cart way, so the booked users get their credits.
     *
     * @param stdClass $data the data for the menu template
     * @param object $values the record of the booking option
     * @return void
     */
    private function add_cancel_link_for_cashier(stdClass $data, $values): void {
        // If booking option is already cancelled, we want to show the "undo cancel" button instead.
        if ($values->status == 1) {
            $data->showundocancel = true;
            $data->undocancellink = html_writer::link(
                '#',
                '<i class="fa fa-undo fa-fw" aria-hidden="true"></i> ' .
                get_string('undocancelthisbookingoption', 'mod_booking'),
                [
                    'class' => 'dropdown-item undocancelallusers',
                    'data-id' => $values->id,
                    'data-componentname' => 'mod_booking',
                    'data-area' => 'option',
                    'onclick' =>
                        "require(['mod_booking/confirm_cancel'], function(init) {
                            init.init('" . $values->id . "', '" . $values->status . "');
                        });",
                ]
            );
            return;
        }
        // Else we show the default cancel button.
        $data->showcancel = true;
        $data->cancellink = html_writer::link(
            '#',
            '<i class="fa fa-ban fa-fw" aria-hidden="true"></i> ' .
            get_string('cancelallusers', 'mod_booking'),
            [
                'class' => 'dropdown-item cancelallusers',
                'data-id' => $values->id,
                'data-componentname' => 'mod_booking',
                'data-area' => 'option',
                'onclick' =>
                    "require(['local_shopping_cart/menu'], function(menu) {
                        menu.confirmCancelAllUsersAndSetCreditModal('" . $values->id . "', 'mod_booking', 'option');
                    });",
            ]
        );
    }

    /**
     * Adds the menu entry to cancel a booking option without a price (or to undo the cancelling)
     * with the confirmation modal of mod_booking. The modal checks the capability again on submit.
     *
     * @param stdClass $data the data for the menu template
     * @param object $values the record of the booking option
     * @return void
     */
    private function add_cancel_link_without_price(stdClass $data, $values): void {
        $iscancelled = $values->status == 1;
        $link = html_writer::link(
            '#',
            '<i class="fa ' . ($iscancelled ? 'fa-undo' : 'fa-ban') . ' fa-fw" aria-hidden="true"></i> ' .
            get_string($iscancelled ? 'undocancelthisbookingoption' : 'cancelthisbookingoption', 'mod_booking'),
            [
                'class' => 'dropdown-item ' . ($iscancelled ? 'undocancelownoption' : 'cancelownoption'),
                'data-id' => $values->id,
                'onclick' =>
                    "require(['mod_booking/confirm_cancel'], function(init) {
                        init.init('" . (int)$values->id . "', '" . (int)$values->status . "');
                    }); return false;",
            ]
        );
        if ($iscancelled) {
            $data->showundocancel = true;
            $data->undocancellink = $link;
        } else {
            $data->showcancel = true;
            $data->cancellink = $link;
        }
    }

    /**
     * Override wunderbyte_table function and use own renderer.
     *
     * @return void
     */
    public function finish_html() {
        $table = new \local_wunderbyte_table\output\table($this);
        /** @var \mod_booking\output\renderer $output */
        $output = singleton_service::get_renderer('mod_booking');
        echo $output->render_bookingoptions_wbtable($table);
    }

    /**
     * Add return URL.
     *
     * @param string $urlstring
     * @return string
     */
    private function add_return_url(string $urlstring): string {

        $returnurl = $this->baseurl->out();

        $urlcomponents = parse_url($urlstring);

        parse_str($urlcomponents['query'], $params);

        $url = new moodle_url(
            $urlcomponents['path'],
            array_merge(
                $params,
                [
                'returnto' => 'url',
                'returnurl' => $returnurl,
                ]
            )
        );

        return $url->out(false);
    }
}
