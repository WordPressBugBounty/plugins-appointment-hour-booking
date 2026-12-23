=== Appointment Hour Booking - Booking Calendar ===
Contributors: codepeople
Donate link: https://apphourbooking.dwbooster.com/download
Tags: appointment booking, calendar, booking, appointment, schedule
Requires at least: 5.3.0
Tested up to: 7.2
Stable tag: 1.6.19
License: GPLv2
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Appointment Hour Booking is a plugin for creating booking forms for appointments with a start time and a defined duration within a schedule.

== Description ==

Appointment Hour Booking is a WordPress plugin for creating booking forms for **appointments with a start time and a defined duration** over a schedule. The start time is visually selected by the end user from a set of available times calculated based on the **"open" hours and service duration**. The duration and schedule are defined in the "service" selected by the customer. Each calendar can have multiple services with different durations and prices.

This plugin is useful for many scenarios, such as **booking medical services** with varying durations and prices, **personal training sessions**, **booking rooms for events**, **reserving language or group classes**, and other **service/resource bookings** where start times are selected and availability is automatically managed using the defined service duration to prevent double-booking (the booked time is automatically blocked once a booking is completed).

Main Features:

* **Quick Start Wizard** for fast first-time setup with ready-to-use templates (medical/clinic, fitness, classes, rooms, salon, and custom), auto-detected admin email, built-in Confirmation / Thank You page creation, and one-click publishing (dismissible and always accessible from the top of the Calendars List)
* Easy **visual configuration** of calendar data and schedules
* Define **working days**, invalid/holiday dates, and special date overrides
* Configure **default, minimum, and maximum booking dates** (including lead times such as +2 hours)
* **Open hours** can be defined for all days, specific weekdays, or specific dates
* Each calendar can have **multiple services** defined
* Each service can have its own **price, capacity, duration, and padding/buffer time**
* **Start times** are calculated automatically based on open hours and service duration
* Available times are managed automatically to **avoid double-booking**
* Multiple services can be selected in each booking
* Services can have multiple capacities
* Automatic price calculation
* Built-in **Confirmation / Thank You page picker and one-click page creator**
* Customizable **email notifications** for administrators and customers
* **Reply to bookings with AI assistance** directly from the bookings list (free, no API key required)
* **AI & MCP Abilities (WordPress 6.9+ Abilities API)**: Expose booking calendars, real-time slot availability, bookings, statistics, and opt-in status/time-blocking actions to MCP-compatible AI assistants (Claude Desktop, Cursor, ChatGPT, and REST clients) with per-calendar permissions and GDPR PII redaction
* **Built-in GDPR & Privacy Controls**: Visitor IP anonymization/suppression, cookie-less CAPTCHA mode, WordPress Personal Data Export/Erasure & Privacy Policy Guide integration, automated data retention cleanup, one-click per-booking anonymization, and automatic PII redaction for AI replies
* Form **validation** and **built-in** anti-spam **CAPTCHA** protection (with cookie-less transient mode for full-page caching)
* Manual and automatic **CSV reports** (configurable for new/unread submissions or complete active booking lists)
* iCal add-on with an iCal export link and iCal file attachments in emails
* Calendar available in 53+ languages
* Multiple date formats supported
* Blocks for Elementor and Gutenberg
* Multi-page calendars
* Printable **appointments list**

Features in commercial versions:

* **Visual form builder** with full field types and conditional logic for creating custom booking forms
* Connect booking forms to **payment processors** (e.g., PayPal Standard, PayPal Pro, Stripe, Skrill, Authorize.net, TargetPay/iDEAL, Mollie/iDEAL, SagePay, Redsys)
* Payments are **SCA-ready** (Strong Customer Authentication), compatible with the Payment Services Directive (PSD2 - EU)
* **Add-ons** for integration with external services: reCAPTCHA, Mailchimp, Salesforce, WooCommerce, and others
* **Add-ons** with additional features: appointment cancellation, appointment reminders, Clickatell and Twilio SMS notifications, signature fields, iCal synchronization, Google Calendar API, Zoom Meetings, and more
* **Expanded AI / MCP Abilities**: Programmatically create and reschedule bookings, trigger payment refunds, manage services and special schedules, and interact with coupons and add-ons through AI agents

= Appointment Hour Booking can be used for: =

