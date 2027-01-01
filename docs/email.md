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

## Emails about work that waits for the tutor

`TutorActionNotifier` is the only place that decides what is time-sensitive, and when it is emailed.

- **It reads, it is not told.** About once a minute, after a page visit, `TutorActionRepository` looks at what is waiting where it lives:
  applications without a decision, guardians to follow up, open re-checks, mistakes that students found, teachers who want to join, lessons ready to publish,
  reports, private rooms, the Alumni Bridge, and a waiting database update. So no feature can forget to report something, and an item
  closes by itself when the work is done. To add a kind: one query in `SOURCES` and one line in `TYPES`.
- **When:** urgent kinds at once; the others are collected for 10 minutes and come in one email. Each thing is emailed once at most.
  At most 12 emails a day and 5 an hour (urgent: 24 and 10). What is over the limit stays in the queue.
- **What it says:** a name and a reference, never what someone wrote. Private rooms and reports show only a number.
- **Links** work for 3 days and lead to the exact page, which asks for the login as always.
- **Where to:** `'tutor_action_email' => '...'` in `/secrets.php`; empty means the address under `mail`. That address no longer also gets
  the ordinary notification email for the same things; the bell is unchanged.
- **The tutor decides** on the dashboard card and at `/studio/actions`: done, pause a kind for 24 hours, what counts as urgent. The page also
  shows the emails sent and why one failed.
- On InfinityFree nothing runs without visitors, so an email leaves with the next page visit. `tutor_action_email_edge` in
  [upgrades.md](upgrades.md) is the exact timer for a stronger host.
