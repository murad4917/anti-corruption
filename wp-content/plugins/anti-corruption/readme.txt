=== Anti-corruption ===
Contributors: seniorwpdev
Tags: complaints, tips, government, amharic, ethiopia, anonymous, reporting
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An anti-corruption reporting system with an anonymous public portal, role-based access control, and Excel-compatible CSV export with full Amharic (UTF-8) support.

== Description ==

የጥቆማ እና አቤቱታ ቅበላ ሲስተም — A production-ready WordPress plugin for managing citizen complaints and tips based on an official government manual form.

= Key Features =

* **Anonymous Public Portal** — Citizens submit tips without logging in via `[tms_public_portal]` shortcode. Each submission generates a unique tracking code (e.g., TIP-A1B2C3) for real-time status tracking.
* **Role-Based Access Control** — Two custom WordPress roles:
  * `tms_supervisor`: Full access — approve/reject public submissions, delete records, export CSV.
  * `tms_encoder`: Add tips, search/filter, update investigation statuses.
* **Frontend Staff Workspace** — Role-based supervisor and encoder screens for entering and managing reports without the default WordPress dashboard.
* **Staff Account Settings** — Staff can update their display name and change their password after confirming the current password.
* **Custom Sector Details** — Selecting Other requires the reporter to specify the sector; the detail is retained in review, tracking, and export.
* **Optional Attachments** — Up to five PDF, image, text, Word, or Excel evidence files (up to 10 MB each) can be emailed to an administrator, stored in private Google Drive, or kept in private website storage. Staff can preview PDFs and images in the browser.
* **Attachment Settings** — Site administrators select email, Drive, or direct website storage and configure the relevant settings.
* **Tabbed Workspace** — Supervisor review, data entry, and case management are separated into responsive, keyboard-accessible panels.
* **Restricted WP-Admin** — Only WordPress super administrators can use the default administration area; staff sign in with their individual WordPress accounts.
* **Public Submissions Queue** — One-click "Approve & Move to Main Registry" for pending anonymous tips.
* **Excel-Compatible CSV Export** — UTF-8 BOM prefix ensures Amharic script displays correctly in Microsoft Excel.
* **Full Amharic Localization** — UI uses 'Noto Sans Ethiopic' Google Font with all field labels in Amharic.
* **REST API Endpoints** — `/wp-json/tms/v1/public/submit` and `/wp-json/tms/v1/public/track` for programmatic access.
* **WordPress Security Standards** — `$wpdb->prepare()` for all SQL, nonces on all forms, `sanitize_*()` inputs, `esc_*()` outputs.

= Data Fields (from Official Manual Form) =

1. `location` — ዞን፣ ወረዳ / ከተማ (Zone, Woreda, or City Administration)
2. `submission_date` — ጥቆማ አቤቱታው የቀረበበት ቀን
3. `accused_entity` — ጥቆማ አቤቱታ የቀረበበት አካል ወይም ግለሰብ
4. `description` — የጥቆማው አቤቱታ መግለጫ
5. `sector` — መሬት / ፍትሕ / ግዥ / የሰራተኞች ስምሪት / ፋይናንስ / ሌላ
6. `referral_status` — ለፖሊስ ተልኳል / በአስተዳደር እንዲፈታ ለሚመለከተው ተልኳል / በቢሮ ደረጃ በመጣራት ላይ
7. `investigation_status` — በሂደት ላይ / ክስ ተመስርቷል / ውሳኔ አግኝቷል

== Installation ==

