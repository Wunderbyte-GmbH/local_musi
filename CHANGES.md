* Improvement: Shortcodes: the pages of this plugin that render a shortcode themselves show no warning about the missing shortcode password. "All courses" (allekurse.php), "My courses" (meinekurse.php), "My favorites" (meinefavoriten.php) and the sports page (sparten.php) have their shortcodes in the code, nobody typed them into a text and there is no place to add the password to them. They render their shortcode as trusted (shortcodes_handler::render_trusted() of mod_booking), so they will also keep working when the password becomes mandatory. The plugin now requires mod_booking 2026121602. The parameters "all" and "favorites" of allekurse.php only accept letters and digits now: they become arguments of the shortcode, and with a "]" in the URL the shortcode could be closed and another one started.
* Test: shortcodes_password_warning_test: a shortcode rendered by a page of the plugin shows no warning, the same shortcode in a text does.
* Improvement: Shortcodes: using the shortcodes of this plugin without the shortcode password of mod_booking is deprecated. For security reasons, future versions will only render shortcodes that are used with the argument "password". Nothing changes for now except for a warning: a warning with a link to the setting is shown directly above the output of every shortcode of this plugin that is used without the shortcode password (setting "Password" in the section "Shortcode settings" of mod_booking, booking | shortcodespassword), e.g. "You are currently using the shortcode [allcourseslist] here without a password. [...] Please set a shortcode password and use it in all shortcodes, e.g. [allcourseslist password="my$passw0rd"]." Only users who can change the plugin settings (moodle/site:config) see it. The shortcodes are rendered as before, with or without the password, also when a shortcode password is set. The shortcodes [newslettersubscribe] and [newsletterunsubscribe] are exempt and show no warning. The plugin now requires mod_booking 2026121601, the version that has the warning.
* Test: New PHPUnit test shortcodes_password_warning_test: admins see the warning above the shortcode when no shortcode password is set or when the shortcode does not have it, the shortcode is rendered in both cases, there is no warning with the right password and none for other users. [newslettersubscribe] and [newsletterunsubscribe] show no warning.
* Bugfix: The capabilities for own booking options of mod_booking (editownoption, sendmailownoption, editteachersownoption, duplicateownoption, cancelownoption) had no effect on the gear menu of the course shortcodes ([allekurseliste], [meinekurseliste], ...), although the menu on the page of the booking instance worked. The gear was only rendered together with the link to the teacher substitutions, which was bound to the capabilities for the reports, so the entries of the other capabilities were computed and then not shown. The gear is now shown as soon as the menu has at least one entry.
* Bugfix: The link to the teacher substitutions in the gear menu is shown to teachers with editteachersownoption. Teachers who only have managebookingsownoption do not get it any more: the page behind it refused them.
* Bugfix: The gear menu of the course shortcodes was cached per user when "Activate booking options caching of M:USI tables" was on, so a capability that was given to a role did not show until the booking option was saved. The menu is not cached any more.
* Improvement: New entry "Duplicate this booking option" in the gear menu of the course shortcodes, for users with updatebooking and for teachers of the option with duplicateownoption.
* Improvement: Teachers with cancelownoption can cancel their own booking options (and undo the cancelling) in the gear menu of the course shortcodes when the option has no price. Options with a price are cancelled by cashiers only, as before.
* Test: New PHPUnit test musi_table_col_action_test: every capability for own booking options shows the gear with its entry to the teacher of the option and to nobody else, cancelownoption only cancels options without a price, and a new capability takes effect with the cache of the M:USI tables turned on.

## Version 1.2.0 (2026120900)
* Bugfix: The course shortcodes ([allekurseliste], [allekursekarten], ...) took the id of another user from the URL (`?userid=`) without a check, so the list was rendered from the perspective of this user and the shopping cart was switched to them. The id of another user is now only used when the current user is a cashier (local/shopping_cart:cashier). Capabilities for booking other users (bookforothers, bookmyteam) are not enough. For everybody else the id in the URL is ignored.
* Bugfix: The observer for updated booking options takes the course module from the option. The event can come from the context of another booking instance (e.g. while an option is moved), which led to the option being loaded with the wrong course module.
* Test: New PHPUnit test shortcodes_actforuser_test: the id of another user in the URL is ignored for regular users, for users who may book for others and for team bookers, and used for cashiers. The shopping cart keeps buying for the logged in user when the id is ignored.
* Requires mod_booking 10.2.0 (2026120900), local_wunderbyte_table 3.4.0 (2026120900), local_shopping_cart 2.2.3 (2026120900), local_entities 0.5.8 (2026120300) and theme_musi 3.0.0 (2026120900) or newer: the dependencies were raised to the current releases. local_wunderbyte_table 3.3.9 or newer is needed for the fix above: the check of the id in the URL is done by `actforuser::get_foruserid()`, which takes the capabilities for acting for another user since this version. With an older version the id would be used without a check.

