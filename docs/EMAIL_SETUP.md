# Making ATACJL send email (password reset + admin notifications)

**Why nothing arrived:** InfinityFree blocks PHP's built-in `mail()`. The site must send through an
external mail account over SMTP (ports 587 or 465 — port 25 is blocked). Gmail works and is free.

## Option A — Gmail (≈5 minutes)
1. Open your Google account → **Security** → turn on **2-Step Verification**.
2. Search "App passwords" in the Google account page → create one named "ATACJL" → copy the 16 letters.
3. In your hosting file manager edit the site's **`.env`** file and add:

       MAIL_HOST=smtp.gmail.com
       MAIL_PORT=587
       MAIL_ENCRYPTION=tls
       MAIL_USERNAME=youraddress@gmail.com
       MAIL_PASSWORD=abcdefghijklmnop
       MAIL_FROM=youraddress@gmail.com
       MAIL_FROM_NAME=ATACJL
       ADMIN_NOTIFY_EMAIL=youraddress@gmail.com

   (App password: no spaces. MAIL_FROM must be the same Gmail address.)
4. Sign in as admin → **Admin → System health → Send test email**. If it fails, the page shows the
   exact reason and what to change under "Last email attempt".

## Option B — Brevo / Mailjet / your own domain mailbox
Same `.env` keys, using the SMTP host, port, login and key those services give you.

## Important
- The email that receives a password reset must be a REAL inbox. Accounts using addresses such as
  `mounib1@localhost` can never receive email — change the address in the profile/Users page.
- While email is not working you can still help someone: **System health → Account recovery link**
  creates a one-time link (valid 60 minutes) you can send them by WhatsApp or Messenger.
- Emails sent by free-hosted sites can land in Spam at first; ask people to check it.