1. Upload the `anti-corruption` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. On activation, the plugin creates two database tables (`{prefix}tms_tips` and `{prefix}tms_public_tips`) and registers two custom roles (`tms_supervisor` and `tms_encoder`).
4. Visit **/staff-dashboard/** to sign in and open the supervisor or encoder workspace.
5. Create a page and add the shortcode `[tms_public_portal]` for the public submission portal.
6. The plugin creates the staff dashboard page automatically if it does not exist.

== Frequently Asked Questions ==

= How do I create staff accounts? =

Create each staff account with its own username and password. A WordPress super administrator can add the account in **Users → Add New** and assign either the `የጥቆማ አስተዳዳሪ / Supervisor` or `የጥቆማ መዝገብ አቅራቢ / Encoder` role. Staff use these WordPress credentials on **/staff-dashboard/**; do not share or rely on a default password.

= Who can use the default WordPress dashboard? =

Only WordPress super administrators can access **/wp-admin/**. Supervisors and encoders are redirected to the frontend staff workspace after sign-in. Supervisors can review public reports and manage records; encoders can enter records and update their statuses.

= Does the CSV export work with Microsoft Excel? =

Yes. The export includes a UTF-8 BOM (Byte Order Mark) so Amharic (Ge'ez script) characters display correctly in Excel without encoding issues.

= Is the public portal truly anonymous? =

Yes. Public submissions do not require WordPress login. The system stores no IP addresses or user identifiers with public submissions — only a tracking code for the submitter to check status.

== Attachment setup ==

For email delivery, open **Tip System → Google Drive** in WordPress Admin, select **Email attachment to administrator**, and enter the recipient address. The report details and all selected evidence files are sent together through the site's configured WordPress mail service.

For Google Drive, enable the Drive API in Google Cloud Console, create an OAuth 2.0 Web application, add the callback URI shown in settings, enter the client ID and secret, and connect the Google account. The plugin creates a named folder in that account. Google OAuth consent-screen publishing/testing requirements may apply to your project.

Reports can include up to five attachments, each limited to 10 MB. Accepted formats are PDF, JPG, PNG, GIF, TXT, CSV, DOC, DOCX, XLS, and XLSX. Drive mode requires PHP OpenSSL and an HTTPS-capable WordPress HTTP transport. OAuth credentials and refresh tokens are encrypted with the WordPress authentication salt. Drive files remain private and staff access them through an authenticated WordPress endpoint. PDFs and images can be previewed inline by staff; other formats download normally. Disconnecting Drive does not delete already stored files.

For direct website storage, the plugin stores files under `wp-content/uploads/tms-private-attachments/`, creates Apache and IIS access guards, and serves files only through the authenticated staff download endpoint. Nginx does not read `.htaccess` or `web.config`; add a server rule such as `location ^~ /wp-content/uploads/tms-private-attachments/ { deny all; }` to the site's Nginx configuration before enabling this option.

== Changelog ==

= 1.4.1 =
* Replaced the default file input with an interactive drag-and-drop picker, file list, removal controls, and image thumbnails.

= 1.4.0 =
* Added up to five evidence files per report, with a 10 MB per-file limit.
* Added authorized in-browser previews for PDF and image attachments in staff views.

= 1.3.2 =
* Added direct private website storage for report attachments and staff-authorized downloads.
* Added local attachment metadata migration and cleanup.

= 1.3.0 =
* Added optional private Google Drive attachments to public and staff report submissions.
* Added administrator OAuth setup, folder configuration, and staff-authorized attachment downloads.

= 1.3.1 =
* Added administrator-configurable email attachment delivery as an alternative to Google Drive.

= 1.2.8 =
* Require a sector description when a report uses the Other sector option.
* Store custom sector details for public and staff reports and show them in report review, tracking, and CSV export.

= 1.2.7 =
* Updated the staff dashboard's Amharic page title.

= 1.2.6 =
* Renamed the staff dashboard heading to Report Corruption in English and Amharic.

= 1.2.5 =
* Added frontend staff controls for updating display names and passwords.
* Require the current password and a 6-character minimum for password changes.

= 1.2.2 =
* Refined dashboard summary cards with compact responsive sizing and typography.

= 1.2.1 =
* Refined staff workspace tabs with slimmer cards, smaller icons, and improved responsive sizing.

= 1.2.0 =
* Split staff tasks into responsive Supervisor tools, Data entry, and Case management tabs.
* Added keyboard navigation and preserved the selected staff workspace after form actions.

= 1.1.2 =
* Improved responsive layout for staff dashboard filters.

= 1.1.1 =
* Added frontend record search and status filters plus supervisor CSV export.

= 1.1.0 =
* Added role-specific frontend workspace and staff login.
* Restricted the default WordPress administration area to super administrators.
* Added supervisor public-report review and encoder data-entry/status tools.

= 1.0.0 =
* Initial release
* Anonymous public portal with tracking code generation
* Two custom WordPress roles (Supervisor + Encoder) with capability checks
* Frontend supervisor and encoder workspace with role-specific controls
* Restricted default WordPress administration area for super administrators
* REST API endpoints for programmatic access
* Full Amharic localization with Noto Sans Ethiopic font