## Version 1.1.1 (2026112500)
* Improvement: The column "teacher" of the course shortcodes takes the flag for the separator between the teachers from mod_booking instead of computing it itself. Nothing changes in the display (one icon, names separated by ", ").
* Test: New PHPUnit test teachers_order_test: [allekurseliste] and [allekursekarten] show the teachers of a booking option in the order that is set in the option form of mod_booking (Booking PRO, new field "Order of teachers"), and sorted by name without an order. No change in local_musi was needed, the order comes with the teachers of mod_booking.
* Requires mod_booking 10.1.1 (2026112500) or newer: the column "teacher" relies on the flag for the separator that mod_booking passes to the templates. The dependency on local_wunderbyte_table was raised to its current release 3.3.8 (2026112500).

## Version 1.1.0 (2026112000)
* New feature: New shortcode argument fulltextsearchcolumns for the course shortcodes (e.g. [allekurseliste fulltextsearchcolumns="keywords"]) to add columns of booking options or booking customfields (by shortname, comma separated) to the full text search. This makes it possible to keep search terms in a customfield like "keywords" that is not displayed but found by the search. The columns are searched in addition to the standard search columns (course number, name, sports division, sport, location, teachers, tags), setting the argument implicitly enables the search and unknown columns are ignored. Until now the argument was only known to the shortcodes of mod_booking and silently ignored by local_musi.
* Improvement: The search results of all course shortcodes ([allekurseliste], [allekursekarten], [allekursegrid], [meinekursekarten], [meinekurseliste], [meinefavoriten], [trainerkursekarten], [kontaktpersonkursekarten]) are always ordered by course number (titleprefix) and name (text) first: hits in the course number come first, then hits in the name, then all other hits. Until now this needed the argument priority="titleprefix,text" on every shortcode. Columns of the argument priority (e.g. priority="customfield1") are appended after these two, they can no longer take precedence over course number and name.
* Improvement: The sports division is written right away when a booking option is saved in its form, not only by the nightly task. An emptied sports division is filled in again. A sports division which does not match the sport is replaced and the user gets a warning on the next page ("The sports division ... does not match the sport of the course ... and has been replaced by ..."). The task stays in charge of everything not saved in the form (imports, renamed or moved sport pages).
* Improvement: A booking option has exactly one sports division. If its sports belong to different sports divisions, a stored sports division is kept as long as it is one of them, otherwise the first one in the order of the sections is written.
* Improvement: The task add_sports_division only saves booking options whose sports division actually changes and only purges the booking option caches when something was saved. Until now every booking option with a sport was saved again every night.
* Improvement: The check of the columns of the shortcode argument fulltextsearchcolumns is no longer a copy of the code of mod_booking, local_musi calls booking::get_valid_fulltextsearchcolumns() instead. The behaviour of the argument is unchanged.
* Improvement: New documentation in the folder docs, linked from the README: docs/search.md explains for all course shortcodes in which columns the search looks (arguments search and fulltextsearchcolumns) and in which order the results are shown (course number and name first, then the columns of the argument priority).
* Bugfix: Moodle 5.3: the web service local_musi_get_all_itemids uses the core_external\* classes instead of the deprecated global external_* classes (MDL-81225). Before, pages that describe every web service (Site administration > Server > Web services > API documentation, the test client) showed the developer notice "Class 'external_api' has been renamed for the autoloader and is now deprecated" for this class, which also failed Behat scenarios visiting these pages.
* Bugfix: The search of the course shortcodes ([allekurseliste], [allekursekarten], [allekursegrid], [meinekursekarten], ...) found courses by the user id of their teachers and by technical terms: a search for "81" listed every course of the teacher with the user id 81, also courses like "8071 - Lauf ABC" that do not contain "81" anywhere. The search read the column teacherobjects, which holds the teachers as JSON. Teachers are now searched in the column teachernames of mod_booking, which only holds their names, so they are found by first name and last name in any order and by nothing else.
* Bugfix: The sports division (customfield sportsdivision) of a booking option was not filled in when the sport (customfield sport) is chosen in a dropdown: the scheduled task "Add sport divisions to sports" (add_sports_division) compared the name of the sport page with the raw value stored for the customfield, which is the name only for a text field holding exactly one sport. A dropdown menu (select) stores the number of the chosen entry and fields with multiple choice store all chosen sports in one value, so these booking options were never found and an emptied sports division stayed empty. The stored value is now translated into the names of the sports with the field controller of the customfield and every single sport of a multiple choice is found.
* Bugfix: Only the customfield sport of mod_booking booking options is read for the sports division. A customfield with the shortname sport of another component (e.g. a course customfield) could be mistaken for it, because the query did not check component and area.
* Test: The PHPUnit test sportsdivision_test covers the customfield type dynamic (customfield_dynamic) for the customfield sport, too, as dropdown and as dropdown with multiple choice. Until now only text, select and dynamicformat were tested, although sites use customfield_dynamic for the sport. The test cases are skipped where customfield_dynamic is not installed.
* Test: The PHPUnit test sportsdivision_test failed in the GitHub actions with "Field type dynamicformat not found", because the plugin customfield_dynamicformat was not installed there. The workflow installs it now, and the test cases that need a customfield type which is not installed are skipped instead of failing, as customfield_dynamicformat is no dependency of local_musi.
* Test: New PHPUnit test webservice_classes_test describes every function of db/services.php in a separate process and fails when loading its class raises a debugging notice.
* Test: The new PHPUnit test upgrade_savepoints_test checks the version numbers in db/upgrade.php: every step ends with the savepoint of its own number and the numbers only go up, the highest step is not above the plugin version, and steps that are not part of the last release (the git tag with the highest plugin version) have a number above it. The last check needs the git tags and is skipped without them.
* Test: PHPUnit test for the search by teacher of [allekurseliste] (names are found, user ids and the keys of the JSON are not).
* Test: PHPUnit test for the default priority of all course shortcodes and for columns of the argument priority being appended to it.
* Test: PHPUnit test and Behat feature for the sports division (changed sport with emptied sports division for a text, select and dynamicformat field incl. multiple choice, several sports per booking option, warning for a sports division not matching the sport, sports without a page, customfield sport of another component, no writes when nothing changed, site without sport pages is left alone).
* Test: PHPUnit test for the shortcode argument fulltextsearchcolumns of [allekurseliste] (search with and without the keywords customfield, implicit enabling of the search, invalid columns).
* Requires mod_booking 10.1.0 (2026112000) or newer: the search by teacher relies on the new column teachernames of the booking options SQL, and the argument fulltextsearchcolumns on the new method booking::get_valid_fulltextsearchcolumns().

