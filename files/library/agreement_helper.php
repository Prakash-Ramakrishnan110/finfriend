<?php
/**
 * Bilingual (English + Tamil) Loan Agreement & Digital Signature helper.
 */

const FF_AGREEMENT_VERSION = '1.0';

function ff_ensure_loan_agreements_table(DatabaseClass $db): void
{
    $db->prepareAndExecute(
        "CREATE TABLE IF NOT EXISTS loan_agreements (
            agreement_id BIGINT NOT NULL AUTO_INCREMENT,
            customer_id BIGINT NOT NULL,
            loan_request_id BIGINT NULL,
            loan_id BIGINT NULL,
            branch_id INT NOT NULL DEFAULT 0,
            agreement_version VARCHAR(20) NOT NULL DEFAULT '1.0',
            language VARCHAR(16) NOT NULL DEFAULT 'en',
            signature_mode VARCHAR(16) NOT NULL DEFAULT 'draw',
            typed_signature VARCHAR(150) NOT NULL DEFAULT '',
            signature_path VARCHAR(255) NOT NULL DEFAULT '',
            signature_hash CHAR(64) NOT NULL DEFAULT '',
            agreement_text_hash CHAR(64) NOT NULL DEFAULT '',
            signed_at DATETIME NOT NULL,
            ip_address VARCHAR(64) NOT NULL DEFAULT '',
            user_agent VARCHAR(255) NOT NULL DEFAULT '',
            PRIMARY KEY (agreement_id),
            KEY idx_la_customer (customer_id),
            KEY idx_la_loan_req (loan_request_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function ff_get_bilingual_agreement(): array
{
    $enClauses = [
        '1. Loan Facility & Repayment: Principal amount ₹4,500.00 disbursed in 1 unit. Total repayment is ₹5,000.00 in 2 equal installments of ₹2,500.00 each, due on +14 days (1st installment) and +29 days (2nd installment) from the disbursement date.',
        '2. Late Payment Fine: If any installment is not paid on or before its due date, a late fine of ₹70.00 per day applies from the day after the due date until paid.',
        '3. Payment Modes: Payments may be made only to an authorized Devasena Field Agent (with receipt) or via the official UPI/payment option shown inside the Devasena Passbook app.',
        '4. KYC & Data Consent: I confirm that my Aadhaar, PAN, bank account, and address details are true and correct, and I consent to Devasena storing and verifying them and sending repayment reminders via SMS, WhatsApp, or app notifications.',
        '5. Default & Resolution: Any overdue balance remains legally payable. Both parties agree to resolve disputes amicably or under applicable Indian law.',
    ];

    $taClauses = [
        '1. கடன் விவரம் & திருப்பிச் செலுத்துதல்: கடன் தொகை ₹4,500.00. மொத்த திருப்பிச் செலுத்தும் தொகை ₹5,000.00 ஆகும்; இது கடன் வழங்கப்பட்ட தேதியிலிருந்து +14வது நாளில் ₹2,500.00 (முதல் தவணை) மற்றும் +29வது நாளில் ₹2,500.00 (இரண்டாம் தவணை) என 2 சம தவணைகளாகச் செலுத்தப்பட வேண்டும்.',
        '2. தாமத அபராதம்: தவணைத் தேதியில் பணம் செலுத்தத் தவறினால், மறுநாள் முதல் செலுத்தும் நாள் வரை ஒரு நாளுக்கு ₹70.00 தாமத அபராதம் விதிக்கப்படும்.',
        '3. செலுத்தும் முறை: அங்கீகரிக்கப்பட்ட தேவசேனா முகவர் வழியாக (ரசீதுடன்) அல்லது தேவசேனா பாஸ்புக் செயலியில் காட்டப்படும் அதிகாரப்பூர்வ UPI/ஆன்லைன் வழியாக மட்டுமே பணம் செலுத்த வேண்டும்.',
        '4. KYC & தகவல் ஒப்புதல்: நான் வழங்கிய ஆதார், பான், வங்கி கணக்கு மற்றும் முகவரி விவரங்கள் அனைத்தும் உண்மையானவை என உறுதிப்படுத்துகிறேன். தவணை நினைவூட்டல்களை SMS, WhatsApp அல்லது செயலி மூலம் அனுப்ப சம்மதிக்கிறேன்.',
        '5. தகராறு & தீர்வு: நிலுவைத் தொகையை சட்டப்படி திருப்பிச் செலுத்த ஒப்புக்கொள்கிறேன். எழும் பிரச்சினைகள் இந்திய சட்டத்திற்கு உட்பட்டு தீர்க்கப்படும்.',
    ];

    $fullText = implode("\n", $enClauses) . "\n---\n" . implode("\n", $taClauses);

    return [
        'version' => FF_AGREEMENT_VERSION,
        'title_en' => 'Devasena Loan Agreement & Key Fact Statement',
        'title_ta' => 'தேவசேனா கடன் ஒப்பந்தம் மற்றும் முக்கிய விவரங்கள்',
        'summary' => [
            'principal' => 4500.00,
            'installment_amount' => 2500.00,
            'installment_count' => 2,
            'first_due_days' => 14,
            'second_due_days' => 29,
            'fine_per_day' => 70.00,
        ],
        'clauses_en' => $enClauses,
        'clauses_ta' => $taClauses,
        'text_hash' => hash('sha256', $fullText),
    ];
}