**Booking services or resources:** Define schedules, open hours, services, prices, and durations, and let the calendar plugin manage availability automatically.

**Sample cases:** Medical services, personal training, resource allocation, booking rooms, classes, salon treatments, and consultations.

Each service can have a maximum capacity (for example, the number of people who can book or attend the service at the same time). The default capacity is 1. If a service's capacity is set to 1, the time slot is blocked for new bookings after a single reservation. If set to a higher number (for example, 10), the time slot remains open until total bookings reach that capacity (10 people). This feature is described in detail at https://apphourbooking.dwbooster.com/blog/2019/01/24/bookings-for-multiple-persons/

== Installation ==

To install **Appointment Hour Booking**, follow these steps:

1. Download and unzip the Appointment Hour Booking calendar plugin.
2. Upload the entire `appointment-hour-booking/` directory to the `/wp-content/plugins/` directory.
3. Activate the Appointment Hour Booking plugin through the **Plugins** menu in WordPress.
4. On first activation, the **Quick Start Wizard** opens automatically to walk you through selecting a use case, setting initial services and open hours, confirming your auto-detected admin email, creating or selecting a Confirmation / Thank You page, and publishing your first booking page. You can dismiss it anytime or relaunch it from the top of the **Calendars List** page.
5. To configure all advanced options (such as per-weekday hours, split shifts, buffer times, holidays, and custom form fields), open **Appointment Hour Booking** in the WordPress admin menu and click **Edit** on your calendar.
6. To insert a booking calendar manually into a page or post, use the **Appointment Hour Booking** Gutenberg block, Elementor widget, or shortcode.

== Frequently Asked Questions ==

= Q: Where do I report security bugs found in this plugin? =

A: Please report security bugs found in the source code of the plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/10c78572-0fe0-409d-955d-1c5f28227d3a). The Patchstack team will assist you with verification, CVE assignment, and notifying the developers of this plugin.

= Q: How does the Quick Start Wizard work, and can I customize more options later? =

A: On a fresh installation, the **Quick Start Wizard** opens automatically to help you get a working booking calendar live in under two minutes. It guides you through four steps: choosing a ready-made use case (medical/clinic, personal training/fitness, classes/tutoring, rooms/venues, salon/wellness, or custom), configuring basic services and open hours, reviewing your auto-detected admin email and creating or picking a **Confirmation / Thank You page**, and publishing the form to a new or existing page or post.

You can dismiss the wizard at any time and relaunch it later using the **Quick Start Wizard** button at the top of the **Calendars List** page. Because the wizard intentionally focuses on the most common setup options to keep onboarding fast, every advanced setting—including per-weekday open hours, split shifts, padding/buffer times, blocked holidays, minimum/maximum lead times, custom form fields, email templates, and CAPTCHA—remains available afterward in the full **Calendar Settings** and **Form Builder** pages.

= Q: What does each field mean in the Appointment Hour Booking calendar settings area? =

A: The product website contains detailed documentation for every appointment calendar field and customization option:

https://apphourbooking.dwbooster.com

= Q: How does the "Reply with AI" feature work in the bookings list? =

A: In the **Booking Orders** list, each booking includes a **Reply** action link. Clicking it opens a modal where you can write a direct email reply to the customer or click **Generate with AI** to automatically draft a polite, context-aware response based on the customer's booking details and your optional instructions. This feature is completely free and requires no API key. For privacy, email addresses, phone numbers, and IP addresses are automatically redacted before being sent to the AI service (or AI transmission can be disabled completely in **General Settings >> GDPR & Privacy**).

= Q: How do AI & MCP Abilities work? =

A: On WordPress 6.9 and newer, Appointment Hour Booking natively registers typed abilities under the `appointment-hour-booking` category using the core **WordPress Abilities API** (`wp_register_ability()`). When the official **WordPress MCP Adapter** plugin is installed, those abilities are automatically exposed as MCP tools to AI clients such as Claude Desktop, Cursor, ChatGPT, and custom REST integrations (on WordPress 5.3–6.8, the integration stays inactive with zero overhead).