## Version 1.0.9 (2026110300)
* Improvement: The course views of the user ([meinekursekarten], [meinekurseliste]) show the booked time slots of a slot booking option (new column bookedslots). All active bookings of the user on the option are listed, so slots bought in several purchases appear together. The column is shown independently of the setting musishortcodesshowoptiondates and stays empty for all other option types. At the cashier the slots of the selected buyer are shown, not the ones of the logged-in cashier.
* Improvement: The argument prefixfilter=1 of the course list shortcodes ([allekurseliste], [allekursekarten], [allekursegrid]) gives a from-to filter on the course number (titleprefix) instead of an exact match. Only the digits of a prefix are compared.
* Bugfix: Videos embedded in the description of a booking option are playable in the list and card shortcodes. The description is now run through the text filters (for example the multimedia plugins filter), exactly like on the detail page, instead of being output as raw html.
* Requires mod_booking 2026093005 or newer: the booked slots column relies on mod_booking rendering the slots of the selected buyer at the cashier.

## Version 1.0.8 (2026100200)
* New Feature: Moodle 5.2 support.
* New Feature: meinekurse.php lists the courses of the user as responsible contact (new shortcode [kontaktpersonkursekarten]).
* Improvement: The number of places on the notification list can be shown in the column of available places (shortcode argument shownotificationlist).
* Improvement: Follows the split of mod/booking:addeditownoption into smaller capabilities.
* Improvement: Performance - the receipt column loads the ledger entries of all rows at once instead of one query per row.
* Bugfix: The sections "courses I teach" and "courses I am responsible contact for" on meinekurse.php are only shown when the user has booking options in the current booking instance; the archive still lists all booking instances.
* Bugfix: The cached html of the columns of available places and of the price is kept per viewer, so a student no longer gets the html a cashier rendered while buying for them.

