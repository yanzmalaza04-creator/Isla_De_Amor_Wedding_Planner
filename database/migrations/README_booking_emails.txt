Booking confirmation and reminder email setup

1. Back up the existing database. In phpMyAdmin select the project database,
   then import 2026_12_booking_emails.sql. Fresh SQL installations already
   include the table. The migration does not change existing booking records.
2. Configure the private config/mail.php file used for password reset, with a
   working SMTP sender and the correct application URL. The sender must be
   able to reach the SMTP provider from the server. Confirmation email is
   attempted when an admin changes a booking to confirmed. Failure leaves it
   queued and does not roll back the booking status.
3. For reminders and queued retries, run scripts/send_booking_emails.php at
   least every 15 minutes using Windows Task Scheduler or a hosting scheduler.
   Windows example: Program C:\xampp\php\php.exe; argument is the full path to
   scripts\send_booking_emails.php; Start in is the project folder. Run only
   with the correct database and private mail configuration. MySQL must be on.
   A computer that is asleep or off cannot send emails. Verify the actual
   hosting provider permits scheduled tasks and outbound SMTP before relying
   on this feature.

By default confirmed bookings receive reminders 7 days and 1 day before the
wedding, according to the application's Asia/Manila calendar date. To change
this, add 'booking_reminder_days' => [7, 1], to private config/mail.php, or set
BOOKING_REMINDER_DAYS to comma-separated offsets in the worker environment.
Only confirmed bookings are eligible. Missed scheduler days cannot create
reminders retroactively. Queued failed messages retry on future worker runs.
SMTP can accept a message just before a process stops; retrying that uncertain
outcome can very rarely deliver a duplicate. Do not send test messages to real
customers; use disposable test accounts and a local SMTP inbox.
