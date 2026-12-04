"""Disposable local SMTP inbox for password_reset_e2e.py (requires aiosmtpd)."""
import os
import time
from aiosmtpd.controller import Controller

mailbox = os.environ.get('ISLA_RESET_TEST_MAILBOX', '/tmp/isla-tests/mailbox.eml')
port = int(os.environ.get('ISLA_RESET_TEST_SMTP_PORT', '8026'))

class Handler:
    async def handle_DATA(self, server, session, envelope):
        fd = os.open(mailbox, os.O_WRONLY | os.O_CREAT | os.O_TRUNC, 0o600)
        with os.fdopen(fd, 'wb') as output:
            output.write(envelope.original_content)
        return '250 OK'

controller = Controller(Handler(), hostname='127.0.0.1', port=port)
controller.start()
print('Disposable SMTP inbox ready', flush=True)
try:
    while True:
        time.sleep(60)
finally:
    controller.stop()