The free version includes five read-only abilities (`list-calendars`, `get-calendar-details`, `get-available-slots`, `list-bookings`, and `get-booking-stats`) plus two opt-in write abilities that are disabled by default (`update-booking-status` and `block-time-range`). Every request enforces standard WordPress authentication and per-calendar user permissions, and automatically follows your **GDPR & Privacy** AI setting (redacting customer PII in `Redact` mode or pausing MCP exposure in `Block` mode). Manage all options and copy ready-to-use connection snippets under **Appointment Hour Booking >> AI & MCP**.

= Q: Where can I publish an appointment booking form? =

A: You can publish appointment booking forms on pages and posts using the **Publish Wizard**, Gutenberg block, Elementor widget, or shortcode. The shortcode can also be placed inside a theme template. The commercial versions of the plugin also allow publishing booking forms as widgets.

= Q: How can I apply CSS styles to the form fields? =

A: Please check the complete instructions on the following page: https://apphourbooking.dwbooster.com/faq#q82

= Q: How can I align the form using multiple columns? =

A: In the form builder, click a field and locate the "**Additional CSS Class**" setting. In that field, you can enter the name of a CSS class that will be applied to the field.

There are pre-defined CSS classes to align two, three, or four fields on the same line:

* **column2**
* **column3**
* **column4**

For example, if you want to place two fields on the same line, enter "**column2**" as the CSS class for both fields.

= Q: How do I hide fields on forms? =

A: You can use a custom CSS class name. All fields include the "**Additional CSS Class**" setting. Simply enter a custom class name (for example, `myclass`), and then define it in your theme's CSS file or in the **Edit Styles** tab under **General Settings**:

`.myclass { display: none; }`

If you are using the latest version of the plugin, you can also enter the built-in class name `hide` in the "**Additional CSS Class**" setting.

= Q: How do I edit or remove the form title / header? =

A: In the form builder in the administration area, click the **Form Settings** tab (or click directly on the form header in the preview). From there you can edit the form title, description, label placement, and visual template.

= Q: Can the emails be customized? =

A: Yes. In addition to editing the email content, you can use the following dynamic tags:

* `%INFO%`: Replaced with all information submitted from the form.
* `%itemnumber%`: Booking / request ID.
* `%formid%`: ID of the booking form.
* `%referrer%`: Referrer URL, if reported.
* `%additional%`: IP address and server time.
* `%final_price%`: Total calculated cost.
* `%fieldname1%`, `%fieldname2%`, ...: Data entered in each form field.

= Q: Can I add a reference to the item number (submission number) in the email? =

A: Use the tag `%itemnumber%` in the email content. That tag is replaced with the submission item number.

= Q: How do I insert an image in the notification emails? =

A: If you want to include an image in the notification emails (such as a header logo), switch the email format to HTML and insert an `<img>` tag in the administrator and/or customer email message with an absolute URL in the `src` attribute:

`<img src="https://example.com/logo.png" alt="" />`

= Q: How do I insert line breaks in the notification emails when the HTML format is selected? =

A: When using HTML format in notification emails, insert `<br />` tags for line breaks in the email content.

= Q: The form doesn't appear. What is the solution? =

A: If the form doesn't appear on the public website (in some cases only the CAPTCHA appears), change the script load method to **Direct**. This resolves the issue in most cases.

This setting is located in the **Troubleshoot Area** tab on the **General Settings** page.

= Q: I'm not receiving the emails with the appointment data. =

A: First, try using a "From" email address that belongs to your website's domain; this is the most common restriction applied by hosting providers.

If that doesn't work, check whether your hosting service requires a specific configuration to send emails from PHP/WordPress websites. The plugin uses WordPress's mail settings to deliver emails; if your host requires a fixed "From" address or a custom SMTP server, configure those settings in WordPress (for example, with an SMTP plugin).

= Q: Non-Latin characters aren't being displayed in the form. Is there a workaround? =

A: Use the **Troubleshoot Area** tab under **General Settings** to update the database character encoding to UTF-8.

= Q: Can I display a list of the appointments? =

A: A list of appointments scheduled on the calendar can be displayed by adding this shortcode to the page where you want the list to appear:

`[CP_APP_HOUR_BOOKING_LIST]`

It can also be customized with parameters if needed, for example:

`[CP_APP_HOUR_BOOKING_LIST from="today" to="today +30 days" fields="DATE,TIME,email" calendar="1"]`

