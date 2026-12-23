# FinFriend Go-Live Checklist (Reminders for Later)

1. **Rotate & Configure `.env` Credentials**
   - New production MySQL password (`DB_USER`, `DB_PASS`, `DB_NAME`)
   - DLT SMS keys (`SMS_API_KEY`, `SMS_USERNAME`, `SMS_SENDER_ID`, `SMS_PEID`) + DLT Template IDs in **Admin -> Messages**
   - Official WhatsApp Cloud API (`WA_PHONE_NUMBER_ID`, `WA_ACCESS_TOKEN`) + Meta-approved English & Tamil templates
   - Google Maps API key (restricted to `finfriend.co.in/*`)

2. **Protect KYC Uploads & Enforce HTTPS**
   - Enable SSL/HTTPS on `finfriend.co.in`
   - Block public directory access to `files/uploads/` and `files/profile/` (or move outside the web root)

3. **Update & Rebuild Android APK for Production**
   - Update `ApiClient.baseUrl` in `mobile_app/lib/api_client.dart` to `https://finfriend.co.in/api/v1`
   - Run `flutter build apk --release` and copy to `files/downloads/finfriend-customer.apk`

4. **Confirm Official Loan & Fine Rules**
   - Review `files/library/LoanCalculator.php` (`DEFAULT_UNIT_AMOUNT`, `DEFAULT_FINE_PER_DAY`, installment days)

5. **Payment Gateway & KYC API (Optional Upgrades)**
   - Connect Razorpay / Cashfree for online repayments (`customer_app/pay.php` + mobile app)
   - Connect Cashfree / Surepass / Setu for automated PAN, Bank Penny-Drop, and DigiLocker KYC

6. **Server Cron & Daily Backups**
   - Schedule `cron/send_messages.php` every 5 minutes (see `cron/CRON_SETUP.md`)
   - Schedule daily `mysqldump` backups of `u259202658_fin_friend`
