# Course Announcements

Course Announcements is an independent LMS plugin that provides a Classroom-style announcement feed within each course. Authorised Teaching Staff can publish updates, share attachments and notify enrolled students, while users with viewing permission can read announcements and download files.

**Version:** 1.0.5 | **Status:** Beta | **License:** GPL-3.0-or-later

## Features

- Announcements tab in course navigation, positioned after Activities where supported by the theme.
- Rich-text announcements with optional titles, images and hyperlinks.
- Multiple attachments with a responsive blue Download button.
- Author profile picture, publication date and edited indicator.
- Edit, delete with confirmation, pin and unpin announcements.
- Search by title, content or author; filter pinned posts or posts with attachments.
- Student-specific notifications and read-only student access.
- Secure attachment downloads and dedicated course-level permissions.
- Independent database storage and native event logging.
- No core file modifications or dependency on other custom plugins.

## Requirements

- LMS version 4.4 or newer (target compatibility).
- Working native messaging and cron for notification delivery.
- Student role shortname `students` for student notifications.

## Installation

1. Back up the site and database.
2. Download `courseannouncements-v1.0.5.zip` from the release assets.
3. Navigate to **Site administration → Plugins → Install plugins**.
4. Upload the ZIP and complete installation.
5. Purge all caches and open a course.
6. Select **Announcements** from the course navigation. It may appear under More on smaller screens or custom themes.
7. Configure permissions for custom institutional roles under Define roles.

No individual course setup is required.

## Usage

Authorised Teaching Staff can open Announcements, select the composer, enter an optional title and required message, attach files, optionally notify enrolled students and publish the announcement. Existing posts can be edited, pinned or deleted according to permissions. Students with view-only permission can read posts and download attachments but cannot post, edit, pin or delete announcements.

## Permissions

| Capability | Purpose |
|---|---|
| `local/courseannouncements:view` | View announcements and download attachments |
| `local/courseannouncements:post` | Create announcements |
| `local/courseannouncements:editown` | Edit own announcements |
| `local/courseannouncements:deleteown` | Delete own announcements |
| `local/courseannouncements:pin` | Pin and unpin announcements |
| `local/courseannouncements:manage` | Manage announcements by other authors |

Course access is also required. Guests are excluded. Grant only the necessary capabilities to each role.

## Attachments and Notifications

The native file manager supports up to 10 attachments and the editor supports up to 10 embedded files, subject to site and course upload limits. Downloads are authorised on the server. Notifications are queued for eligible actively enrolled students with the `students` role assigned at course level or inherited from a parent context. Delivery depends on cron and notification preferences and is best effort.

## Technical Details

| Property | Value |
|---|---|
| Component | `local_courseannouncements` |
| Installation path | `/local/courseannouncements/` |
| Backend | PHP |
| Frontend | JavaScript and CSS |
| Database table | `local_ca_posts` |
| Internal version | `2026120805` |
| Core modifications | None |

## Upgrading

Install the new ZIP over the existing plugin without uninstalling it. For manual deployment, replace the plugin directory rather than merging files. Complete the upgrade and purge caches. Version 1.0.5 introduces no schema changes.

## Known Limitations

Live integration and custom theme compatibility require verification. Course backup, restore, duplication, course reset integration, read receipts, scheduling, targeted audiences and mobile app integration are not included. Full database and file-storage backups preserve announcement data. Privacy and course deletion integrations require live testing. Previously delivered notifications are not recalled when an announcement is deleted.

PHP and JavaScript syntax, XML parsing and isolated permission tests have been checked; production deployment requires live access, attachment, notification and navigation testing.

## License

GNU General Public License v3.0 or later. See `LICENSE` for details.
