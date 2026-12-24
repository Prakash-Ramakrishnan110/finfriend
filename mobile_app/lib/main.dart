import 'package:flutter/material.dart';
import 'api_client.dart';

void main() {
  runApp(const FinFriendApp());
}

class FinFriendColors {
  static const brandRed = Color(0xFFFD1717);
  static const black = Color(0xFF111111);
  static const bg = Color(0xFFF5F6F8);
  static const white = Color(0xFFFFFFFF);
  static const success = Color(0xFF16A34A);
  static const warning = Color(0xFFD97706);
  static const danger = Color(0xFFDC2626);
  static const muted = Color(0xFF6B7280);
}

class FinFriendApp extends StatelessWidget {
  const FinFriendApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Devasena',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        scaffoldBackgroundColor: FinFriendColors.bg,
        colorScheme: ColorScheme.fromSeed(seedColor: FinFriendColors.brandRed),
        appBarTheme: const AppBarTheme(
          backgroundColor: FinFriendColors.white,
          foregroundColor: FinFriendColors.black,
          elevation: 0,
        ),
      ),
      home: const LoginScreen(),
    );
  }
}

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _nameCtrl = TextEditingController();
  final _mobileCtrl = TextEditingController();
  final _waCtrl = TextEditingController();
  final _passCtrl = TextEditingController();
  bool _isSignUp = false;
  bool _loading = false;
  bool _obscure = true;
  String? _error;

  Future<void> _submit() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    final res = _isSignUp
        ? await ApiClient.post('register.php', {
            'name': _nameCtrl.text.trim(),
            'mobile': _mobileCtrl.text.trim(),
            'whatsapp_no': _waCtrl.text.trim(),
            'password': _passCtrl.text,
          })
        : await ApiClient.post('login.php', {
            'mobile': _mobileCtrl.text.trim(),
            'password': _passCtrl.text,
          });
    if (!mounted) return;
    setState(() => _loading = false);
    if (res['ok'] == true && res['token'] != null) {
      ApiClient.token = res['token'] as String;
      final termsAccepted = res['terms_accepted'] == true;
      Navigator.of(context).pushReplacement(
        MaterialPageRoute(
          builder: (_) => termsAccepted ? const MainShell() : const TermsScreen(),
        ),
      );
    } else {
      setState(() => _error = (res['error'] ?? (_isSignUp ? 'Sign up failed' : 'Login failed')).toString());
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(20),
            child: Container(
              constraints: const BoxConstraints(maxWidth: 420),
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: FinFriendColors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFE5E7EB)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Center(
                    child: Column(
                      children: [
                        Image.asset('assets/finfriend-icon.png', height: 52, width: 52, fit: BoxFit.contain),
                        const SizedBox(height: 6),
                        const Text('Devasena', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: FinFriendColors.black)),
                      ],
                    ),
                  ),
                  const SizedBox(height: 6),
                  const Center(
                    child: Text('Customer App', style: TextStyle(fontSize: 13, color: FinFriendColors.muted, fontWeight: FontWeight.w600)),
                  ),
                  const SizedBox(height: 18),
                  Container(
                    padding: const EdgeInsets.all(4),
                    decoration: BoxDecoration(
                      color: FinFriendColors.bg,
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: GestureDetector(
                            onTap: () => setState(() { _isSignUp = false; _error = null; }),
                            child: Container(
                              padding: const EdgeInsets.symmetric(vertical: 10),
                              decoration: BoxDecoration(
                                color: !_isSignUp ? FinFriendColors.black : Colors.transparent,
                                borderRadius: BorderRadius.circular(8),
                              ),
                              alignment: Alignment.center,
                              child: Text('Sign In', style: TextStyle(fontWeight: FontWeight.w700, color: !_isSignUp ? FinFriendColors.white : FinFriendColors.muted)),
                            ),
                          ),
                        ),
                        Expanded(
                          child: GestureDetector(
                            onTap: () => setState(() { _isSignUp = true; _error = null; }),
                            child: Container(
                              padding: const EdgeInsets.symmetric(vertical: 10),
                              decoration: BoxDecoration(
                                color: _isSignUp ? FinFriendColors.black : Colors.transparent,
                                borderRadius: BorderRadius.circular(8),
                              ),
                              alignment: Alignment.center,
                              child: Text('Sign Up', style: TextStyle(fontWeight: FontWeight.w700, color: _isSignUp ? FinFriendColors.white : FinFriendColors.muted)),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 18),
                  if (_error != null)
                    Container(
                      padding: const EdgeInsets.all(12),
                      margin: const EdgeInsets.only(bottom: 14),
                      decoration: BoxDecoration(color: const Color(0xFFFEE2E2), borderRadius: BorderRadius.circular(10)),
                      child: Text(_error!, style: const TextStyle(color: FinFriendColors.danger, fontWeight: FontWeight.w600)),
                    ),
                  if (_isSignUp) ...[
                    TextField(
                      controller: _nameCtrl,
                      textCapitalization: TextCapitalization.words,
                      decoration: const InputDecoration(labelText: 'Full Name', border: OutlineInputBorder()),
                    ),
                    const SizedBox(height: 14),
                  ],
                  TextField(
                    controller: _mobileCtrl,
                    keyboardType: TextInputType.phone,
                    maxLength: 10,
                    decoration: const InputDecoration(labelText: 'Mobile Number', border: OutlineInputBorder(), counterText: ''),
                  ),
                  if (_isSignUp) ...[
                    const SizedBox(height: 14),
                    TextField(
                      controller: _waCtrl,
                      keyboardType: TextInputType.phone,
                      maxLength: 10,
                      decoration: const InputDecoration(labelText: 'WhatsApp Number (Optional)', border: OutlineInputBorder(), counterText: ''),
                    ),
                  ],
                  const SizedBox(height: 14),
                  TextField(
                    controller: _passCtrl,
                    obscureText: _obscure,
                    decoration: InputDecoration(
                      labelText: 'Password',
                      border: const OutlineInputBorder(),
                      suffixIcon: IconButton(
                        icon: Icon(_obscure ? Icons.visibility_off : Icons.visibility),
                        onPressed: () => setState(() => _obscure = !_obscure),
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),
                  SizedBox(
                    height: 48,
                    child: ElevatedButton(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: FinFriendColors.brandRed,
                        foregroundColor: FinFriendColors.white,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                      onPressed: _loading ? null : _submit,
                      child: Text(
                        _loading
                            ? (_isSignUp ? 'Creating Account...' : 'Signing in...')
                            : (_isSignUp ? 'Create Account & Continue' : 'Sign In'),
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class TermsScreen extends StatefulWidget {
  const TermsScreen({super.key});

  @override
  State<TermsScreen> createState() => _TermsScreenState();
}

class _TermsScreenState extends State<TermsScreen> {
  bool _acceptTerms = false;
  bool _acceptKyc = false;
  bool _acceptAlerts = true;
  bool _saving = false;
  String? _error;

  Future<void> _continue() async {
    if (!_acceptTerms || !_acceptKyc) {
      setState(() => _error = 'Please accept the Terms & Conditions and KYC Consent to continue.');
      return;
    }
    setState(() { _saving = true; _error = null; });
    final res = await ApiClient.post('accept_terms.php', {
      'accepted': true,
      'terms_version': '1.0',
    });
    if (!mounted) return;
    setState(() => _saving = false);
    if (res['ok'] == true) {
      Navigator.of(context).pushReplacement(
        MaterialPageRoute(builder: (_) => const MainShell()),
      );
    } else {
      setState(() => _error = (res['error'] ?? 'Could not save consent. Please try again.').toString());
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            Image.asset('assets/finfriend-icon.png', height: 28, width: 28),
            const SizedBox(width: 8),
            const Text('Terms & Conditions', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 18)),
          ],
        ),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: FinFriendColors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: const Color(0xFFE5E7EB)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: Column(
                    children: [
                      Image.asset('assets/finfriend-icon.png', height: 42, width: 42, fit: BoxFit.contain),
                      const SizedBox(height: 4),
                      const Text('Devasena', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: FinFriendColors.black)),
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                const Text(
                  'Before you begin your KYC and loan application, please review and accept the following:',
                  style: TextStyle(fontSize: 14, color: FinFriendColors.muted),
                ),
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: FinFriendColors.bg,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: const Color(0xFFE5E7EB)),
                  ),
                  child: const Text(
                    '1. Loan Transparency: All principal, interest, repayment schedule, and late fee terms are shown before you submit a loan request.\n'
                    '2. Privacy & Security: Your Aadhaar, PAN, and bank details are used strictly for KYC verification and loan servicing.\n'
                    '3. Fair Collection: Devasena never contacts your friends or family for recovery and sends reminders only during reasonable hours.',
                    style: TextStyle(fontSize: 13, height: 1.5, color: FinFriendColors.black),
                  ),
                ),
                const SizedBox(height: 12),
                CheckboxListTile(
                  value: _acceptTerms,
                  onChanged: (v) => setState(() => _acceptTerms = v ?? false),
                  contentPadding: EdgeInsets.zero,
                  title: const Text('I accept the Devasena Terms & Conditions and Privacy Policy *', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                ),
                CheckboxListTile(
                  value: _acceptKyc,
                  onChanged: (v) => setState(() => _acceptKyc = v ?? false),
                  contentPadding: EdgeInsets.zero,
                  title: const Text('I consent to KYC verification of my Aadhaar, PAN, and Bank account *', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                ),
                CheckboxListTile(
                  value: _acceptAlerts,
                  onChanged: (v) => setState(() => _acceptAlerts = v ?? false),
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Receive WhatsApp & SMS updates for KYC, due reminders, and receipts', style: TextStyle(fontSize: 13)),
                ),
                if (_error != null) ...[
                  const SizedBox(height: 8),
                  Text(_error!, style: const TextStyle(color: FinFriendColors.danger, fontWeight: FontWeight.w600, fontSize: 13)),
                ],
                const SizedBox(height: 16),
                SizedBox(
                  height: 48,
                  child: ElevatedButton(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: FinFriendColors.brandRed,
                      foregroundColor: FinFriendColors.white,
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                    onPressed: _saving ? null : _continue,
                    child: Text(_saving ? 'Saving...' : 'Accept & Continue', style: const TextStyle(fontWeight: FontWeight.w700)),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class MainShell extends StatefulWidget {
  const MainShell({super.key});

  @override
  State<MainShell> createState() => _MainShellState();
}

class _MainShellState extends State<MainShell> {
  int _tab = 0;
  bool _loading = true;
  bool _kycSubmitting = false;
  String? _error;
  String? _kycError;
  Map<String, dynamic> _home = {};
  final _aadhaarCtrl = TextEditingController();
  final _panCtrl = TextEditingController();
  final _bankNameCtrl = TextEditingController();
  final _bankAcCtrl = TextEditingController();
  final _ifscCtrl = TextEditingController();
  final _addressCtrl = TextEditingController();
  final _pinCtrl = TextEditingController();

  @override
  void initState() {
    super.initState();
    _loadHome();
  }

  Future<void> _loadHome() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    final res = await ApiClient.get('home.php');
    if (!mounted) return;
    setState(() {
      _loading = false;
      if (res['ok'] == true) {
        _home = res;
      } else {
        _error = (res['error'] ?? 'Failed to load data').toString();
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final lang = (_home['language'] ?? 'en').toString();
    final isTa = lang == 'ta';

    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            Image.asset('assets/finfriend-icon.png', height: 28, width: 28),
            const SizedBox(width: 8),
            Text(isTa ? 'Devasena (தமிழ்)' : 'Devasena', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18)),
          ],
        ),
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _loadHome),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(20),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!, textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        ElevatedButton(onPressed: _loadHome, child: const Text('Retry')),
                      ],
                    ),
                  ),
                )
              : IndexedStack(
                  index: _tab,
                  children: [
                    _buildHomeTab(isTa),
                    _buildLoanTab(isTa),
                    _buildDocsTab(isTa),
                    _buildMoreTab(isTa),
                  ],
                ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (i) => setState(() => _tab = i),
        destinations: [
          NavigationDestination(icon: const Icon(Icons.home_outlined), label: isTa ? 'முகப்பு' : 'Home'),
          NavigationDestination(icon: const Icon(Icons.credit_card), label: isTa ? 'கடன்' : 'My Loan'),
          NavigationDestination(icon: const Icon(Icons.badge_outlined), label: isTa ? 'ஆவணங்கள்' : 'Docs'),
          NavigationDestination(icon: const Icon(Icons.menu), label: isTa ? 'மேலும்' : 'More'),
        ],
      ),
    );
  }

  Widget _buildHomeTab(bool isTa) {
    final status = (_home['status'] ?? 'new').toString();
    final profile = (_home['profile'] as Map<String, dynamic>?) ?? {};
    final offer = (_home['offer'] as Map<String, dynamic>?) ?? {};
    final active = _home['active_loan'] as Map<String, dynamic>?;

    return RefreshIndicator(
      onRefresh: _loadHome,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text('${isTa ? 'வணக்கம்' : 'Hi'}, ${profile['name'] ?? ''}', style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
          const SizedBox(height: 12),
          _statusCard(status, offer, active, isTa),
        ],
      ),
    );
  }

  Widget _statusCard(String status, Map<String, dynamic> offer, Map<String, dynamic>? active, bool isTa) {
    String badge = status.toUpperCase().replaceAll('_', ' ');
    Color accent = FinFriendColors.brandRed;
    String title = 'Welcome to Devasena';
    String subtitle = '';
    Widget? action;

    switch (status) {
      case 'new':
        title = isTa ? 'KYC தொடங்கவும்' : 'Start Your KYC';
        subtitle = isTa ? 'கடன் பெற உங்கள் ஆவணங்களை பதிவேற்றவும்.' : 'Complete Aadhaar, Bank, and PAN verification to unlock loans.';
        action = ElevatedButton(
          onPressed: () => setState(() => _tab = 2),
          style: ElevatedButton.styleFrom(backgroundColor: FinFriendColors.brandRed, foregroundColor: Colors.white),
          child: Text(isTa ? 'KYC தொடங்கவும்' : 'Start KYC'),
        );
        break;
      case 'kyc_incomplete':
        accent = FinFriendColors.warning;
        title = 'KYC ${_home['kyc_percent'] ?? 0}% Complete';
        subtitle = 'Continue uploading the remaining KYC steps.';
        action = ElevatedButton(
          onPressed: () => setState(() => _tab = 2),
          style: ElevatedButton.styleFrom(backgroundColor: FinFriendColors.brandRed, foregroundColor: Colors.white),
          child: const Text('Continue KYC'),
        );
        break;
      case 'under_review':
        accent = FinFriendColors.warning;
        title = isTa ? 'KYC சரிபார்ப்பில் உள்ளது' : 'KYC Under Review';
        subtitle = 'Our team is verifying your submitted documents.';
        break;
      case 'kyc_rejected':
        accent = FinFriendColors.danger;
        title = 'KYC Rejected';
        subtitle = 'Rejected: ${((_home['rejected_docs'] as List?) ?? []).join(', ')}. Please re-upload.';
        action = ElevatedButton(
          onPressed: () => setState(() => _tab = 2),
          style: ElevatedButton.styleFrom(backgroundColor: FinFriendColors.brandRed, foregroundColor: Colors.white),
          child: const Text('Re-upload Documents'),
        );
        break;
      case 'kyc_approved':
        accent = FinFriendColors.success;
        title = 'Loan Offer: ₹${offer['principal'] ?? 4500}';
        subtitle = 'Total Repayment: ₹${offer['total_repayment'] ?? 5000} | Interest: ₹${offer['interest'] ?? 500} (${offer['flat_rate_percent'] ?? 11.11}%) | Late Fine: ₹${offer['fine_per_day'] ?? 70}/day.';
        action = ElevatedButton(
          onPressed: () async {
            final res = await ApiClient.post('apply_loan.php', {});
            if (!mounted) return;
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(content: Text(res['ok'] == true ? 'Loan request submitted!' : (res['error'] ?? 'Failed').toString())),
            );
            _loadHome();
          },
          style: ElevatedButton.styleFrom(backgroundColor: FinFriendColors.brandRed, foregroundColor: Colors.white),
          child: Text(isTa ? 'கடனுக்கு விண்ணப்பிக்கவும்' : 'Apply for Loan'),
        );
        break;
      case 'loan_requested':
        accent = FinFriendColors.warning;
        title = 'Loan Request Submitted';
        subtitle = 'Your application is awaiting approval and disbursement.';
        break;
      case 'loan_active':
        title = 'Balance: ₹${active?['balance'] ?? 0}';
        subtitle = 'Disbursed: ₹${active?['disbursed_amount'] ?? 0} | Paid: ₹${active?['paid'] ?? 0} | Next Due: ${active?['next_due_date'] ?? '-'} | Fine: ₹${active?['fine'] ?? 0}';
        action = ElevatedButton(
          onPressed: () => setState(() => _tab = 1),
          style: ElevatedButton.styleFrom(backgroundColor: FinFriendColors.brandRed, foregroundColor: Colors.white),
          child: const Text('View Schedule & Pay'),
        );
        break;
      case 'fully_paid':
        accent = FinFriendColors.success;
        title = 'Loan Closed';
        subtitle = 'All dues cleared (${_home['paid_loans_count'] ?? 0} loan(s)). No Dues status active.';
        break;
    }

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: FinFriendColors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE5E7EB)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
            decoration: BoxDecoration(color: accent.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(20)),
            child: Text(badge, style: TextStyle(color: accent, fontWeight: FontWeight.w700, fontSize: 11)),
          ),
          const SizedBox(height: 10),
          Text(title, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
          const SizedBox(height: 6),
          Text(subtitle, style: const TextStyle(color: FinFriendColors.muted, height: 1.4)),
          if (action != null) ...[const SizedBox(height: 14), SizedBox(width: double.infinity, height: 46, child: action)],
        ],
      ),
    );
  }

  Widget _buildLoanTab(bool isTa) {
    final sched = (_home['schedule'] as List?) ?? [];
    if (sched.isEmpty) {
      return const Center(child: Text('No active repayment schedule.'));
    }
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: sched.length,
      itemBuilder: (_, i) {
        final s = sched[i] as Map<String, dynamic>;
        final paid = s['status'] == 'Paid';
        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          child: ListTile(
            title: Text('Due: ${s['due_date']} — ₹${s['total']}', style: const TextStyle(fontWeight: FontWeight.w700)),
            subtitle: Text('Base: ₹${s['amount']} | Fine: ₹${s['fine']}'),
            trailing: Chip(
              label: Text(paid ? 'Paid' : 'Pending', style: TextStyle(color: paid ? FinFriendColors.success : FinFriendColors.warning, fontWeight: FontWeight.w700)),
            ),
          ),
        );
      },
    );
  }

  Widget _buildDocsTab(bool isTa) {
    final status = (_home['status'] ?? 'new').toString();
    final p = (_home['profile'] as Map<String, dynamic>?) ?? {};
    final needsInput = status == 'new' || status == 'kyc_incomplete' || status == 'kyc_rejected';

    if (!needsInput) {
      return ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: ListTile(
              title: const Text('Aadhaar (Masked)'),
              subtitle: Text((p['aadhaar_masked'] ?? '-').toString()),
            ),
          ),
          Card(
            child: ListTile(
              title: const Text('PAN Card'),
              subtitle: Text((p['pan'] ?? '-').toString()),
            ),
          ),
          Card(
            child: ListTile(
              title: const Text('Bank & IFSC'),
              subtitle: Text('${p['bank_name'] ?? '-'} (${p['ifsc'] ?? '-'})'),
            ),
          ),
        ],
      );
    }

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            color: FinFriendColors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFE5E7EB)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                isTa ? 'KYC விவரங்களை சமர்ப்பிக்கவும்' : 'Complete Your KYC',
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 6),
              const Text(
                'Enter your Aadhaar, PAN, Bank & Address details to unlock your loan offer.',
                style: TextStyle(fontSize: 13, color: FinFriendColors.muted),
              ),
              const SizedBox(height: 14),
              if (_kycError != null)
                Container(
                  padding: const EdgeInsets.all(10),
                  margin: const EdgeInsets.only(bottom: 12),
                  decoration: BoxDecoration(color: const Color(0xFFFEE2E2), borderRadius: BorderRadius.circular(8)),
                  child: Text(_kycError!, style: const TextStyle(color: FinFriendColors.danger, fontWeight: FontWeight.w600, fontSize: 13)),
                ),
              TextField(
                controller: _aadhaarCtrl,
                keyboardType: TextInputType.number,
                maxLength: 12,
                decoration: const InputDecoration(labelText: 'Aadhaar Number (12 digits) *', border: OutlineInputBorder(), counterText: ''),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _panCtrl,
                textCapitalization: TextCapitalization.characters,
                maxLength: 10,
                decoration: const InputDecoration(labelText: 'PAN Number (e.g. ABCDE1234F) *', border: OutlineInputBorder(), counterText: ''),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _bankNameCtrl,
                decoration: const InputDecoration(labelText: 'Bank Name *', border: OutlineInputBorder()),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _bankAcCtrl,
                keyboardType: TextInputType.number,
                decoration: const InputDecoration(labelText: 'Bank Account Number *', border: OutlineInputBorder()),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _ifscCtrl,
                textCapitalization: TextCapitalization.characters,
                maxLength: 11,
                decoration: const InputDecoration(labelText: 'IFSC Code *', border: OutlineInputBorder(), counterText: ''),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _addressCtrl,
                maxLines: 2,
                decoration: const InputDecoration(labelText: 'Residential Address *', border: OutlineInputBorder()),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _pinCtrl,
                keyboardType: TextInputType.number,
                maxLength: 6,
                decoration: const InputDecoration(labelText: 'PIN Code (6 digits) *', border: OutlineInputBorder(), counterText: ''),
              ),
              const SizedBox(height: 16),
              SizedBox(
                height: 48,
                child: ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: FinFriendColors.brandRed,
                    foregroundColor: FinFriendColors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  onPressed: _kycSubmitting
                      ? null
                      : () async {
                          setState(() { _kycSubmitting = true; _kycError = null; });
                          final res = await ApiClient.post('kyc_draft.php', {
                            'step': 4,
                            'submit': true,
                            'data': {
                              'aadhar': _aadhaarCtrl.text.trim(),
                              'pan': _panCtrl.text.trim().toUpperCase(),
                              'bank_name': _bankNameCtrl.text.trim(),
                              'bank_acno': _bankAcCtrl.text.trim(),
                              'bank_ifsc': _ifscCtrl.text.trim().toUpperCase(),
                              'address': _addressCtrl.text.trim(),
                              'pincode': _pinCtrl.text.trim(),
                            },
                          });
                          if (!mounted) return;
                          setState(() => _kycSubmitting = false);
                          if (res['ok'] == true && res['submitted'] == true) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(content: Text('KYC submitted for verification!')),
                            );
                            setState(() => _tab = 0);
                            _loadHome();
                          } else {
                            setState(() => _kycError = (res['error'] ?? 'Could not submit KYC').toString());
                          }
                        },
                  child: Text(_kycSubmitting ? 'Submitting KYC...' : 'Submit KYC for Verification', style: const TextStyle(fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildMoreTab(bool isTa) {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: ListTile(
            leading: const Icon(Icons.language),
            title: Text(isTa ? 'மொழி: தமிழ் (Switch to English)' : 'Language: English (Switch to Tamil)'),
            onTap: () async {
              final next = isTa ? 'en' : 'ta';
              await ApiClient.post('notifications.php', {'language': next, 'non_essential_opt_out': _home['non_essential_opt_out'] == true});
              _loadHome();
            },
          ),
        ),
        Card(
          child: ListTile(
            leading: const Icon(Icons.support_agent),
            title: const Text('Support & Complaints'),
            onTap: () async {
              await ApiClient.post('support.php', {'subject': 'App Support Request', 'message': 'Customer requested callback via mobile app.'});
              if (!mounted) return;
              ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Support ticket submitted!')));
            },
          ),
        ),
        Card(
          child: ListTile(
            leading: const Icon(Icons.delete_outline, color: FinFriendColors.danger),
            title: const Text('Request Account Deletion', style: TextStyle(color: FinFriendColors.danger)),
            onTap: () async {
              await ApiClient.post('support.php', {'action': 'delete_account', 'reason': 'Requested via mobile app'});
              if (!mounted) return;
              ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Account deletion request submitted.')));
            },
          ),
        ),
        Card(
          child: ListTile(
            leading: const Icon(Icons.logout),
            title: const Text('Logout'),
            onTap: () {
              ApiClient.token = null;
              Navigator.of(context).pushReplacement(MaterialPageRoute(builder: (_) => const LoginScreen()));
            },
          ),
        ),
      ],
    );
  }
}