## Version 1.0.7 (2026073000)
* New Feature: Treefilter for entities.
* Improvement: Accessibility (WCAG) for the [sparten] shortcode: the sports category and sport accordion toggles are now keyboard-operable buttons inside ARIA headings (divs with role="heading" and aria-level, so no h1-h6 tags are used and the heading sizes stay exactly as before), aria-expanded reflects the actual initial state, the substitution pool collapses got unique IDs (the category-level "mail problems" link toggled the wrong element before), substitution teacher tables got proper column headers for screen readers and decorative icons are hidden from assistive technology.
* Bugfix: The card shortcode ([allekursekarten]) now reports the cards view to mod_booking, so that the site setting "Turn off modals" (booking | turnoffmodals) keeps using modals there - it is only supported by the list shortcodes like [allekurseliste].
* Bugfix: The site setting "Turn off modals" (booking | turnoffmodals) now works in the list shortcodes ([allekurseliste], [meinekurseliste], ...). Three things prevented it: musi_table passed neither the inline start page nor the rendered view on to mod_booking, so the view configured in the booking instance decided and a cards instance kept opening modals; the list row template was missing the mod-booking-row class the inline pre booking pages are appended to, so they were never loaded; and the cached button HTML was not keyed by the rendered view, so a list and a cards shortcode of the same booking option shared one cache entry and whichever page was opened first won.
* Bugfix: The grid shortcode ([allekursegrid]) now reports the cards view to mod_booking as well - a grid entry is as narrow as a card and cannot host the inline pre booking pages either.

## Version 1.0.6 (2026070300)
* Improvement: Better color contrasts.
* Improvement: Accessibility - Add aria-label for gear.
* Bugfix: Fix incomplete PHPDoc parameters.
* Bugfix: Kostenstelle auch bei manuellen Nachbuchungen verfügbar machen und nicht customfield nicht mehr hardcoden.
* Bugfix: Show countlabel of tables also when filters find no records.

## Version 1.0.5 (2026060300)
* Improvement: Add Support for Apple Pay (AP) and Google Pay (GP).
* Improvement: Lots of fixes for better accessibility.
* Bugfix: Add missing definition string for Shortcode meinefavoriten (shortcodeslistofmyfavoritesascards).

## Version 1.0.4 (2026043000)
* New feature: My favorites.
* Improvement: Right padding for action column (for favorites toggle / star icon).
* Improvement: Neue Capability: local/musi:wettkampf.
* Improvement: Add bookings tracker to dropdown menu.
* Improvement: Add "My favorites" to meinekurse.php.

## Version 1.0.3 (2026032600)
* Improvement: Param all=true für [allekurseliste] shortcode und Hinweis bei leeren Semestern auf meinekurse.php (MUSI-856).
* Improvement: Get rid of legacy code for moodleversionminfourtwo CSS stylings.

## Version 1.0.2 (2026020500)
* Bugfix: Correctly hide expired options.
* Bugfix: Fallback if additionalpricetext isn't set.
* Bugfix: Use arg_is_true helper function instead of !empty check.
* Bugfix: Increase wunderbyte table dependency (for security hotfix).

## Version 1.0.1 (2026010700)
* Improvement: Add entities cache.

## Version 1.0.0 (2025121000)
* Bugfix: Check whether the user is logged in when musicachebookingoptionsanswers is enabled.
* Bugfix: Fix buyforuser.
* Improvement: Set data-encodedtable attribute on table rendering.
* Improvement: Add available places filter from mod_booking to the MUSI shortcodes.
* Improvement: Make sure get_options_filter_sql is called after setting up sortable columns in MUSI shortcodes.
* Improvement: Overriding of countlabel not necessary anymore; now turned on by default in Booking.
* Improvement: Use actforceruser::get_foruserid to get user ID from argument or optional parameter.
* Improvement: Get paramforuserid as an argument from shortcode to extract user ID from URL.
* Improvement: Replace standard filter with custom field filter.
* Tests: Add a new PHPUnit test to check the sorting of shortcodes in infinite scroll.

