# Event Registration Module

A custom Drupal 10 module that allows users to register for events via a custom form, stores registrations in a custom database table, and sends email notifications using the Drupal Mail API.

## Installation Steps

1. Copy the `event_registration` directory to your Drupal installation's `modules/custom/` directory.
2. Navigate to **Extend** (`/admin/modules`) in your Drupal admin panel.
3. Enable the **Event Registration** module and click "Install".
4. Drupal will automatically create the required database tables (`event_config` and `event_registrations`) via `hook_schema()`.
5. Clear the cache: **Configuration > Performance > Clear all caches** or run `drush cr`.

## URLs of Forms and Admin Pages

| Page | URL | Permission Required |
|------|-----|---------------------|
| Event Configuration | `/admin/config/event-registration/event-config` | `manage event config` |
| Module Settings | `/admin/config/event-registration/settings` | `administer event registration` |
| Event Registration Form | `/event-registration/register` | Public access |
| Admin Registration Listing | `/admin/event-registration/registrations` | `administer event registration` |
| Export CSV | `/admin/event-registration/export-csv` | `administer event registration` |

## Database Tables

### `event_config`
Stores event configuration details set by the administrator.

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT (PK, auto-increment) | Unique event config ID |
| `registration_start_date` | VARCHAR(20) | Registration window start date |
| `registration_end_date` | VARCHAR(20) | Registration window end date |
| `event_date` | VARCHAR(20) | The actual event date |
| `event_name` | VARCHAR(255) | Name of the event |
| `category` | VARCHAR(255) | Category (Online Workshop, Hackathon, Conference, One-day Workshop) |

### `event_registrations`
Stores user registration submissions.

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT (PK, auto-increment) | Unique registration ID |
| `full_name` | VARCHAR(255) | Registrant's full name |
| `email` | VARCHAR(255) | Registrant's email address |
| `college_name` | VARCHAR(255) | College name |
| `department` | VARCHAR(255) | Department |
| `category` | VARCHAR(255) | Event category |
| `event_date` | VARCHAR(20) | Event date |
| `event_id` | INT (FK -> event_config.id) | Foreign key to event configuration |
| `created` | INT | Unix timestamp of registration submission |

## Validation Logic

- **Duplicate Prevention**: Registrations are checked for duplicate entries using the combination of `email` + `event_date`. A user cannot register twice for events on the same date.
- **Email Validation**: Email addresses are validated using Drupal's built-in email validator service.
- **Special Character Restriction**: Text fields (Full Name, College Name, Department, Event Name) only allow letters, numbers, spaces, hyphens, and periods. All other special characters are rejected.
- **Required Fields**: All form fields are marked as required and enforced by Drupal's Form API.
- **Date Validation**: On the Event Config form, the registration end date must be on or after the start date.

## Email Notification Logic

The module uses Drupal's Mail API (`hook_mail()`) to send email notifications:

1. **User Confirmation Email**: Sent to the registrant's email address upon successful registration. Contains the registrant's name, event name, event date, and category.
2. **Admin Notification Email**: Sent to the admin email address configured in the module settings (`/admin/config/event-registration/settings`). Contains all registration details. This can be enabled/disabled via the configuration page.

Email content is defined in `event_registration.module` using `hook_mail()` and dispatched via the `MailHandler` service using Dependency Injection.

## AJAX Callbacks

- **Registration Form**: Selecting a category dynamically loads available event dates via AJAX. Selecting an event date dynamically loads available event names via AJAX.
- **Admin Listing**: Selecting an event date dynamically loads event names for that date. Selecting an event name updates the participant count and the registrations table.

## Architecture

- **Services**: `EventManager` (database operations) and `MailHandler` (email dispatch) are registered as Drupal services with proper Dependency Injection.
- **PSR-4 Autoloading**: All PHP classes follow the PSR-4 standard under `src/`.
- **Config API**: Admin settings use Drupal's Config API with schema validation. No hard-coded values.
- **Custom Permissions**: `administer event registration` and `manage event config` control access to admin pages.
