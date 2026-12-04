<?php
declare(strict_types=1);
require_once __DIR__ . '/../api/booking_email.php';
putenv('BOOKING_REMINDER_DAYS=1,7,1');
if (bookingReminderDays() !== [7, 1]) throw new RuntimeException('Reminder offsets are not unique and ordered.');
foreach (['0', '-1', '366', 'one', '7,,1'] as $invalid) {
    putenv('BOOKING_REMINDER_DAYS=' . $invalid);
    try { bookingReminderDays(); throw new RuntimeException('Invalid reminder offset accepted.'); }
    catch (RuntimeException $error) { if ($error->getMessage() === 'Invalid reminder offset accepted.') throw $error; }
}
echo "Reminder configuration checks passed.\n";