## Version 0.9.31 (2025111000)
* Improvement: Receipt column in MUSI table now also supports dropdown for multiple installments receipts.

## Version 0.9.30 (2025110300)
* New feature: Show receipt in MUSI mycourses [meinekurseliste] table and cache them.
    Receipts can be turned on/off with argument "showreceipts".
* Improvement: Show responsiblecontact before teachers.
* Improvement: Changes to make local_musi ready for Moodle 5.
* Bugfix: Arg for invisible options.
* Bugfix: Fix SQL to include space and right brackets to work with filters.
* Bugfix: Several fixes for musi shortcodes.

## Version 0.9.29 (2025103000)
* Improvement: Enable noinvisible arg for shortcode to display visible options only, regardless of capabilities.
* v0Improvement: Only display prefixfilter when arg is set.

## Version 0.9.28 (2025101600)
* New feature: Added filter to search for titleprefix.
* New feature: Shortcode für multiple CMIDs.
* Improvement: Remove description from fulltextsearch.
* Improvement: Added edit button based on capabilities.
* Bugfix: Includeoptions now works for shortcodes with multiple CMIDs.

## Version 0.9.27 (2025091700)
* Improvement: Caching of descriptions for better performance.
* Improvement: Fallback for argument in shortcode.
* Improvement: Dashboard Block Region.
* Improvement: Retrieve user information more efficiently.
* Improvement: Add caching for col_price & col_action.
* Improvement: Add caching for col_bookings and col_dayofweektime.
* Improvement: Add caching for col_showdates.
* Improvement: New settings to turn musi tables caches on/off.
* Improvement: Add cache expiration time.
* Improvement: Expiration for col_price.
* Bugfix: Fix musi_table.
* Bugfix: Don't set ba cache without proper constructor.
* Bugfix: Avoid reading on empty.
* Bugfix: Fix table prefix in task to hide expired options.
* Bugfix: Disable musi table caches by default and store col_showdates in options cache.

## Version 0.9.26 (2025090100)
* Bugfix: Correctly apply includeoptions arg in shortcodes.

## Version 0.9.25 (2025080400)
* New feature: Support multiple dayofweektime strings.

## Version 0.9.24 (2025072400)
* Improvement: Possiblity to disable scrolling of tables
* Bugfix: Better display of debug message for col_responsible contact
* Bugfix: Disable scrolling to tables in meinekurse.php

## Version 0.9.23 (2025072400)
* Bugfix: Fix display of multiple responsible contacts in MUSI table.

## Version 0.9.22 (2025071600)
* Bugfix: Renderer changed to mod_booking for the column booking in musi table.

## Version 0.9.21 (2025062400)
* New feature: Show extra info within dates list.
* Improvement: Use new teachers selector also in substitutions pool.

## Version 0.9.20 (2025061100)
* Accessibility: Remove span from infolist.
* Bugfix: Only allow to select actually existing and visible instance for shortcodessetinstance setting.

## Version 0.9.19 (2025052000)
* Bugfix: Fix for increasing gap between filter and content.
* Improvement: Refactored shortcodes for better code quality.

## Version 0.9.18 (2025032500)
* Improvement: Added support for multiple custom field values in shortcodes.

## Version 0.9.17 (2025030500)
* Improvement: Migrate userinformation shortcode to shopping cart.

## Version 0.9.16 (2025022400)
* Bugfix: Fix sorting, duplicates and several bugs with substitutions pool.
* Bugfix: Cost center must come from ledger - as installments are not stored in shopping_cart_history.

## Version 0.9.15 (2025012300)
* Improvement: Add new filter for bookable options and new searchfield for free places.
* Improvement: Filter and sorting for bookable/free places as settings to be turned on or off.

