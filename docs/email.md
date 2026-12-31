# Email

SMART Circle sends and receives as **SMART Circle <smartcircle@zohomail.com>**. There is no domain mailbox and no DNS to set up.

- **Sending:** Zoho SMTP over TLS (`smtp.zoho.com`, port 465). Pages never send directly: `MailService::queue()` stores the message in
  `mail_queue`, and a few go out after normal page visits, or when the tutor presses *Send now* on *Studio > Email*.
  A failed send is tried again after 10 minutes, 1 hour, 6 hours and 24 hours.
- **Replies** arrive in the Zoho inbox, not on the site.

## Settings in `/secrets.php`

```php
'mail' => [
    'username' => 'smartcircle@zohomail.com',
    'password' => '...',   // a Zoho app password (Zoho > My Account > Security > App passwords)
],
```

Nothing else is needed. If the server still has an older address in `username` or `from_email`, replace it: Zoho refuses to
send from an address that is not the one you log in with.

## The name people see

The site sends the display name "SMART Circle" (`mail.from_name`). If an inbox shows the words the other way round, the name comes from
the Zoho account itself: *Zoho Mail > Settings > Send mail as*, edit the address, and set the display name to **SMART Circle**.

## What applicants are told

`AdmissionMessages` decides, in one place, whether an applicant hears by email or on WhatsApp:

| The applicant | Letter | Setup code |
|---|---|---|
| gave an email, and email is switched on | in the decision email, with a private link | in a second email, sent when they are admitted |
| gave no email (or email is off) | the tutor sends it on WhatsApp with one tap | in the same WhatsApp message |

The wording of the decision emails can be changed in *Studio > Settings > Message templates*. Guardian messages are separate.
