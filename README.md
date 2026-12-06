# towettNet

Combined PHP 8.2, MongoDB Atlas and Safaricom Daraja Wi-Fi billing portal.

## Included
- Existing users sign in through the existing MongoDB test_db.users collection.
- Public registration is disabled (the old signup URL returns 404).
- Legacy plaintext passwords are upgraded to password hashes after a successful login.
- Admin dashboard is restricted to the email in ADMIN_EMAIL.
- Original Wi-Fi package names, prices and durations are retained.
- STK Push payments and payment status are persisted in MongoDB.
- Successful Daraja callbacks create subscription records; duplicate callbacks do not create duplicate subscriptions.
- M-Pesa phone is stored as payment contact data and does not overwrite the account phone.

## Render deployment
Create a Web Service connected to this repository and use the included Dockerfile. Add the variables in .env.example to Render Environment settings. Keep MONGODB_DATABASE=test_db to use the existing accounts.

Set APP_BASE_URL to the public HTTPS service URL. Configure Daraja credentials and set MPESA_CALLBACK_URL to the public HTTPS URL ending in /mpesa_callback.php. The callback must be reachable by Safaricom. Set MPESA_ENV=sandbox for sandbox credentials or production for production credentials.

## Important
- No MongoDB or Daraja credentials are stored in this repository.
- Do not put real credentials in GitHub. Use Render environment variables.
- The old repository contained exposed credentials. Rotate the MongoDB database user's password and Daraja keys/passkey before deployment.
- Payment success is never simulated. A payment remains pending until the callback confirms it.
- The old free-access/router integration only returned a demo response. Actual router provisioning needs router/API details and is not represented as completed here.
- Password reset email requires SENDGRID_API_KEY, APP_BASE_URL, and MAIL_FROM_EMAIL.
