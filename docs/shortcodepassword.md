# Shortcode password

For security reasons, future versions will only render the shortcodes of this plugin when they are used with the shortcode password of mod_booking, e.g.:

```text
[allcourseslist password="my$passw0rd"]
```

The password is the setting "Password" in the section "Shortcode settings" of the plugin settings of mod_booking (`booking | shortcodespassword`). It is the same password for the shortcodes of mod_booking and of this plugin.

To give sites time to switch, nothing changes for now except for a warning:

- The shortcodes of this plugin are rendered as before, with or without the password, also when a shortcode password is set.
- Directly above the output of every shortcode that is used without the shortcode password, a warning with a link to the setting is shown. When no shortcode password is set at all, it asks to set one and to use it in all shortcodes. When a password is set and the shortcode does not have it (or has a wrong one), it asks to use the shortcode password.
- Only users who can change the plugin settings (capability `moodle/site:config`) see the warning. All other users see the shortcode as before.
- To get rid of the warning, set the shortcode password and add `password="..."` to every shortcode. Mind the shortcodes of mod_booking (`[courselist]`, `[allbookingoptions]`, ...): they already enforce the password, so as soon as it is set they show "Shortcodes are protected by passwords" instead of their content until the password is added to them.
- The small shortcodes `[newslettersubscribe]` and `[newsletterunsubscribe]` are exempt: they only render a link, show no warning and need no password.
- The pages of this plugin that render a shortcode themselves ("All courses" (allekurse.php), "My courses" (meinekurse.php), "My favorites" (meinefavoriten.php) and the sports page (sparten.php)) show no warning and need no password: there is no place to add it. This only holds for the shortcode of the page itself, not for shortcodes in texts shown on it.
- The warning comes from mod_booking, so the plugin requires mod_booking 2026121602 or later.
