# towettNet

Combined PHP 8.2, MongoDB and Safaricom Daraja Wi-Fi billing portal.

Public registration is disabled. Existing users sign in through the existing MongoDB test_db.users collection. Set MONGODB_URI, MONGODB_DATABASE=test_db, ADMIN_EMAIL=ronaldkiprotich001@gmail.com, Daraja credentials and a public HTTPS MPESA_CALLBACK_URL in the hosting environment. Never commit real credentials.

M-Pesa payments are marked paid only after a Daraja callback. Payment phone numbers, receipts and subscriptions are stored separately from account profile data.