The `from` and `to` parameters display only appointments/bookings within the specified period. They can be set either as days relative to `today` or as fixed dates.

The styles for the list are located at the end of `css/stylepublic.css`:

`.cpappb_field_0, .cpappb_field_1, .cpappb_field_2, ...`

Clear your browser cache if the list isn't displayed properly so that the updated styles load. You can also add custom styles in the **Edit Styles** tab under **General Settings**.

= Q: Can I track conversion referrals? =

A: Yes. You can use the plugin [CP Referrer and Conversions Tracking](https://wordpress.org/plugins/cp-referrer-and-conversions-tracking/), which includes automatic integration with Appointment Hour Booking.

= Q: Are the forms GDPR compliant? =

A: Yes. Under **General Settings >> GDPR & Privacy**, you can anonymize or disable visitor IP storage, enable cookie-less CAPTCHA verification (no `PHPSESSID` or tracking cookies), configure automated data retention cleanup (anonymize or delete old completed bookings while protecting upcoming appointments), redact or block PII in AI replies, and apply retroactive IP anonymization/clearing. The plugin also integrates natively with WordPress **Export Personal Data**, **Erase Personal Data**, and the **Privacy Policy Guide**, and includes a one-click **Anonymize** action in the **Booking Orders** list plus optional acceptance/GDPR checkboxes in the form builder.

== Other Notes ==

= Quick Start Wizard =

To help new users get started quickly without a steep learning curve, the plugin includes a guided 4-step **Quick Start Wizard** that launches automatically on first installation (and can be dismissed or reopened anytime from the top of the **Calendars List** page). It lets you pick a business use-case preset (Medical/Clinic, Personal Training/Fitness, Classes/Courses, Rooms/Venues, Salon/Wellness, or Custom), configure your initial services and open hours, confirm your auto-detected admin email, automatically create or link a **Confirmation / Thank You page**, and publish the calendar immediately to a new or existing page or post. Because the wizard shows only a streamlined subset of options, all advanced configuration options—such as per-weekday schedules, split shifts, buffer times, holiday blackouts, lead-time rules, custom form fields, and email templates—are available at any time in the full **Calendar Settings** page.

= AI-Assisted Email Replies =

From the **Booking Orders** list, administrators can reply directly to customer bookings using the built-in reply modal. The modal includes a free AI assistant (requiring no API key or external account setup) that drafts replies based on the booking details and optional instructions, and logs sent replies directly in the booking record.

= AI & MCP Abilities (WordPress Abilities API) =

Under **Appointment Hour Booking >> AI & MCP**, administrators can manage native WordPress 6.9+ Abilities API and MCP Adapter integration. Included tools let authenticated AI assistants list calendars, inspect services and open hours, check real-time slot availability, query bookings, review booking statistics, and (when explicitly enabled) update booking statuses or block calendar time ranges. The settings page displays live environment status checks, opt-in write and GDPR privacy toggles, a copyable REST discovery URL, and a ready-to-paste WP-CLI `mcp.json` configuration snippet.

= The Troubleshoot Area =

Use the **Troubleshoot Area** if you experience problems with special or non-Latin characters. In most cases, changing the charset to UTF-8 through the option available in the Troubleshoot Area resolves the issue.

You can also use this area to change the script load method if the booking calendar isn't appearing on the public website.

= The Notification Emails =

Notification emails containing the appointment data submitted through the booking form can be sent in **Plain Text** format (default) or **HTML** format. If you select **HTML** format, use `<br />` or `<p>` tags for line breaks and valid HTML formatting.

= Exporting Appointments to CSV / Excel Files =

Appointment data can be exported to a CSV file (Excel-compatible) for use in other applications. This option is available from the **Booking Orders** list; appointments can be filtered by date, status, and search text so you export only the bookings you need. Automatic email reports can also be configured to send either new/unread submissions or the complete active booking list for upcoming events.

= Other Versions and Features =

The free version published in this WordPress directory is a fully functional version for accepting appointments as indicated in the plugin description. There are also commercial versions with additional features, such as:

* Ability to connect forms and appointments to payment processors (PayPal, Stripe, Skrill, and more)
* Full visual form builder with extended field types and conditional logic
* Add-ons with additional features and third-party integrations

Payments processed through the plugin are SCA-ready (Strong Customer Authentication), compatible with the Payment Services Directive (PSD2 - EU), which came into full effect on September 14, 2019.

Please note that Pro features are not advertised as part of the free plugin in the description shown in this WordPress directory. If you are interested in more information about the commercial features, visit the plugin's page: https://apphourbooking.dwbooster.com/download

== Screenshots ==

1. Appointment booking form.
2. Booking orders list.
3. Managing the Appointment Hour Booking calendar.
4. AI & MCP Abilities.
5. Integration with the Gutenberg Editor.
6. Stats - Reports section.
7. Schedule Calendar view.
8. Booking forms list.
9. Quick Start Wizard
10. GDPR & Privacy Controls

== Changelog ==

= 1.5.89 =
* Improved price calculation validation

= 1.5.90 =
* Improved capacity validation

= 1.5.91 =
* iCal queries fix
* Compatible with WordPress 7.1

= 1.5.92 =
* Report modification

= 1.5.93 =
* Wizard update

= 1.5.94 =
* Quantity server-side verification

= 1.5.95 =
* Improved double-booking verification

= 1.5.96 =
* Cache issue prevented

= 1.5.97 =
* iCal content-type fix

= 1.5.98 =
* Schedule calendar view encoding fixes

= 1.5.99 =
* Help section fix

= 1.6.01 =
* New publish wizard

= 1.6.02 =
* New add-ons & documentation

= 1.6.03 =
* Fix for minDate handling

= 1.6.04 =
* New AI-assisted email reply feature in the bookings list (free, no API key required)
* New email report content mode option (new/unread submissions or complete active booking list)

= 1.6.05 =
* AI-assistance improvements

= 1.6.06 =
* Design modernization

= 1.6.07 =
* Improved permission checks, request validation, and input sanitization across form settings and booking management actions.

= 1.6.08 =
* Hardened booking form and time-blocking submissions with stricter server-side validation for dates, time slots, schedule availability, and administrative permissions. Thanks to kta1kri for responsible disclosure.
* Fixed bug in Publish Wizard.

= 1.6.09 =
* Added GDPR & Privacy Controls tab: IP anonymization/suppression, automated data retention cleanup, cookie-less CAPTCHA mode, AI reply PII redaction, WordPress Data Export/Erasure & Privacy Guide integration, and one-click booking anonymization.

= 1.6.10 =
* Better validation messages

= 1.6.11 =
* iCal Export bug fix

= 1.6.12 =
* iCal improvements and blocking times feature fix

= 1.6.14 =
* Server-side availability verification fix

= 1.6.15 =
* Improved the Gutenberg block with a live visual preview of the booking calendar, services, and form fields.
* Upgraded the Publishing Wizard with draft/published status options, top or bottom insertion into existing pages/posts, and automatic Gutenberg block or shortcode embedding.
* Hardened booking-form definition scope.

= 1.6.16 =
* Added native **AI & MCP Abilities** integration (WordPress 6.9+ Abilities API & WordPress MCP Adapter support) with 5 read-only abilities, 2 opt-in write abilities, strict per-calendar permissions, GDPR PII redaction/blocking support, and a dedicated **AI & MCP** admin settings page.
* Added a guided Quick Start Wizard on first installation (with use-case presets, auto-detected admin email, Confirmation / Thank You page creator, and built-in publishing) plus a persistent launch button at the top of the Calendars List.
* Major admin interface modernization across all settings, booking orders, schedule, stats, and add-ons pages.
* New modernized visual form builder with drag-and-drop insertion, auto-selected calendar field, date rule & blocked-dates pickers, and simplified total cost formatting.
* Added a Confirmation / Thank You page picker and one-click page creator in Calendar Settings.
* Hardened booking form CAPTCHA verification to prevent bypassing the CAPTCHA check via forged cookies. Thanks to kta1kri for responsible disclosure.

= 1.6.17 =
* Hardened permissions verification for sending replies and toggle IA reply

= 1.6.18 =
* Improved inline script data encoding and refined the Booking Orders list layout and field display.

= 1.6.19 =
* Security hardening: improved input sanitization, CSRF protection, and output escaping across booking forms, orders, and add-on settings.

== Upgrade Notice ==

= 1.6.19 =
* Security hardening: improved input sanitization, CSRF protection, and output escaping across booking forms, orders, and add-on settings.
