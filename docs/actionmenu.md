[Back to documentation index](README.md)

# Gear menu of the course shortcodes — entries and capabilities

The course shortcodes of local_musi (`[allekurseliste]`, `[allekursekarten]`, `[meinekurseliste]`,
`[trainerkursekarten]`, ...) show a gear next to a booking option ("course"). This page explains
**who sees the gear** and **which capability opens which entry**.

## Who sees the gear

The gear is shown as soon as the menu has at least one entry for the user. A user without any of
the capabilities below sees no gear.

The capabilities are checked in the booking instance the booking option belongs to. A list can show
options of several booking instances, so the menu can differ from row to row.

## Entries

"Teacher" means: the user is entered as teacher of this booking option. The capabilities for own
booking options (`mod/booking:...ownoption`) only count for these options.

| Entry | Shown to |
|-------|----------|
| Edit booking option | `mod/booking:updatebooking`, or teacher with `mod/booking:editownoption` or `mod/booking:limitededitownoption` |
| Duplicate this booking option | `mod/booking:updatebooking`, or teacher with `mod/booking:duplicateownoption` |
| Send e-mail to all booked users | `mod/booking:updatebooking`, or teacher with `mod/booking:sendmailownoption` or `mod/booking:limitededitownoption`. Only when the setting "teachersallowmailtobookedusers" of mod_booking is on and somebody is booked |
| Edit availability and description | Everybody who sees "Edit booking option" and also has `local/musi:editavailability` |
| Manage bookings, Bookings tracker | `mod/booking:viewreports`, `mod/booking:updatebooking`, or teacher with `mod/booking:managebookingsownoption` or `mod/booking:limitededitownoption` |
| Teacher substitutions | `mod/booking:viewreports`, `mod/booking:updatebooking`, or teacher with `mod/booking:editteachersownoption` or `mod/booking:limitededitownoption` |
| Cancel / undo cancelling | See below |

## Cancelling a booking option

| User | Booking option without a price | Booking option with a price |
|------|--------------------------------|-----------------------------|
| Cashier (`local/shopping_cart:cashier`) | Cancels with the dialog of the shopping cart | Cancels with the dialog of the shopping cart (with credits) |
| Teacher with `mod/booking:cancelownoption` | Cancels with the confirmation dialog of mod_booking | No entry |

A booking option has a price when one of its price categories has a price above zero. The price
category of the teacher does not matter.

This rule only applies to the lists of local_musi. On the page of the booking instance (view.php)
the rules of mod_booking apply.

## Caching

The menu is not cached. A capability that is given to or taken from a role takes effect with the next
page load, also when "Activate booking options caching of M:USI tables" is turned on.