## Version 0.9.14 (2025012200)
* Improvement: Add 'includeoptions' argument in shortcode.
* Bugfix: Display substitution pool teachers not duplicated (Wunderbyte-GmbH/moodle-mod_booking#802).
* Bugfix: Free places sorting not yet ready - so commented it out.
* Bugfix: Missing empty check for additional params.

## Version 0.9.13 (2024121800)
* New feature: Add ical export to meinekurse.php (#16).
* Improvement: Automatically fill my courses archive and add posibility to exclude instances (#16).
* Bugfix: Decision from Dec.11th: Do not show merchantref in SAP files (might be too long).

## Version 0.9.12 (2024120500)
* Improvement: Make sure we apply format_string to keys and values, so we can use mlang filters.
* Improvement: Show merchantref and customorderid at the right places. (Wunderbyte-GmbH/moodle-paygw_payone#5).
* Bugfix: Fix events and make them more generic for better maintainability. (Wunderbyte-GmbH/moodle-paygw_payone#6).
* Bugfix: For payone we show the correct merchantref in SAP files instead of identifier (if it exists) (Wunderbyte-GmbH/moodle-paygw_payone#5).

## Version 0.9.11 (2024112000)
* Improvement: Update plugin dependencies.

## Version 0.9.10 (2024101700)
* Improvement: Apply config about display of bo details in new tab
* Bugfix: Fix Modal
* Bugfix: see course material link check

## Version 0.9.9 (2024082900)
* Improvement: count places, not answers
* Bugfix: Make sure my booking is saved in different cache
* Bugfix: Support shortcode argument "category" on customfield "sport" again
* Bugfix: Components container does not block left space anymore

## Version 0.9.8 (2024080900)
* Improvment: allow filters for display in userinformation
* Bugfix: Fix strings after changes in mod_booking
* Bugfix: teacher substitution for customfield "sport" as dynamic dropdown

## Version 0.9.7 (2024062700)
* Improvement: Setting to select birthdate custom user profile field.
* Improvement: Enable insert teachers into substitutionpool on bookingoption update.
* Improvement: Display all substitutionteachers of sportsdivision.
* Improvement: Add shortcode filter for customfields.

## Version 0.9.6 (2024061200)
* Bugfix: Remove classpath.

## Version 0.9.5 (2024050800)
* Improvement: Add hourfilter as standardfilter.
* Improvement: Standard number per page 100 instead of 1000.
* Improvement: For teachers responsible for a bookingoption, link to teacherpage instead of user profile.

## Version 0.9.4 (2024041000)
* New feature: Show attachments right within booking options.

## Version 0.9.3 (2024040200)
* Bugfix: Add missing initialization for $gatewayspart.
* Bugfix: MUSI must not use its own check_if_teacher function but has to use the one from Booking.

## Version 0.9.2 (2024032500)
* Improvement: New wunderbyte table filters.
* Improvement: Add edit component to MUSI tables.
* Improvement: Apply new filter logic to MUSI transaction list.
* Improvement: Rename define_filtercolumns to add_standardfilters to avoid confusion with old logic.
* Bugfix: Fix errors in datepickers.
* Bugfix: Add teacher filter again.

## Version 0.9.1 (2024031300)
* New feature: New setting to turn off phone numbers in substitutions pool.
* Bugfix: Fix broken easy availability modal form.

## Version 0.9.0 (2024030600)
* Improvement: Add static page to shopping cart history for testing reasons.
* Bugfix: Fix error in substitutions pool (if teachers were removed there was an exception).

## Version 0.8.9 (2024022600)
* Improvement: Better layout for table row.
* Bugfix: Fix calls of newsletter functions (will always use $USER, so no param necessary).

## Version 0.8.8 (2024022300)
* New feature: New shortcodes for easy (un-)subscription to/from newsletter profile field.
* Improvement: Fix template for MUSI shortcodes table and add pageable and perpage to allcourseslist.
* Bugfix: Set back buyforuser when not on cachier & showing a shortcode.

## Version 0.8.7 (2024021900)
* Improvement: Don't store any values in wb_table classes.
* Improvement: Delete unused file editsports.php.
* Improvement: New way of setting default values for wb_table
* Bugfix: Fix capabilities in MUSI dashboard.php.
* Bugfix: Convert any numeric value beween 9 and 11 characters to date in userinformation.php.
* Bugfix: Make sure to cast botags on array.

## Version 0.8.6 (2024021401)
* Bugfix: Don't save userid in class.

## Version 0.8.5 (2024021400)
* Bugfix: Fixes for easy availability form.

## Version 0.8.4 (2024020900)
* Improvement: Slightly smaller Moodle course button.
* Improvement: Add responsible contact to MUSI shortcode.
* Bugfix: Fix a bug with collapsibles of subsitutions for sports categories.
* Bugfix: Typo in $title led to deprecation warnings.
* Bugfix: Layout - remove double border in mobile view.
* Bugfix: Fix call to booking_update_options which is now booking_option::update.

## Version 0.8.3 (2024020600)
* Improvement: Styling of booking description in musi_table.
* Improvement: Collapse the full description and do not show it twice.

## Version 0.8.2 (2024012900)
* New feature: Add new setting to collapse descriptions with a certain length.
* New feature: Add settings to (de)activate time filters, start time, end time, bookable from and bookable until.

## Version 0.8.1 (2024012400)
* Bugfix: Improve infinitescrollpage attribute.
* Bugfix: Use 30 as default for infinite scroll and cast to int earlier.

## Version 0.8.0 (2024011600)
* Improvement: "infinitescrollpage" new Argument for shortcodes.
* Improvement: Add countlabel.
* Improvement: More efficient reloading of filters because cache is hit more often.

## Version 0.7.9 (2024011500)
* Improvement: Check if transaction_complete class implements the interface in shopping cart.
* Bugfix: Fix call of transaction_complete so that it works with payunity, mpay24 and unigraz.
* Bugfix: Add missing observers for Unigraz Payment Plugin.

## Version 0.7.8 (2024011000)
* Improvement: Replace typo "teached" with "taught".

## Version 0.7.7 (2023120700)
* New feature: Improve SAP file creation and log each SAP row in a table called local_musi_sap.
* New feature: Add manual rebookings to SAP files.
* New feature: Show booking opening and closing time in all relevant views and add possibility to sort by them.
* New feature: Filters for booking time and course time.
* Improvement: Add new requirelogin argument to shortcodes.
* Improvement: Add requirelogin=false to shortcodes.
* Improvement: Make sure wbtable container is aligned left by adding left margin of 0 (ms-0).
* Bugfix: Remove table prefix and use curly brackets.
* Bugfix: All plugin constants must start with uppercase frankenstyle prefix.
* Bugfix: Add missing "action_" to update_status function (because of new wbtable security feature).

## Version 0.7.6 (2023112700)
* New feature: Automatic attribution of sportsdivision via "sparten" shortcode.
* New feature: Show sports divisions in card and list view.
* Improvement: Show all courses page fullscreen.
* Improvement: Better styling for sports divisions page (sparten.php).
* Improvement: Sports division filter should be after sports filter.

## Version 0.7.5 (2023112200)
* Bugfix: Fix messageprovider bug.

## Version 0.7.4 (2023111300)
* Bugfix: No error when there are no substiution teachers.
* Improvement: With manual rebookings, we do not write into payment tables anymore but only in ledger!

## Version 0.7.3 (2023102000)
* New feature: Add possibility to set default sort column (sortby) and sort direction (sortorder) with args.
* Improvement: We now use the small user selector everywhere.
* Improvement: Show mobile phone (phone2) before phone (phone1) and use mobile phone icon.

## Version 0.7.2 (2023101000)
* Improvement: Better substitutions pool with phone numbers and possibility to copy all mail addresses.
* Bugfix: Add missing JS (initbookitbutton) to MUSI table list template.

## Version 0.7.1 (2023100900)
* New feature: Show and edit substitution pools and write direct emails to all teachers within a pool.
* Improvement: Create SAP files daily in mdata.
* Improvement: Fix contextid and undefinded vars with SAP files.
* Improvement: Better sports divisions with possibility to hide divisions (if page is hidden, division will be hidden too).
* Improvement: Show descriptions for sports divisions and sports in divisions list.
* Improvement: Order sections in showallsports shortcode the same way they are ordered in course.
* Improvement: Better styling for sports divisions list.
* Improvement: Access restrictions for "Go to Moodle course" now make more sense.
* Improvement: Show mail addresses of substitution users in BCC.
* Improvement: Better performance for substitutions pool.
* Bugfix: Trim ',' at beginning and end of imploded teacher ids.

## Version 0.7.0 (2023092700)
* Improvement: Copy SAP files to single dir.
* Improvement: Better Feedback for check status button.
* Improvement: Paging for transactions list.
* Improvement: [showallsports] can now be used with German shortcode [sparten] too.
* Bugfix: Use get_record for existing payment record.
* Bugfix: Fix exception handling.

## Version 0.6.9 (2023091901)
* Improvement: Add Tags to full text search.

## Version 0.6.8 (2023091900)
* Improvement: Show Sparten without login

## Version 0.6.6 (2023091401)
* Improvement: Show parent entitiy with entity
* Improvement: Upgrade all existing location fields in booking with new (parent) entity for better filtering.

## Version 0.6.5 (2023091400)
* Improvement: Moodle 4.2 compatibility issue with html_entity_decode.
* Improvement: Speed up table.
* Improvement: Show max answers as default.

## Version 0.6.4 (2023090800)
**New features:**
* New feature: Show all sports, their categories and their courses with the [showallsports] shortcode.

**Improvements:**
* Improvement: Always gender using a colon (":").
* Improvement: Even better sports divisions list, better styling, show in M:USI dashboard and fix some bugs.

**Bugfixes:**
* Bugfix: SAP files crash if lastname is null.
* Bugfix: Fix a bug where firstname and lastname of users were missing in easy availability modal.
* Bugfix: Fix display of empty tables.
* Bugfix: Add missing call of init.initprepageinline to table_list.

## Version 0.6.3 (2023083100)
**Improvements:**
* Improvement: Easy availability modal no longer gets locked with incompatible conditions.

## Version 0.6.2 (2023082300)
**New features:**
* New feature: Plugin config setting to turn descriptions in shortcodes lists on or off.
* New feature: Description can now be edited directly from new "Edit availability & description" modal.

**Bugfixes:**
* Bugfix: Fix teacher access for edit availability modal.

## Version 0.6.1 (2023081600)
**Bugfixes:**
* Bugfix: Added missing observers for mpay24 events.

## Version 0.6.0 (2023081100)
**New features:**
* New feature: Transaction list now supports Mpay24 too (besides PayUnity).

**Improvements:**
* Improvement: Show timecreated and timemodified in transactions list and fix support for more than one gateway.
* Improvement: Better transaction list with support for multiple gateways and sorting by timecreated DESC.
* Improvement: Add header string for gateway.

**Bugfixes:**
* Bugfix: Transactionslist does not crash anymore when unsupported gateways are used.
* Bugfix: Missing cache definitions.

## Version 0.5.9 (2023080700)
**Bugfixes:**
* Bugfix: Refactor: new location of dates_handler.

## Version 0.5.8 (2023072100)
**Improvements:**
* Improvement: Decision: we only show entity full name in location field.

## Version 0.5.7 (2023071700)
**Bugfixes:**
* Bugfix: Wrong class for editavailability dropdown item.

## Version 0.5.6 (2023071200)
**New features:**
* New feature: Easy availability form for M:USI.
* New feature: Better overview and accordion for SAP files.
* New feature: Send direct mails via mail client to all booked users.

**Improvements:**
* Improvement: Move option menu from mod_booking to local_musi and rename it to musi_bookingoption_menu.
* Improvement: Code quality - capabilities in musi_table.
* Improvement: MUSI-350 changes to SAP files.

**Bugfixes:**
* Bugfix: Make sure to only book for others if on cashier.php - else we always want to book for ourselves.
* Bugfix: Fixed link to connected Moodle course with shortcodes (cards and list).

## Version 0.5.5 (2023062300)
**Improvements:**
* Improvement: Nicer MUSI button (light instead of secondary).
* Improvement: Removed unnecessary moodle internal check.

**Bugfixes:**
* Bugfix: Some fixes for manual rebooking to keep table consistency.

## Version 0.5.4 (2023061600)
**New features:**
* New feature: New possibility for cashier to rebook users manually. In MUSI we can listen to the payment_rebooked event and write into the appropriate payment tables if necessary.

**Bugfixes:**
* Bugfix: Fix cashier typos.

## Version 0.5.3 (2023060900)
**Improvements:**
* Improvement: Sorting and filtering for payment transactions.

**Bugfixes:**
* Bugfix: SAP daily sums now show the sums that were ACTUALLY paid via payment gateway.
