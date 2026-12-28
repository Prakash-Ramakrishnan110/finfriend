import 'dart:convert';
import 'dart:ui' as ui;
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'api_client.dart';
import 'native_launcher_io.dart' if (dart.library.html) 'native_launcher_web.dart';

@pragma('vm:entry-point')
Future<void> _firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  try {
    await Firebase.initializeApp();
  } catch (_) {}
}

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  if (!kIsWeb) {
    try {
      await Firebase.initializeApp();
      FirebaseMessaging.onBackgroundMessage(_firebaseMessagingBackgroundHandler);
    } catch (_) {}
  }
  runApp(const FinFriendApp());
}

class AppPushState {
  static String status = 'Checking push notifications...';
  static bool registered = false;
}

class DevasenaColors {
  static const brandRed = Color(0xFFFD1717);
  static const black = Color(0xFF111111);
  static const bg = Color(0xFFF5F6F8);
  static const white = Color(0xFFFFFFFF);
  static const muted = Color(0xFF6B7280);
  static const border = Color(0xFFE5E7EB);
  static const success = Color(0xFF16A34A);
  static const warning = Color(0xFFF59E0B);
  static const danger = Color(0xFFDC2626);
  static const blue = Color(0xFF2563EB);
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
        scaffoldBackgroundColor: DevasenaColors.bg,
        colorScheme: ColorScheme.fromSeed(seedColor: DevasenaColors.brandRed),
        appBarTheme: const AppBarTheme(
          backgroundColor: DevasenaColors.white,
          foregroundColor: DevasenaColors.black,
          elevation: 0,
        ),
      ),
      home: const AuthScreen(),
    );
  }
}

class AuthScreen extends StatefulWidget {
  const AuthScreen({super.key});

  @override
  State<AuthScreen> createState() => _AuthScreenState();
}

class _AuthScreenState extends State<AuthScreen> {
  final _mobileCtrl = TextEditingController();
  final _passCtrl = TextEditingController();
  bool _obscure = true;
  bool _loading = false;
  String? _error;

  Future<void> _submit() async {
    setState(() {
      _error = null;
      _loading = true;
    });
    try {
      final mobile = _mobileCtrl.text.trim();
      final password = _passCtrl.text;
      if (mobile.length != 10 || password.isEmpty) {
        setState(() {
          _error = 'Enter your 10-digit mobile number and password.';
          _loading = false;
        });
        return;
      }
      final res = await ApiClient.post('login.php', {
        'mobile': mobile,
        'password': password,
      });
      if (res['ok'] == true && res['token'] != null) {
        ApiClient.token = res['token'].toString();
        if (!mounted) return;
        if (res['must_change_password'] == true) {
          Navigator.of(context).pushReplacement(
            MaterialPageRoute(builder: (_) => const ForceChangePasswordScreen()),
          );
        } else {
          Navigator.of(context).pushReplacement(
            MaterialPageRoute(builder: (_) => const PassbookShell()),
          );
        }
      } else {
        setState(() => _error = (res['error'] ?? 'Login failed').toString());
      }
    } catch (e) {
      setState(() => _error = 'Network error: $e');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(20),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Container(
                padding: const EdgeInsets.all(24),
                decoration: BoxDecoration(
                  color: DevasenaColors.white,
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(color: DevasenaColors.border),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Center(
                      child: Image.asset('assets/finfriend-logo.png', height: 78, fit: BoxFit.contain),
                    ),
                    const SizedBox(height: 6),
                    const Center(
                      child: Text(
                        'Customer Passbook',
                        style: TextStyle(fontSize: 13, color: DevasenaColors.muted, fontWeight: FontWeight.w700),
                      ),
                    ),
                    const SizedBox(height: 20),
                    if (_error != null) ...[
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: const Color(0xFFFEE2E2),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Text(_error!, style: const TextStyle(color: DevasenaColors.danger, fontWeight: FontWeight.w600)),
                      ),
                      const SizedBox(height: 12),
                    ],
                    TextField(
                      controller: _mobileCtrl,
                      keyboardType: TextInputType.phone,
                      maxLength: 10,
                      decoration: const InputDecoration(
                        labelText: 'Mobile Number',
                        counterText: '',
                        border: OutlineInputBorder(),
                      ),
                    ),
                    const SizedBox(height: 12),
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
                    const SizedBox(height: 16),
                    ElevatedButton(
                      onPressed: _loading ? null : _submit,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: DevasenaColors.brandRed,
                        foregroundColor: DevasenaColors.white,
                        minimumSize: const Size.fromHeight(48),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                      child: _loading
                          ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                          : const Text('Sign In', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                    ),
                    const SizedBox(height: 18),
                    Row(
                      children: [
                        const Expanded(child: Divider()),
                        Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 10),
                          child: Text('NEW CUSTOMER?', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: DevasenaColors.muted)),
                        ),
                        const Expanded(child: Divider()),
                      ],
                    ),
                    const SizedBox(height: 12),
                    ElevatedButton.icon(
                      onPressed: () {
                        Navigator.of(context).push(
                          MaterialPageRoute(builder: (_) => const AccountRequestScreen()),
                        );
                      },
                      icon: const Icon(Icons.person_add_alt_1_outlined, size: 18),
                      label: const Text('Request New Account', style: TextStyle(fontWeight: FontWeight.w700)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: DevasenaColors.black,
                        foregroundColor: DevasenaColors.white,
                        minimumSize: const Size.fromHeight(46),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                    const SizedBox(height: 8),
                    const Text(
                      'Submit your details and our branch team will call you to complete verification and activate your passbook.',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 11, color: DevasenaColors.muted),
                    ),
                    const SizedBox(height: 10),
                    const Text(
                      '24/7 Secure Passbook • Encrypted Login',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: DevasenaColors.success),
                    ),
                    const SizedBox(height: 6),
                    Wrap(
                      alignment: WrapAlignment.center,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        TextButton(
                          onPressed: () {
                            Navigator.of(context).push(
                              MaterialPageRoute(builder: (_) => const PrivacyPolicyScreen()),
                            );
                          },
                          child: const Text('Privacy Policy', style: TextStyle(fontSize: 11, color: DevasenaColors.muted)),
                        ),
                        const Text('•', style: TextStyle(color: DevasenaColors.muted)),
                        TextButton(
                          onPressed: () => NativeLauncher.openUrl('tel:7418132954'),
                          child: const Text('Call Support', style: TextStyle(fontSize: 11, color: DevasenaColors.muted)),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class PassbookShell extends StatefulWidget {
  const PassbookShell({super.key});

  @override
  State<PassbookShell> createState() => _PassbookShellState();
}

class _PassbookShellState extends State<PassbookShell> {
  int _tab = 0;
  bool _loading = true;
  String? _error;
  Map<String, dynamic> _data = {};

  final _utrCtrl = TextEditingController();
  bool _submittingPay = false;

  @override
  void initState() {
    super.initState();
    _load();
    _initPushNotifications();
  }

  Future<void> _initPushNotifications() async {
    if (kIsWeb) return;
    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp();
      }
      final fm = FirebaseMessaging.instance;
      final settings = await fm.requestPermission(alert: true, badge: true, sound: true);
      if (settings.authorizationStatus == AuthorizationStatus.denied) {
        if (mounted) {
          setState(() => AppPushState.status = 'Push blocked: allow Notifications in Phone Settings');
        }
        return;
      }
      final token = await fm.getToken();
      if (token == null || token.isEmpty) {
        if (mounted) {
          setState(() => AppPushState.status = 'Push error: empty FCM token');
        }
        return;
      }
      final regRes = await ApiClient.post('register_device.php', {'fcm_token': token, 'platform': 'android'});
      if (regRes['ok'] == true) {
        AppPushState.registered = true;
        if (mounted) {
          setState(() => AppPushState.status = 'Push notifications: Active');
        }
      } else {
        if (mounted) {
          setState(() => AppPushState.status = 'Push sync failed: ${regRes['error'] ?? 'unknown'}');
        }
      }
      fm.onTokenRefresh.listen((newToken) async {
        if (newToken.isNotEmpty) {
          try {
            await ApiClient.post('register_device.php', {'fcm_token': newToken, 'platform': 'android'});
          } catch (_) {}
        }
      });
      FirebaseMessaging.onMessage.listen((msg) {
        if (!mounted) return;
        final title = msg.notification?.title ?? 'Devasena';
        final body = msg.notification?.body ?? '';
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(body.isNotEmpty ? '$title: $body' : title)),
        );
        _load();
      });
    } catch (e) {
      if (mounted) {
        setState(() => AppPushState.status = 'Push error: $e');
      }
    }
  }

  Future<void> _load() async {
    if (!AppPushState.registered) {
      _initPushNotifications();
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ApiClient.get('home.php');
      if (res['ok'] == true) {
        setState(() => _data = res);
      } else {
        setState(() => _error = (res['error'] ?? 'Failed to load passbook').toString());
      }
    } catch (e) {
      setState(() => _error = 'Network error: $e');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  bool get _isTa => (_data['language'] ?? 'en') == 'ta';
  Map<String, dynamic> get _cfg => Map<String, dynamic>.from(_data['app_config'] ?? {});
  Map<String, dynamic> get _profile => Map<String, dynamic>.from(_data['profile'] ?? {});
  Map<String, dynamic>? get _loan => _data['active_loan'] is Map ? Map<String, dynamic>.from(_data['active_loan']) : null;
  List<dynamic> get _schedule => List<dynamic>.from(_data['schedule'] ?? []);
  List<dynamic> get _proofs => List<dynamic>.from(_data['payment_proofs'] ?? []);

  Future<void> _toggleLanguage() async {
    final nextLang = _isTa ? 'en' : 'ta';
    await ApiClient.post('notifications.php', {'language': nextLang, 'non_essential_opt_out': _data['non_essential_opt_out'] == true});
    _load();
  }

  double _nextDueAmount() {
    for (final row in _schedule) {
      if (row['status'] != 'Paid') {
        return ((row['total'] ?? row['amount'] ?? 0) as num).toDouble();
      }
    }
    return ((_loan?['balance'] ?? 0) as num).toDouble();
  }

  int _nextScheduleId() {
    for (final row in _schedule) {
      if (row['status'] != 'Paid') {
        return (row['schedule_id'] ?? 0) as int;
      }
    }
    return 0;
  }

  Future<void> _payViaRazorpay() async {
    final amt = _nextDueAmount();
    if (amt <= 0) {
      _toast(_isTa ? 'நிலுவைத் தொகை இல்லை.' : 'No balance due.');
      return;
    }
    setState(() => _submittingPay = true);
    try {
      final res = await ApiClient.post('payment.php', {
        'action': 'create_razorpay_link',
        'amount': amt,
        'loan_disbursed_id': _loan?['loan_disbursed_id'] ?? 0,
        'schedule_id': _nextScheduleId(),
      });
      if (res['ok'] != true) {
        _toast((res['error'] ?? 'Payment error').toString());
        return;
      }
      if (res['test_mode'] == true) {
        if (!mounted) return;
        final confirm = await showDialog<bool>(
          context: context,
          builder: (ctx) => AlertDialog(
            title: const Text('Razorpay (Test Mode)'),
            content: Text('Razorpay live keys are not added yet.\n\nSimulate an instant ₹${amt.toStringAsFixed(0)} payment?\nRef: ${res['reference_id']}'),
            actions: [
              TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
              ElevatedButton(
                onPressed: () => Navigator.pop(ctx, true),
                style: ElevatedButton.styleFrom(backgroundColor: DevasenaColors.blue, foregroundColor: Colors.white),
                child: const Text('Simulate Pay'),
              ),
            ],
          ),
        );
        if (confirm == true) {
          await ApiClient.post('payment.php', {
            'action': 'confirm_razorpay_test',
            'amount': amt,
            'reference_id': res['reference_id'],
            'loan_disbursed_id': _loan?['loan_disbursed_id'] ?? 0,
            'schedule_id': _nextScheduleId(),
          });
          _toast('Test Razorpay payment recorded!');
          _load();
        }
      } else if (res['payment_url'] != null) {
        await NativeLauncher.openUrl(res['payment_url'].toString());
      }
    } catch (e) {
      _toast('Error: $e');
    } finally {
      if (mounted) setState(() => _submittingPay = false);
    }
  }

  Future<void> _openUpiApp(double amt) async {
    final upiId = (_cfg['upi_id'] ?? '').toString().trim();
    if (upiId.isEmpty) {
      _toast('UPI payment is not enabled yet. Please contact your branch or agent.');
      return;
    }
    final url = 'upi://pay?pa=${Uri.encodeComponent(upiId)}&pn=Devasena&am=${amt.toStringAsFixed(2)}&cu=INR&tn=${Uri.encodeComponent('Devasena Payment')}';
    final ok = await NativeLauncher.openUrl(url);
    if (!ok) {
      _toast('No UPI app found. Copy UPI ID ($upiId) and pay from GPay/PhonePe.');
    }
  }

  Future<void> _submitUtr() async {
    final utr = _utrCtrl.text.trim();
    final amt = _nextDueAmount();
    if (utr.length < 8) {
      _toast('Enter a valid 12-digit UTR / Reference number.');
      return;
    }
    setState(() => _submittingPay = true);
    try {
      final res = await ApiClient.post('payment.php', {
        'action': 'submit_utr',
        'amount': amt > 0 ? amt : 1000,
        'utr': utr,
        'loan_disbursed_id': _loan?['loan_disbursed_id'] ?? 0,
        'schedule_id': _nextScheduleId(),
      });
      if (res['ok'] == true) {
        _utrCtrl.clear();
        _toast((res['message'] ?? 'UTR submitted').toString());
        _load();
      } else {
        _toast((res['error'] ?? 'Could not submit UTR').toString());
      }
    } catch (e) {
      _toast('Error: $e');
    } finally {
      if (mounted) setState(() => _submittingPay = false);
    }
  }

  void _toast(String msg) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
  }

  @override
  Widget build(BuildContext context) {
    final titles = _isTa
        ? ['தேவசேனா', 'கணக்கு', 'பணம் செலுத்து', 'ரசீதுகள்', 'மேலும்']
        : ['Devasena', 'Account', 'Pay', 'Receipts', 'More'];
    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            Image.asset('assets/finfriend-icon.png', height: 26, width: 26),
            const SizedBox(width: 8),
            Text(titles[_tab], style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18)),
          ],
        ),
        actions: [
          Stack(
            alignment: Alignment.center,
            children: [
              IconButton(
                icon: const Icon(Icons.notifications_none_rounded),
                tooltip: _isTa ? 'அறிவிப்புகள்' : 'Notifications',
                onPressed: () async {
                  await Navigator.of(context).push(
                    MaterialPageRoute(builder: (_) => NotificationsScreen(initialTamil: _isTa)),
                  );
                  _load();
                },
              ),
              if (((_data['unread_notifications'] ?? 0) as num).toInt() > 0)
                Positioned(
                  top: 8,
                  right: 8,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                    decoration: BoxDecoration(
                      color: DevasenaColors.brandRed,
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      '${((_data['unread_notifications'] ?? 0) as num).toInt()}',
                      style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.w800),
                    ),
                  ),
                ),
            ],
          ),
          TextButton(
            onPressed: _toggleLanguage,
            child: Text(_isTa ? 'EN' : 'தமிழ்', style: const TextStyle(fontWeight: FontWeight.w700, color: DevasenaColors.brandRed)),
          ),
          IconButton(icon: const Icon(Icons.refresh), onPressed: _load),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: DevasenaColors.brandRed))
          : _error != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!, style: const TextStyle(color: DevasenaColors.danger)),
                        const SizedBox(height: 12),
                        ElevatedButton(onPressed: _load, child: const Text('Retry')),
                      ],
                    ),
                  ),
                )
              : IndexedStack(
                  index: _tab,
                  children: [
                    _buildHomeTab(),
                    _buildLoanTab(),
                    _buildPayTab(),
                    _buildReceiptsTab(),
                    _buildMoreTab(),
                  ],
                ),
      bottomNavigationBar: BottomNavigationBar(
        currentIndex: _tab,
        selectedItemColor: DevasenaColors.brandRed,
        unselectedItemColor: DevasenaColors.muted,
        type: BottomNavigationBarType.fixed,
        onTap: (i) => setState(() => _tab = i),
        items: [
          BottomNavigationBarItem(icon: const Icon(Icons.home_outlined), label: _isTa ? 'முகப்பு' : 'Home'),
          BottomNavigationBarItem(icon: const Icon(Icons.account_balance_wallet_outlined), label: _isTa ? 'கணக்கு' : 'Account'),
          BottomNavigationBarItem(icon: const Icon(Icons.qr_code_2), label: _isTa ? 'செலுத்து' : 'Pay'),
          BottomNavigationBarItem(icon: const Icon(Icons.receipt_long_outlined), label: _isTa ? 'ரசீதுகள்' : 'Receipts'),
          BottomNavigationBarItem(icon: const Icon(Icons.menu), label: _isTa ? 'மேலும்' : 'More'),
        ],
      ),
    );
  }

  Widget _buildHomeTab() {
    final loan = _loan;
    final paid = ((loan?['paid'] ?? 0) as num).toDouble();
    final balance = ((loan?['balance'] ?? 0) as num).toDouble();
    final total = paid + balance;
    final progress = total > 0 ? (paid / total).clamp(0.0, 1.0) : 0.0;
    final nextDue = _nextDueAmount();
    final paidCount = _schedule.where((e) => e['status'] == 'Paid').length;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          _buildStatusTrackerCard(),
          const SizedBox(height: 12),
          if (loan != null && balance > 0)
            Container(
              margin: const EdgeInsets.only(bottom: 12),
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
              decoration: BoxDecoration(
                color: const Color(0xFFFEF3C7),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFFCD34D)),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    _isTa ? 'செலுத்த வேண்டியது: ₹${nextDue.toStringAsFixed(0)}' : 'NEXT DUE: ₹${nextDue.toStringAsFixed(0)}',
                    style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 12, color: Color(0xFF92400E)),
                  ),
                  Text(
                    (loan['next_due_date'] ?? '-').toString(),
                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12, color: Color(0xFF92400E)),
                  ),
                ],
              ),
            ),
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              color: DevasenaColors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: DevasenaColors.border),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      loan != null ? 'Account #DV-${loan['loan_disbursed_id']}' : 'Passbook Account',
                      style: const TextStyle(fontSize: 12, color: DevasenaColors.muted, fontWeight: FontWeight.w600),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: const Color(0xFFDCFCE7),
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        loan != null ? 'Active' : 'Up to Date',
                        style: const TextStyle(color: DevasenaColors.success, fontSize: 11, fontWeight: FontWeight.w700),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Text(
                  '₹${balance.toStringAsFixed(0)}',
                  style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w800, color: DevasenaColors.black),
                ),
                Text(
                  _isTa ? 'மீதமுள்ள தொகை' : 'Balance Due',
                  style: const TextStyle(fontSize: 12, color: DevasenaColors.muted),
                ),
                const SizedBox(height: 10),
                ClipRRect(
                  borderRadius: BorderRadius.circular(999),
                  child: LinearProgressIndicator(
                    value: progress,
                    minHeight: 8,
                    backgroundColor: DevasenaColors.border,
                    color: DevasenaColors.brandRed,
                  ),
                ),
                const SizedBox(height: 8),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text('Paid: ₹${paid.toStringAsFixed(0)}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
                    Text('Total: ₹${total.toStringAsFixed(0)}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: const Color(0xFFFFF5F5),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: const Color(0xFFFECACA)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text('QUICK PAYMENT', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF991B1B))),
                const SizedBox(height: 4),
                Text(
                  _isTa ? 'Razorpay அல்லது UPI மூலம் உடனடியாக செலுத்தவும்' : 'Pay via Razorpay (Instant) or Direct UPI',
                  style: const TextStyle(fontSize: 13, color: DevasenaColors.black),
                ),
                const SizedBox(height: 10),
                ElevatedButton(
                  onPressed: () => setState(() => _tab = 2),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: DevasenaColors.brandRed,
                    foregroundColor: Colors.white,
                    minimumSize: const Size.fromHeight(44),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  child: Text(
                    nextDue > 0 ? 'Pay ₹${nextDue.toStringAsFixed(0)} Now' : 'Open Pay Options',
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: DevasenaColors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: DevasenaColors.border),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(_isTa ? 'கணக்கு சுருக்கம்' : 'Account Summary', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
                const Divider(height: 20),
                _summaryRow(_isTa ? 'செலுத்திய தவணைகள்' : 'Installments Paid', '$paidCount / ${_schedule.length}'),
                const SizedBox(height: 8),
                _summaryRow(_isTa ? 'கிளை' : 'Branch', (_profile['branch_name'] ?? 'Main Branch').toString()),
                const SizedBox(height: 8),
                _summaryRow(_isTa ? 'முடிந்த கணக்குகள்' : 'Settled Accounts', '${_data['paid_loans_count'] ?? 0}'),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: DevasenaColors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: DevasenaColors.border),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(_isTa ? 'சமீபத்திய கட்டணங்கள்' : 'Recent Payments', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
                    InkWell(
                      onTap: () => setState(() => _tab = 3),
                      child: const Text('View All →', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: DevasenaColors.brandRed)),
                    ),
                  ],
                ),
                const Divider(height: 18),
                if (_schedule.where((e) => e['status'] == 'Paid').isEmpty)
                  const Text('No payments recorded yet.', style: TextStyle(fontSize: 12, color: DevasenaColors.muted))
                else
                  ..._schedule.where((e) => e['status'] == 'Paid').toList().reversed.take(3).map((s) => Padding(
                        padding: const EdgeInsets.symmetric(vertical: 4),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text('${s['paid_date'] ?? s['due_date']}', style: const TextStyle(fontSize: 13)),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(color: const Color(0xFFDCFCE7), borderRadius: BorderRadius.circular(999)),
                              child: Text('₹${s['total']} Paid', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: DevasenaColors.success)),
                            ),
                          ],
                        ),
                      )),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _summaryRow(String k, String v) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(k, style: const TextStyle(color: DevasenaColors.muted, fontSize: 13)),
        Text(v, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
      ],
    );
  }

  Widget _buildStatusTrackerCard() {
    final st = (_data['status'] ?? 'new').toString();
    final steps = [
      {'key': 'request', 'label': _isTa ? 'கோரிக்கை' : 'Request'},
      {'key': 'kyc', 'label': 'Verified'},
      {'key': 'approved', 'label': _isTa ? 'ஒப்புதல்' : 'Approved'},
      {'key': 'active', 'label': _isTa ? 'செயலில்' : 'Active'},
      {'key': 'closed', 'label': _isTa ? 'முடிந்தது' : 'Closed'},
    ];
    int activeStep = 0;
    if (st == 'kyc_incomplete' || st == 'under_review' || st == 'kyc_rejected') {
      activeStep = 1;
    } else if (st == 'kyc_approved' || st == 'loan_requested') {
      activeStep = 2;
    } else if (st == 'loan_active') {
      activeStep = 3;
    } else if (st == 'fully_paid') {
      activeStep = 4;
    }
    final isRejected = st == 'kyc_rejected';

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: DevasenaColors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: DevasenaColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                _isTa ? 'கணக்கு நிலை' : 'Account Progress',
                style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13),
              ),
              Text(
                isRejected ? 'Verification Attention Needed' : steps[activeStep]['label']!,
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  color: isRejected ? DevasenaColors.danger : DevasenaColors.brandRed,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: steps.asMap().entries.map((entry) {
              final i = entry.key;
              final done = i <= activeStep && !(isRejected && i == 1);
              final err = isRejected && i == 1;
              return Expanded(
                child: Column(
                  children: [
                    Container(
                      height: 6,
                      margin: const EdgeInsets.symmetric(horizontal: 2),
                      decoration: BoxDecoration(
                        color: err
                            ? DevasenaColors.danger
                            : (done ? DevasenaColors.success : DevasenaColors.border),
                        borderRadius: BorderRadius.circular(999),
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      entry.value['label']!,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: done || err ? FontWeight.w700 : FontWeight.w500,
                        color: err
                            ? DevasenaColors.danger
                            : (done ? DevasenaColors.black : DevasenaColors.muted),
                      ),
                    ),
                  ],
                ),
              );
            }).toList(),
          ),
        ],
      ),
    );
  }

  String _friendlyStatusLabel(String st) {
    switch (st) {
      case 'loan_active':
        return 'ACTIVE';
      case 'loan_requested':
        return 'REQUESTED';
      case 'kyc_rejected':
        return 'VERIFICATION NEEDED';
      case 'kyc_approved':
        return 'VERIFIED';
      case 'kyc_incomplete':
      case 'under_review':
        return 'UNDER REVIEW';
      case 'fully_paid':
        return 'SETTLED';
      default:
        return 'NEW';
    }
  }

  Widget _buildLoanTab() {
    final loan = _loan;
    final paid = ((loan?['paid'] ?? 0) as num).toDouble();
    final balance = ((loan?['balance'] ?? 0) as num).toDouble();
    final fine = ((loan?['fine'] ?? 0) as num).toDouble();
    final status = (_data['status'] ?? 'new').toString();

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: DevasenaColors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: DevasenaColors.border),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(_isTa ? 'கணக்கு விவரம்' : 'Account Status & Schedule', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                const Divider(height: 18),
                _summaryRow('Status', _friendlyStatusLabel(status)),
                const SizedBox(height: 8),
                _summaryRow('Account Amount', '₹${((loan?['disbursed_amount'] ?? 0) as num).toStringAsFixed(0)}'),
                const SizedBox(height: 8),
                _summaryRow('Paid', '₹${paid.toStringAsFixed(0)}'),
                const SizedBox(height: 8),
                _summaryRow('Remaining Balance', '₹${balance.toStringAsFixed(0)}'),
                const SizedBox(height: 8),
                _summaryRow('Late Fee', '₹${fine.toStringAsFixed(0)}'),
                if (loan != null && loan['next_due_date'] != null) ...[
                  const SizedBox(height: 8),
                  _summaryRow('Next Due Date', loan['next_due_date'].toString()),
                ],
              ],
            ),
          ),
          if (loan == null) ...[
            const SizedBox(height: 14),
            ElevatedButton.icon(
              onPressed: () async {
                final done = await Navigator.of(context).push<bool>(
                  MaterialPageRoute(
                    builder: (_) => LoanAgreementSignScreen(
                      initialTamil: _isTa,
                      submitLoanAfterSign: true,
                    ),
                  ),
                );
                if (done == true) {
                  _load();
                }
              },
              icon: const Icon(Icons.draw_outlined, size: 18),
              label: Text(
                _isTa ? 'ஒப்பந்தத்தில் கையொப்பமிட்டு கடன் விண்ணப்பிக்கவும்' : 'Sign Agreement & Apply for ₹4,500 Loan',
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: DevasenaColors.brandRed,
                foregroundColor: Colors.white,
                minimumSize: const Size.fromHeight(48),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
          ],
          const SizedBox(height: 14),
          Text(_isTa ? 'திருப்பிச் செலுத்தும் அட்டவணை' : 'Repayment Schedule', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
          const SizedBox(height: 8),
          if (_schedule.isEmpty)
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                color: DevasenaColors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: DevasenaColors.border),
              ),
              child: const Text('No active payment schedule yet.', style: TextStyle(color: DevasenaColors.muted)),
            )
          else
            ..._schedule.asMap().entries.map((entry) {
              final idx = entry.key + 1;
              final s = entry.value;
              final isPaid = s['status'] == 'Paid';
              final sFine = ((s['fine'] ?? 0) as num).toDouble();
              final sBase = ((s['amount'] ?? 0) as num).toDouble();
              final sTotal = ((s['total'] ?? 0) as num).toDouble();
              return Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: DevasenaColors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: isPaid ? const Color(0xFFBBF7D0) : DevasenaColors.border),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          _isTa ? 'தவணை #$idx' : 'Installment #$idx',
                          style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                            color: isPaid ? const Color(0xFFDCFCE7) : const Color(0xFFFEF3C7),
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            isPaid ? (_isTa ? 'செலுத்தப்பட்டது' : 'Paid') : (_isTa ? 'நிலுவை' : 'Pending'),
                            style: TextStyle(
                              color: isPaid ? DevasenaColors.success : const Color(0xFF92400E),
                              fontWeight: FontWeight.w700,
                              fontSize: 12,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          '${_isTa ? 'கடைசி தேதி' : 'Due Date'}: ${s['due_date']}',
                          style: const TextStyle(fontSize: 13, color: DevasenaColors.muted, fontWeight: FontWeight.w600),
                        ),
                        Text(
                          '₹${sTotal.toStringAsFixed(0)}',
                          style: TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.w800,
                            color: isPaid ? DevasenaColors.success : DevasenaColors.black,
                          ),
                        ),
                      ],
                    ),
                    if (sFine > 0) ...[
                      const SizedBox(height: 4),
                      Text(
                        'Base ₹${sBase.toStringAsFixed(0)} + Late Fee ₹${sFine.toStringAsFixed(0)}',
                        style: const TextStyle(fontSize: 12, color: DevasenaColors.danger, fontWeight: FontWeight.w600),
                      ),
                    ],
                  ],
                ),
              );
            }),
          if (loan != null) ...[
            const SizedBox(height: 8),
            OutlinedButton.icon(
              onPressed: () {
                Navigator.of(context).push(
                  MaterialPageRoute(
                    builder: (_) => LoanAgreementSignScreen(
                      initialTamil: _isTa,
                      submitLoanAfterSign: false,
                    ),
                  ),
                );
              },
              icon: const Icon(Icons.description_outlined, size: 18),
              label: Text(
                _isTa ? 'கடன் ஒப்பந்தம் & கையொப்பம்' : 'View / Sign Loan Agreement',
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
              style: OutlinedButton.styleFrom(
                minimumSize: const Size.fromHeight(46),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildPayTab() {
    final amt = _nextDueAmount() > 0 ? _nextDueAmount() : 1000.0;
    final upiId = (_cfg['upi_id'] ?? '').toString().trim();
    final upiEnabled = upiId.isNotEmpty;
    final rzpEnabled = _cfg['razorpay_enabled'] == true;
    final rzpMode = (_cfg['razorpay_mode'] ?? 'test').toString();

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        if (!rzpEnabled && !upiEnabled)
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              color: DevasenaColors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: DevasenaColors.border),
            ),
            child: const Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Online Payment Unavailable', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                SizedBox(height: 6),
                Text(
                  'Online UPI and card payments are not enabled yet. Please pay via cash at your branch or to your assigned agent.',
                  style: TextStyle(fontSize: 13, color: DevasenaColors.muted, height: 1.4),
                ),
              ],
            ),
          ),
        if (rzpEnabled) ...[
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: const Color(0xFFEFF6FF),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFBFDBFE)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Option 1: Razorpay', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14, color: Color(0xFF1E3A8A))),
                  Chip(
                    label: Text(rzpMode == 'live' ? 'Auto-Paid' : 'Test Mode', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF1E40AF))),
                    backgroundColor: const Color(0xFFDBEAFE),
                    side: BorderSide.none,
                    padding: EdgeInsets.zero,
                  ),
                ],
              ),
              const Text('UPI, Card, NetBanking • Instant Receipt', style: TextStyle(fontSize: 12, color: Color(0xFF1E40AF))),
              const SizedBox(height: 12),
              ElevatedButton(
                onPressed: _submittingPay ? null : _payViaRazorpay,
                style: ElevatedButton.styleFrom(
                  backgroundColor: DevasenaColors.blue,
                  foregroundColor: Colors.white,
                  minimumSize: const Size.fromHeight(46),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
                child: Text('Pay ₹${amt.toStringAsFixed(0)} via Razorpay', style: const TextStyle(fontWeight: FontWeight.w700)),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        ],
        if (upiEnabled) ...[
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: DevasenaColors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: DevasenaColors.border),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Option 2: Direct UPI (₹0 Fee)', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(color: const Color(0xFFDCFCE7), borderRadius: BorderRadius.circular(999)),
                    child: const Text('GPay / PhonePe', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: DevasenaColors.success)),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: DevasenaColors.bg,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: DevasenaColors.border),
                ),
                child: Row(
                  children: [
                    Container(
                      width: 64,
                      height: 64,
                      decoration: BoxDecoration(
                        color: DevasenaColors.white,
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: DevasenaColors.border),
                      ),
                      child: const Icon(Icons.qr_code_2, size: 44, color: DevasenaColors.black),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('UPI ID', style: TextStyle(fontSize: 11, color: DevasenaColors.muted)),
                          Text(upiId, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
                          const SizedBox(height: 6),
                          Row(
                            children: [
                              OutlinedButton(
                                onPressed: () {
                                  Clipboard.setData(ClipboardData(text: upiId));
                                  _toast('UPI ID copied: $upiId');
                                },
                                style: OutlinedButton.styleFrom(visualDensity: VisualDensity.compact),
                                child: const Text('Copy UPI ID', style: TextStyle(fontSize: 11)),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 10),
              ElevatedButton.icon(
                onPressed: () => _openUpiApp(amt),
                icon: const Icon(Icons.account_balance_wallet_outlined, size: 18),
                label: Text('Open GPay / PhonePe (₹${amt.toStringAsFixed(0)})', style: const TextStyle(fontWeight: FontWeight.w700)),
                style: ElevatedButton.styleFrom(
                  backgroundColor: DevasenaColors.black,
                  foregroundColor: Colors.white,
                  minimumSize: const Size.fromHeight(44),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
              const SizedBox(height: 14),
              const Text('Already paid via UPI? Enter UTR below:', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
              const SizedBox(height: 8),
              TextField(
                controller: _utrCtrl,
                decoration: const InputDecoration(
                  labelText: '12-digit UTR / Reference No.',
                  border: OutlineInputBorder(),
                  isDense: true,
                ),
              ),
              const SizedBox(height: 10),
              ElevatedButton(
                onPressed: _submittingPay ? null : _submitUtr,
                style: ElevatedButton.styleFrom(
                  backgroundColor: DevasenaColors.brandRed,
                  foregroundColor: Colors.white,
                  minimumSize: const Size.fromHeight(44),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
                child: const Text('Submit UTR Proof', style: TextStyle(fontWeight: FontWeight.w700)),
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        ],
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: DevasenaColors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: DevasenaColors.border),
          ),
          child: const Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('How Confirmation Works', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13)),
              SizedBox(height: 6),
              Text(
                '• Razorpay: Marked paid automatically in ~5 seconds.\n• Direct UPI: Confirmed by your branch within 30 mins after UTR check.',
                style: TextStyle(fontSize: 12, color: DevasenaColors.muted, height: 1.45),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildReceiptsTab() {
    final paid = ((_loan?['paid'] ?? 0) as num).toDouble();
    final balance = ((_loan?['balance'] ?? 0) as num).toDouble();
    final paidCount = _schedule.where((e) => e['status'] == 'Paid').length;
    final noDuesEligible = _data['no_dues_eligible'] == true;
    final receipts = (_data['receipts'] is List) ? List<Map<String, dynamic>>.from(_data['receipts']) : <Map<String, dynamic>>[];

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        if (noDuesEligible) ...[
          Container(
            padding: const EdgeInsets.all(16),
            margin: const EdgeInsets.only(bottom: 14),
            decoration: BoxDecoration(
              color: const Color(0xFFDCFCE7),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: const Color(0xFF86EFAC)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Row(
                  children: [
                    Icon(Icons.verified, color: DevasenaColors.success, size: 20),
                    SizedBox(width: 8),
                    Text('No Dues Certificate Available', style: TextStyle(fontWeight: FontWeight.w800, color: Color(0xFF166534))),
                  ],
                ),
                const SizedBox(height: 6),
                Text(
                  'All installments and fees for ${_profile['name'] ?? 'your account'} are fully paid (₹0 balance).',
                  style: const TextStyle(fontSize: 12, color: Color(0xFF166534)),
                ),
                const SizedBox(height: 10),
                ElevatedButton.icon(
                  onPressed: () => showDialog(
                    context: context,
                    builder: (ctx) => AlertDialog(
                      title: const Text('No Dues Certificate'),
                      content: Text(
                        'This confirms that ${_profile['name'] ?? 'Customer'} (+91 ${_profile['mobileno'] ?? ''}) has cleared all scheduled installments and applicable fees with Devasena (${_profile['branch_name'] ?? 'Main Branch'}). Current balance: ₹0.00.',
                      ),
                      actions: [
                        TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Close')),
                      ],
                    ),
                  ),
                  icon: const Icon(Icons.description_outlined, size: 16),
                  label: const Text('View No Dues Certificate'),
                  style: ElevatedButton.styleFrom(backgroundColor: DevasenaColors.success, foregroundColor: Colors.white),
                ),
              ],
            ),
          ),
        ],
        Row(
          children: [
            _miniStatCard('PAID', '₹${paid.toStringAsFixed(0)}', DevasenaColors.success),
            const SizedBox(width: 8),
            _miniStatCard('BALANCE', '₹${balance.toStringAsFixed(0)}', DevasenaColors.black),
            const SizedBox(width: 8),
            _miniStatCard('RECEIPTS', '${receipts.isNotEmpty ? receipts.length : paidCount}', DevasenaColors.blue),
          ],
        ),
        const SizedBox(height: 14),
        if (receipts.isNotEmpty) ...[
          const Text('Official Payment Receipts', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
          const SizedBox(height: 8),
          ...receipts.map((r) => Card(
                color: DevasenaColors.white,
                child: ListTile(
                  title: Text('Receipt #${r['loan_collection_id']} • ₹${r['total_amount']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text('Paid on ${r['loan_paid_date']} via ${r['loan_payment_type']}'),
                  trailing: const Icon(Icons.check_circle, color: DevasenaColors.success),
                ),
              )),
          const SizedBox(height: 14),
        ],
        if (_proofs.isNotEmpty) ...[
          const Text('Recent App Payment Submissions', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
          const SizedBox(height: 8),
          ..._proofs.map((p) => Card(
                color: DevasenaColors.white,
                child: ListTile(
                  title: Text('₹${p['amount']} • ${p['method'].toString().toUpperCase()}', style: const TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text('Ref: ${p['utr_or_ref']}'),
                  trailing: Chip(
                    label: Text(p['status'] == 'verified' ? 'Verified' : 'Verifying',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: p['status'] == 'verified' ? DevasenaColors.success : DevasenaColors.blue,
                        )),
                    backgroundColor: p['status'] == 'verified' ? const Color(0xFFDCFCE7) : const Color(0xFFDBEAFE),
                    side: BorderSide.none,
                  ),
                ),
              )),
          const SizedBox(height: 14),
        ],
        const Text('Installment Schedule & Receipts', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
        const SizedBox(height: 8),
        if (_schedule.isEmpty)
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(color: DevasenaColors.white, borderRadius: BorderRadius.circular(14), border: Border.all(color: DevasenaColors.border)),
            child: const Text('No active payment schedule yet.', style: TextStyle(color: DevasenaColors.muted)),
          )
        else
          ..._schedule.asMap().entries.map((entry) {
            final idx = entry.key + 1;
            final s = entry.value;
            final paid = s['status'] == 'Paid';
            return Card(
              color: DevasenaColors.white,
              child: ListTile(
                title: Text('#$idx • ${s['due_date']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                subtitle: Text('₹${s['total']} ${paid ? "• Paid on ${s['paid_date']}" : ""}'),
                trailing: paid
                    ? Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(color: const Color(0xFFDCFCE7), borderRadius: BorderRadius.circular(999)),
                        child: const Text('Paid ✓', style: TextStyle(color: DevasenaColors.success, fontWeight: FontWeight.w700, fontSize: 12)),
                      )
                    : Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(color: const Color(0xFFFEF3C7), borderRadius: BorderRadius.circular(999)),
                        child: const Text('Due', style: TextStyle(color: Color(0xFF92400E), fontWeight: FontWeight.w700, fontSize: 12)),
                      ),
              ),
            );
          }),
      ],
    );
  }

  String _kycStatusLabel(String code) {
    if (code == 'Y') return 'Approved';
    if (code == 'R') return 'Rejected';
    return 'Pending';
  }

  Widget _buildMoreTab() {
    final wa = (_cfg['whatsapp_number'] ?? '917418132954').toString();
    final phone = (_cfg['support_phone'] ?? '7418132954').toString();
    final kyc = (_data['kyc_details'] is Map) ? Map<String, dynamic>.from(_data['kyc_details']) : <String, dynamic>{};
    final rejReason = (kyc['rejection_reason'] ?? '').toString();

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Container(
          padding: const EdgeInsets.all(14),
          margin: const EdgeInsets.only(bottom: 12),
          decoration: BoxDecoration(
            color: DevasenaColors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: DevasenaColors.border),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Profile Verification (View Only)', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13)),
              const SizedBox(height: 8),
              _summaryRow('Aadhaar', _kycStatusLabel((kyc['aadhaar_status'] ?? 'P').toString())),
              const SizedBox(height: 4),
              _summaryRow('PAN Card', _kycStatusLabel((kyc['pan_status'] ?? 'P').toString())),
              const SizedBox(height: 4),
              _summaryRow('Bank Account', _kycStatusLabel((kyc['bank_status'] ?? 'P').toString())),
              if (rejReason.isNotEmpty) ...[
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFEE2E2),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    rejReason,
                    style: const TextStyle(fontSize: 12, color: DevasenaColors.danger, fontWeight: FontWeight.w600),
                  ),
                ),
              ],
              const SizedBox(height: 8),
              const Text(
                'Document updates are handled at the office. Please contact your branch or assigned agent for any profile updates.',
                style: TextStyle(fontSize: 11, color: DevasenaColors.muted),
              ),
            ],
          ),
        ),
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: DevasenaColors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: DevasenaColors.border),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text((_profile['name'] ?? 'Customer').toString(), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
              const SizedBox(height: 4),
              Text('+91 ${_profile['mobileno'] ?? ''}', style: const TextStyle(color: DevasenaColors.muted, fontSize: 13)),
              Text((_profile['branch_name'] ?? 'Main Branch').toString(), style: const TextStyle(color: DevasenaColors.muted, fontSize: 12)),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () => NativeLauncher.openUrl('https://wa.me/$wa'),
                      icon: const Icon(Icons.chat_bubble_outline, size: 16),
                      label: const Text('WhatsApp', style: TextStyle(fontWeight: FontWeight.w700)),
                      style: ElevatedButton.styleFrom(backgroundColor: DevasenaColors.success, foregroundColor: Colors.white),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () => NativeLauncher.openUrl('tel:$phone'),
                      icon: const Icon(Icons.call_outlined, size: 16),
                      label: const Text('Call Office', style: TextStyle(fontWeight: FontWeight.w700)),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: DevasenaColors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: DevasenaColors.border),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Branch Office', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13)),
              const SizedBox(height: 4),
              Text(
                '${_profile['branch_name'] ?? 'Main Branch'}\nHours: Mon–Sat, 9:30 AM – 6:30 PM',
                style: const TextStyle(fontSize: 12, color: DevasenaColors.muted, height: 1.45),
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        Container(
          decoration: BoxDecoration(
            color: DevasenaColors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: DevasenaColors.border),
          ),
          child: Column(
            children: [
              ListTile(
                leading: const Icon(Icons.translate),
                title: const Text('Language'),
                trailing: Text(_isTa ? 'தமிழ்' : 'English', style: const TextStyle(fontWeight: FontWeight.w700, color: DevasenaColors.brandRed)),
                onTap: _toggleLanguage,
              ),
              const Divider(height: 1),
              SwitchListTile(
                secondary: const Icon(Icons.notifications_outlined),
                title: const Text('Due Reminder Alerts'),
                value: _data['non_essential_opt_out'] != true,
                activeColor: DevasenaColors.success,
                onChanged: (val) async {
                  await ApiClient.post('notifications.php', {'language': _isTa ? 'ta' : 'en', 'non_essential_opt_out': !val});
                  _load();
                },
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.support_agent_outlined),
                title: Text(_isTa ? 'உதவி & டிக்கெட்டுகள்' : 'Support Tickets'),
                trailing: const Icon(Icons.chevron_right),
                onTap: () {
                  Navigator.of(context).push(
                    MaterialPageRoute(builder: (_) => SupportTicketsScreen(initialTamil: _isTa)),
                  );
                },
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.description_outlined),
                title: Text(_isTa ? 'கடன் ஒப்பந்தம் & கையொப்பம்' : 'Loan Agreement & Signature'),
                trailing: const Icon(Icons.chevron_right),
                onTap: () {
                  Navigator.of(context).push(
                    MaterialPageRoute(
                      builder: (_) => LoanAgreementSignScreen(
                        initialTamil: _isTa,
                        submitLoanAfterSign: false,
                      ),
                    ),
                  );
                },
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.privacy_tip_outlined),
                title: Text(_isTa ? 'தனியுரிமைக் கொள்கை' : 'Privacy Policy'),
                trailing: const Icon(Icons.chevron_right),
                onTap: () {
                  Navigator.of(context).push(
                    MaterialPageRoute(builder: (_) => PrivacyPolicyScreen(initialTamil: _isTa)),
                  );
                },
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.delete_outline, color: DevasenaColors.danger),
                title: const Text('Request Account Deletion', style: TextStyle(color: DevasenaColors.danger)),
                onTap: () async {
                  final res = await ApiClient.post('support.php', {'action': 'delete_account'});
                  _toast((res['message'] ?? 'Deletion request submitted').toString());
                },
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        const Center(
          child: Text('Devasena Passbook v1.0.14', style: TextStyle(fontSize: 11, color: DevasenaColors.muted)),
        ),
        const SizedBox(height: 4),
        Center(
          child: Text(
            AppPushState.status,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 11,
              color: AppPushState.registered ? DevasenaColors.success : DevasenaColors.danger,
            ),
          ),
        ),
        const SizedBox(height: 16),
        ElevatedButton.icon(
          onPressed: () async {
            try {
              await ApiClient.post('logout.php', {});
            } catch (_) {}
            ApiClient.token = null;
            if (!mounted) return;
            Navigator.of(context).pushReplacement(MaterialPageRoute(builder: (_) => const AuthScreen()));
          },
          icon: const Icon(Icons.logout),
          label: const Text('Sign Out', style: TextStyle(fontWeight: FontWeight.w700)),
          style: ElevatedButton.styleFrom(
            backgroundColor: DevasenaColors.black,
            foregroundColor: Colors.white,
            minimumSize: const Size.fromHeight(48),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
      ],
    );
  }

  Widget _miniStatCard(String label, String val, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 6),
        decoration: BoxDecoration(
          color: DevasenaColors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: DevasenaColors.border),
        ),
        child: Column(
          children: [
            Text(label, style: const TextStyle(fontSize: 10, color: DevasenaColors.muted, fontWeight: FontWeight.w700)),
            const SizedBox(height: 2),
            Text(val, style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: color)),
          ],
        ),
      ),
    );
  }
}

class AccountRequestScreen extends StatefulWidget {
  const AccountRequestScreen({super.key});

  @override
  State<AccountRequestScreen> createState() => _AccountRequestScreenState();
}

class _AccountRequestScreenState extends State<AccountRequestScreen> {
  final _nameCtrl = TextEditingController();
  final _mobileCtrl = TextEditingController();
  final _waCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();
  final _aadharCtrl = TextEditingController();
  final _panCtrl = TextEditingController();
  final _addrCtrl = TextEditingController();
  final _pinCtrl = TextEditingController();
  final _workCtrl = TextEditingController();

  bool _loading = false;
  bool _loadingDistricts = true;
  String? _error;
  int? _requestId;
  List<Map<String, dynamic>> _districts = [];
  int? _selectedDistrictId;
  int? _selectedBranchId;

  static const String _defaultWhatsapp = '917418132954';

  @override
  void initState() {
    super.initState();
    _loadDistricts();
  }

  Future<void> _loadDistricts() async {
    try {
      final res = await ApiClient.get('districts.php');
      if (!mounted) return;
      if (res['ok'] == true && res['districts'] is List) {
        final list = (res['districts'] as List)
            .whereType<Map>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        setState(() {
          _districts = list;
          if (list.length == 1) {
            _selectedDistrictId = (list.first['district_id'] as num?)?.toInt();
            final brs = _branchesForSelected();
            if (brs.isNotEmpty) {
              _selectedBranchId = (brs.first['branch_id'] as num?)?.toInt();
            }
          }
          _loadingDistricts = false;
        });
        return;
      }
    } catch (_) {}
    if (mounted) {
      setState(() => _loadingDistricts = false);
    }
  }

  List<Map<String, dynamic>> _branchesForSelected() {
    if (_selectedDistrictId == null) return const [];
    for (final d in _districts) {
      if ((d['district_id'] as num?)?.toInt() == _selectedDistrictId) {
        final raw = d['branches'];
        if (raw is List) {
          return raw.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
        }
      }
    }
    return const [];
  }

  String _selectedDistrictLabel() {
    for (final d in _districts) {
      if ((d['district_id'] as num?)?.toInt() == _selectedDistrictId) {
        return (d['name'] ?? '').toString();
      }
    }
    return '';
  }

  Future<void> _submit() async {
    setState(() {
      _error = null;
      _loading = true;
    });
    final name = _nameCtrl.text.trim();
    final mobile = _mobileCtrl.text.trim();
    final aadhar = _aadharCtrl.text.trim();
    final pan = _panCtrl.text.trim().toUpperCase();
    final addr = _addrCtrl.text.trim();
    final pin = _pinCtrl.text.trim();

    if (_districts.isNotEmpty && _selectedDistrictId == null) {
      setState(() {
        _error = 'Please select your District.';
        _loading = false;
      });
      return;
    }

    if (name.isEmpty || mobile.length != 10 || aadhar.length != 12 || addr.isEmpty || pin.length != 6) {
      setState(() {
        _error = 'Please fill Full Name, 10-digit Mobile, 12-digit Aadhaar, Address, and 6-digit PIN Code.';
        _loading = false;
      });
      return;
    }

    try {
      final res = await ApiClient.post('account_request.php', {
        'name': name,
        'mobileno': mobile,
        'whatsapp_no': _waCtrl.text.trim(),
        'email_id': _emailCtrl.text.trim(),
        'aadhar_no': aadhar,
        'pan_no': pan,
        'address': addr,
        'pincode': pin,
        'work': _workCtrl.text.trim(),
        'district_id': _selectedDistrictId ?? 0,
        'branch_id': _selectedBranchId ?? 0,
      });
      if (res['ok'] == true) {
        setState(() => _requestId = (res['request_id'] as num?)?.toInt() ?? 1);
      } else {
        setState(() => _error = (res['error'] ?? 'Could not submit request').toString());
      }
    } catch (e) {
      setState(() => _error = 'Network error: $e');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _sendOnWhatsapp() async {
    final distName = _selectedDistrictLabel();
    final text = Uri.encodeComponent(
      'New Account Request #REQ-$_requestId\n'
      '${distName.isNotEmpty ? 'District: $distName\n' : ''}'
      'Name: ${_nameCtrl.text.trim()}\n'
      'Mobile: ${_mobileCtrl.text.trim()}\n'
      'Aadhaar: ${_aadharCtrl.text.trim()}\n'
      'PAN: ${_panCtrl.text.trim().isEmpty ? 'Not provided' : _panCtrl.text.trim().toUpperCase()}\n'
      'Address: ${_addrCtrl.text.trim()}, PIN: ${_pinCtrl.text.trim()}\n'
      'Occupation: ${_workCtrl.text.trim()}',
    );
    await NativeLauncher.openUrl('https://wa.me/$_defaultWhatsapp?text=$text');
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Request New Account', style: TextStyle(fontWeight: FontWeight.w800))),
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 460),
            child: Container(
              padding: const EdgeInsets.all(22),
              decoration: BoxDecoration(
                color: DevasenaColors.white,
                borderRadius: BorderRadius.circular(18),
                border: Border.all(color: DevasenaColors.border),
              ),
              child: _requestId != null
                  ? Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        const Icon(Icons.check_circle_outline, size: 60, color: DevasenaColors.success),
                        const SizedBox(height: 12),
                        Text(
                          'Request Submitted (#REQ-$_requestId)',
                          textAlign: TextAlign.center,
                          style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800),
                        ),
                        const SizedBox(height: 8),
                        const Text(
                          'Thank you! Our Devasena branch team will call you shortly to complete your profile verification and share your passbook login details.',
                          textAlign: TextAlign.center,
                          style: TextStyle(fontSize: 13, color: DevasenaColors.muted, height: 1.5),
                        ),
                        const SizedBox(height: 20),
                        ElevatedButton.icon(
                          onPressed: _sendOnWhatsapp,
                          icon: const Icon(Icons.chat_bubble_outline, size: 18),
                          label: const Text('Also Send Details on WhatsApp', style: TextStyle(fontWeight: FontWeight.w700)),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: DevasenaColors.success,
                            foregroundColor: Colors.white,
                            minimumSize: const Size.fromHeight(46),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                          ),
                        ),
                        const SizedBox(height: 10),
                        OutlinedButton(
                          onPressed: () => Navigator.pop(context),
                          style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(46)),
                          child: const Text('Back to Sign In', style: TextStyle(fontWeight: FontWeight.w700)),
                        ),
                      ],
                    )
                  : Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        const Text('Customer Details', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 4),
                        const Text(
                          'Fill in your details below. Our team will call you to complete verification and activate your account.',
                          style: TextStyle(fontSize: 12, color: DevasenaColors.muted),
                        ),
                        const SizedBox(height: 16),
                        if (_error != null) ...[
                          Container(
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(color: const Color(0xFFFEE2E2), borderRadius: BorderRadius.circular(10)),
                            child: Text(_error!, style: const TextStyle(color: DevasenaColors.danger, fontSize: 12, fontWeight: FontWeight.w600)),
                          ),
                          const SizedBox(height: 12),
                        ],
                        if (_loadingDistricts) ...[
                          const Padding(
                            padding: EdgeInsets.symmetric(vertical: 8),
                            child: LinearProgressIndicator(minHeight: 2),
                          ),
                        ] else if (_districts.isNotEmpty) ...[
                          DropdownButtonFormField<int>(
                            value: _selectedDistrictId,
                            decoration: const InputDecoration(labelText: 'Select District *', border: OutlineInputBorder(), isDense: true),
                            items: _districts
                                .map((d) => DropdownMenuItem<int>(
                                      value: (d['district_id'] as num?)?.toInt(),
                                      child: Text((d['name'] ?? '').toString()),
                                    ))
                                .toList(),
                            onChanged: (val) {
                              setState(() {
                                _selectedDistrictId = val;
                                final brs = _branchesForSelected();
                                _selectedBranchId = brs.length == 1 ? (brs.first['branch_id'] as num?)?.toInt() : null;
                              });
                            },
                          ),
                          const SizedBox(height: 10),
                          if (_branchesForSelected().length > 1) ...[
                            DropdownButtonFormField<int>(
                              value: _selectedBranchId,
                              decoration: const InputDecoration(labelText: 'Select Branch / Area', border: OutlineInputBorder(), isDense: true),
                              items: _branchesForSelected()
                                  .map((b) => DropdownMenuItem<int>(
                                        value: (b['branch_id'] as num?)?.toInt(),
                                        child: Text((b['name'] ?? '').toString()),
                                      ))
                                  .toList(),
                              onChanged: (val) => setState(() => _selectedBranchId = val),
                            ),
                            const SizedBox(height: 10),
                          ],
                        ],
                        TextField(controller: _nameCtrl, decoration: const InputDecoration(labelText: 'Full Name *', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 10),
                        TextField(controller: _mobileCtrl, keyboardType: TextInputType.phone, maxLength: 10, decoration: const InputDecoration(labelText: 'Mobile Number (10 digits) *', counterText: '', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 10),
                        TextField(controller: _waCtrl, keyboardType: TextInputType.phone, maxLength: 10, decoration: const InputDecoration(labelText: 'WhatsApp Number (Optional)', counterText: '', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 10),
                        TextField(controller: _emailCtrl, keyboardType: TextInputType.emailAddress, decoration: const InputDecoration(labelText: 'Email Address (Optional)', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 10),
                        TextField(controller: _aadharCtrl, keyboardType: TextInputType.number, maxLength: 12, decoration: const InputDecoration(labelText: 'Aadhaar Number (12 digits) *', counterText: '', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 10),
                        TextField(controller: _panCtrl, textCapitalization: TextCapitalization.characters, maxLength: 10, decoration: const InputDecoration(labelText: 'PAN Number (Optional)', counterText: '', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 10),
                        TextField(controller: _addrCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Full Address *', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 10),
                        TextField(controller: _pinCtrl, keyboardType: TextInputType.number, maxLength: 6, decoration: const InputDecoration(labelText: 'PIN Code (6 digits) *', counterText: '', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 10),
                        TextField(controller: _workCtrl, decoration: const InputDecoration(labelText: 'Occupation / Work (Optional)', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 16),
                        ElevatedButton(
                          onPressed: _loading ? null : _submit,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: DevasenaColors.brandRed,
                            foregroundColor: Colors.white,
                            minimumSize: const Size.fromHeight(48),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                          ),
                          child: _loading
                              ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                              : const Text('Submit Account Request', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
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

class ForceChangePasswordScreen extends StatefulWidget {
  const ForceChangePasswordScreen({super.key});

  @override
  State<ForceChangePasswordScreen> createState() => _ForceChangePasswordScreenState();
}

class _ForceChangePasswordScreenState extends State<ForceChangePasswordScreen> {
  final _newCtrl = TextEditingController();
  final _confirmCtrl = TextEditingController();
  bool _saving = false;
  String? _err;

  Future<void> _save() async {
    final p1 = _newCtrl.text;
    final p2 = _confirmCtrl.text;
    if (p1.length < 8) {
      setState(() => _err = 'Password must be at least 8 characters.');
      return;
    }
    if (p1 != p2) {
      setState(() => _err = 'Passwords do not match.');
      return;
    }
    setState(() {
      _err = null;
      _saving = true;
    });
    try {
      final res = await ApiClient.post('change_password.php', {
        'new_password': p1,
        'confirm_password': p2,
      });
      if (res['ok'] == true && res['token'] != null) {
        ApiClient.token = res['token'].toString();
        if (!mounted) return;
        Navigator.of(context).pushReplacement(
          MaterialPageRoute(builder: (_) => const PassbookShell()),
        );
      } else {
        setState(() => _err = (res['error'] ?? 'Could not update password.').toString());
      }
    } catch (e) {
      setState(() => _err = 'Network error: $e');
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Set New Password')),
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 420),
            child: Container(
              padding: const EdgeInsets.all(22),
              decoration: BoxDecoration(
                color: DevasenaColors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: DevasenaColors.border),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text('Password Change Required', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 6),
                  const Text('Please set a new password (minimum 8 characters) to continue.', style: TextStyle(fontSize: 13, color: DevasenaColors.muted)),
                  const SizedBox(height: 16),
                  if (_err != null) ...[
                    Text(_err!, style: const TextStyle(color: DevasenaColors.danger, fontWeight: FontWeight.w600)),
                    const SizedBox(height: 10),
                  ],
                  TextField(
                    controller: _newCtrl,
                    obscureText: true,
                    decoration: const InputDecoration(labelText: 'New Password', border: OutlineInputBorder()),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: _confirmCtrl,
                    obscureText: true,
                    decoration: const InputDecoration(labelText: 'Confirm Password', border: OutlineInputBorder()),
                  ),
                  const SizedBox(height: 16),
                  ElevatedButton(
                    onPressed: _saving ? null : _save,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: DevasenaColors.brandRed,
                      foregroundColor: Colors.white,
                      minimumSize: const Size.fromHeight(48),
                    ),
                    child: _saving
                        ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                        : const Text('Save Password & Continue', style: TextStyle(fontWeight: FontWeight.w700)),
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

class PrivacyPolicyScreen extends StatefulWidget {
  final bool initialTamil;
  const PrivacyPolicyScreen({super.key, this.initialTamil = false});

  @override
  State<PrivacyPolicyScreen> createState() => _PrivacyPolicyScreenState();
}

class _PrivacyPolicyScreenState extends State<PrivacyPolicyScreen> {
  late bool _isTa;

  @override
  void initState() {
    super.initState();
    _isTa = widget.initialTamil;
  }

  @override
  Widget build(BuildContext context) {
    final sections = _isTa
        ? const [
            ['1. நாங்கள் சேகரிக்கும் தகவல்கள்', 'கடன் சேவை மற்றும் KYC சரிபார்ப்பிற்காக உங்கள் பெயர், கைபேசி எண், முகவரி, ஆதார், பான், வங்கி கணக்கு விவரங்கள் மற்றும் கடன் ஒப்பந்த கையொப்பம் ஆகியவை சேகரிக்கப்படுகின்றன.'],
            ['2. தகவல்கள் பயன்படுத்தப்படும் விதம்', 'உங்கள் தகவல்கள் கடன் விண்ணப்ப சரிபார்ப்பு, தவணை அட்டவணை, ரசீதுகள் மற்றும் SMS/WhatsApp/செயலி நினைவூட்டல்களை அனுப்ப மட்டுமே பயன்படுத்தப்படும்.'],
            ['3. பாதுகாப்பு & தனியுரிமை', 'உங்கள் கடவுச்சொல் மற்றும் கையொப்பம் பாதுகாப்பாக சேமிக்கப்படுகின்றன. உங்கள் அனுமதியின்றி மூன்றாம் நபர்களுக்கு விற்கப்படாது.'],
            ['4. உங்கள் உரிமைகள்', 'செயலியில் உள்ள More → Request Account Deletion அல்லது உங்கள் கிளை நிர்வாகி வழியாக கணக்கு நீக்கம் அல்லது திருத்தம் கோரலாம்.'],
          ]
        : const [
            ['1. Information We Collect', 'We collect your name, mobile number, address, Aadhaar, PAN, bank account details, and digital loan agreement signature for KYC verification and loan servicing.'],
            ['2. How We Use Your Data', 'Your information is used strictly to verify your identity, process loan requests, track repayments and receipts, and send payment reminders via SMS, WhatsApp, or app notifications.'],
            ['3. Data Security & Storage', 'Passwords are encrypted and digital signatures are stored privately with integrity hashes. We never sell or share your personal data with unauthorized third parties.'],
            ['4. Your Rights & Contact', 'You may request account updates or deletion anytime via More → Request Account Deletion or by contacting your Devasena branch office (7418132954).'],
          ];

    return Scaffold(
      appBar: AppBar(
        title: Text(_isTa ? 'தனியுரிமைக் கொள்கை' : 'Privacy Policy', style: const TextStyle(fontWeight: FontWeight.w800)),
        actions: [
          TextButton(
            onPressed: () => setState(() => _isTa = !_isTa),
            child: Text(_isTa ? 'English' : 'தமிழ்', style: const TextStyle(fontWeight: FontWeight.w800, color: DevasenaColors.brandRed)),
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: DevasenaColors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: DevasenaColors.border),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _isTa ? 'தேவசேனா தனியுரிமைக் கொள்கை' : 'Devasena Privacy Policy',
                  style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 4),
                Text(
                  _isTa ? 'கடைசியாக புதுப்பிக்கப்பட்டது: டிசம்பர் 2026' : 'Last updated: December 2026',
                  style: const TextStyle(fontSize: 12, color: DevasenaColors.muted),
                ),
                const Divider(height: 22),
                for (final sec in sections) ...[
                  Text(sec[0], style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 4),
                  Text(sec[1], style: const TextStyle(fontSize: 13, height: 1.55, color: DevasenaColors.black)),
                  const SizedBox(height: 14),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _SignaturePainter extends CustomPainter {
  final List<List<Offset>> strokes;
  _SignaturePainter(this.strokes);

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = const Color(0xFF111111)
      ..strokeWidth = 2.8
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round
      ..style = PaintingStyle.stroke;

    for (final stroke in strokes) {
      if (stroke.length < 2) {
        if (stroke.length == 1) {
          canvas.drawCircle(stroke.first, 1.5, paint..style = PaintingStyle.fill);
          paint.style = PaintingStyle.stroke;
        }
        continue;
      }
      final path = Path()..moveTo(stroke.first.dx, stroke.first.dy);
      for (int i = 1; i < stroke.length; i++) {
        path.lineTo(stroke[i].dx, stroke[i].dy);
      }
      canvas.drawPath(path, paint);
    }
  }

  @override
  bool shouldRepaint(covariant _SignaturePainter oldDelegate) => true;
}

class LoanAgreementSignScreen extends StatefulWidget {
  final bool initialTamil;
  final bool submitLoanAfterSign;
  const LoanAgreementSignScreen({
    super.key,
    this.initialTamil = false,
    this.submitLoanAfterSign = false,
  });

  @override
  State<LoanAgreementSignScreen> createState() => _LoanAgreementSignScreenState();
}

class _LoanAgreementSignScreenState extends State<LoanAgreementSignScreen> {
  late bool _isTa;
  String _sigMode = 'draw'; // 'draw' | 'type'
  bool _accepted = false;
  bool _submitting = false;
  String? _error;
  final List<List<Offset>> _strokes = [];
  final _typedSigCtrl = TextEditingController();

  static const List<String> _defaultEn = [
    '1. Loan Amount & Repayment: Loan amount of ₹4,500.00 is provided to the borrower. Total repayment is ₹5,000.00 in 2 equal installments of ₹2,500.00 each, due on +14 days (1st installment) and +29 days (2nd installment) from the loan date.',
    '2. Late Payment Fine: If any installment is not paid on or before its due date, a late fine of ₹70.00 per day applies from the day after the due date until paid.',
    '3. Payment Methods: Payments must be made only to an authorized Devasena Field Agent (with receipt) or through the official online payment option shown inside the Devasena app.',
    '4. Identity & Contact Consent: I confirm that my identity documents (Aadhaar, PAN), bank details, and address are true and correct. I agree that Devasena may store them safely for verification and send payment reminders via SMS, WhatsApp, or app alerts.',
    '5. Digital Signature Validity: This electronic loan agreement and my digital signature (drawn or typed) are legally valid and binding under the Indian Contract Act, 1872 and the Information Technology Act, 2000 (Section 10A).',
    '6. Overdue Balance: If an installment remains unpaid for more than 15 days after its due date, the entire remaining balance along with the ₹70.00/day late fine becomes immediately payable.',
    '7. Alternate / Nominee Contact: If my primary phone number is unreachable after repeated reminders, Devasena may contact my registered nominee or alternate number solely to share polite payment reminders.',
    '8. Legal Recovery & Jurisdiction: In case of non-payment, Devasena may send a formal Legal Notice and take lawful civil recovery action, and I will be responsible for overdue dues and permitted recovery costs. All disputes are subject to the competent courts in Tamil Nadu / the branch district.',
  ];

  static const List<String> _defaultTa = [
    '1. கடன் தொகை & திருப்பிச் செலுத்துதல்: கடன் தொகை ₹4,500.00. மொத்த திருப்பிச் செலுத்தும் தொகை ₹5,000.00 ஆகும்; கடன் வழங்கப்பட்ட தேதியிலிருந்து +14வது நாளில் ₹2,500.00 (முதல் தவணை) மற்றும் +29வது நாளில் ₹2,500.00 (இரண்டாம் தவணை) என 2 சம தவணைகளாகச் செலுத்தப்பட வேண்டும்.',
    '2. தாமத அபராதம்: தவணைத் தேதியில் பணம் செலுத்தத் தவறினால், மறுநாள் முதல் செலுத்தும் நாள் வரை ஒரு நாளுக்கு ₹70.00 தாமத அபராதம் விதிக்கப்படும்.',
    '3. பணம் செலுத்தும் முறை: அங்கீகரிக்கப்பட்ட தேவசேனா முகவர் வழியாக (ரசீதுடன்) அல்லது தேவசேனா செயலியில் காட்டப்படும் அதிகாரப்பூர்வ ஆன்லைன் வழியாக மட்டுமே பணம் செலுத்த வேண்டும்.',
    '4. அடையாள & தொடர்பு ஒப்புதல்: நான் வழங்கிய அடையாள ஆவணங்கள் (ஆதார், பான்), வங்கி கணக்கு மற்றும் முகவரி விவரங்கள் அனைத்தும் உண்மையானவை என உறுதிப்படுத்துகிறேன். சரிபார்ப்புக்காக இவற்றை பாதுகாப்பாக சேமிக்கவும், SMS, WhatsApp அல்லது செயலி மூலம் தவணை நினைவூட்டல்களை அனுப்பவும் சம்மதிக்கிறேன்.',
    '5. டிஜிட்டல் கையொப்ப செல்லுபடி: இந்த மின்னணு கடன் ஒப்பந்தம் மற்றும் எனது டிஜிட்டல் கையொப்பம் (வரைந்தது அல்லது தட்டச்சு செய்தது) இந்திய ஒப்பந்தச் சட்டம் 1872 மற்றும் தகவல் தொழில்நுட்பச் சட்டம் 2000 (பிரிவு 10A) கீழ் சட்டப்படி செல்லுபடியாகும்.',
    '6. தவணை தவறுதல் & முழு நிலுவை: தவணைத் தேதி முடிந்து 15 நாட்களுக்கு மேல் பணம் செலுத்தத் தவறினால், மீதமுள்ள முழு தொகையும் ₹70.00/நாள் அபராதத்துடன் உடனடியாகச் செலுத்தப்பட வேண்டும்.',
    '7. நாமினி / மாற்று எண் தொடர்பு: தொடர் நினைவூட்டல்களுக்குப் பிறகும் எனது முதன்மை எண்ணைத் தொடர்பு கொள்ள முடியாத நிலையில், தவணை நினைவூட்டலுக்காக மட்டுமே பதிவு செய்யப்பட்ட நாமினி அல்லது மாற்று எண்ணைத் தொடர்பு கொள்ள தேவசேனாவிற்கு உரிமை உண்டு.',
    '8. சட்ட நடவடிக்கை & அதிகார வரம்பு: பணம் செலுத்தத் தவறினால், சட்ட நோட்டீஸ் அனுப்பி சட்டப்படி சிவில் வசூல் நடவடிக்கை எடுக்கப்படும்; நிலுவைத் தொகை மற்றும் அனுமதிக்கப்பட்ட சட்டச் செலவுகளுக்கு நான் பொறுப்பாவேன். இது தமிழ்நாடு / கிளை மாவட்ட நீதிமன்ற அதிகார வரம்பிற்கு உட்பட்டது.',
  ];

  List<String> _clausesEn = _defaultEn;
  List<String> _clausesTa = _defaultTa;
  Map<String, dynamic>? _latestSigned;

  @override
  void initState() {
    super.initState();
    _isTa = widget.initialTamil;
    _loadTemplate();
  }

  @override
  void dispose() {
    _typedSigCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadTemplate() async {
    try {
      final res = await ApiClient.get('agreement_template.php');
      if (!mounted) return;
      if (res['ok'] == true && res['agreement'] is Map) {
        final ag = Map<String, dynamic>.from(res['agreement'] as Map);
        setState(() {
          if (ag['clauses_en'] is List) {
            _clausesEn = (ag['clauses_en'] as List).map((e) => e.toString()).toList();
          }
          if (ag['clauses_ta'] is List) {
            _clausesTa = (ag['clauses_ta'] as List).map((e) => e.toString()).toList();
          }
          if (res['latest_signed'] is Map) {
            _latestSigned = Map<String, dynamic>.from(res['latest_signed'] as Map);
          }
        });
      }
    } catch (_) {}
  }

  Future<String> _renderSignaturePngBase64() async {
    const double w = 600;
    const double h = 220;
    final recorder = ui.PictureRecorder();
    final canvas = Canvas(recorder, const Rect.fromLTWH(0, 0, w, h));
    canvas.drawRect(const Rect.fromLTWH(0, 0, w, h), Paint()..color = const Color(0xFFFFFFFF));

    final paint = Paint()
      ..color = const Color(0xFF111111)
      ..strokeWidth = 4.0
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round
      ..style = PaintingStyle.stroke;

    // Scale strokes from ~320x150 pad to 600x220 PNG
    const double sx = w / 320.0;
    const double sy = h / 150.0;
    for (final stroke in _strokes) {
      if (stroke.isEmpty) continue;
      final path = Path()..moveTo(stroke.first.dx * sx, stroke.first.dy * sy);
      for (int i = 1; i < stroke.length; i++) {
        path.lineTo(stroke[i].dx * sx, stroke[i].dy * sy);
      }
      canvas.drawPath(path, paint);
    }

    final picture = recorder.endRecording();
    final img = await picture.toImage(w.toInt(), h.toInt());
    final byteData = await img.toByteData(format: ui.ImageByteFormat.png);
    return base64Encode(byteData!.buffer.asUint8List());
  }

  Future<void> _submit() async {
    if (!_accepted) {
      setState(() => _error = _isTa ? 'ஒப்பந்தத்தை படித்து ஒப்புக்கொள்ளவும்.' : 'Please read and accept the Loan Agreement.');
      return;
    }
    if (_sigMode == 'draw' && _strokes.isEmpty) {
      setState(() => _error = _isTa ? 'தயவுசெய்து உங்கள் கையொப்பத்தை வரையவும்.' : 'Please draw your signature.');
      return;
    }
    if (_sigMode == 'type' && _typedSigCtrl.text.trim().length < 2) {
      setState(() => _error = _isTa ? 'உங்கள் முழு பெயரை தட்டச்சு செய்யவும்.' : 'Please type your full name as signature.');
      return;
    }

    setState(() {
      _error = null;
      _submitting = true;
    });

    try {
      String sigB64 = '';
      if (_sigMode == 'draw') {
        sigB64 = await _renderSignaturePngBase64();
      }
      final signRes = await ApiClient.post('sign_agreement.php', {
        'accepted': true,
        'language': _isTa ? 'ta' : 'en',
        'signature_mode': _sigMode,
        'typed_signature': _typedSigCtrl.text.trim(),
        'signature_base64': sigB64,
      });

      if (signRes['ok'] != true) {
        setState(() => _error = (signRes['error'] ?? 'Could not save signature.').toString());
        return;
      }

      final agreementId = (signRes['agreement_id'] as num?)?.toInt() ?? 0;

      if (widget.submitLoanAfterSign) {
        final loanRes = await ApiClient.post('apply_loan.php', {'agreement_id': agreementId});
        if (loanRes['ok'] != true) {
          setState(() => _error = (loanRes['error'] ?? 'Agreement signed, but loan request failed.').toString());
          return;
        }
      }

      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            widget.submitLoanAfterSign
                ? (_isTa ? 'ஒப்பந்தம் கையொப்பமிடப்பட்டு கடன் விண்ணப்பம் அனுப்பப்பட்டது!' : 'Agreement signed & Loan Request submitted!')
                : (_isTa ? 'ஒப்பந்தம் வெற்றிகரமாக கையொப்பமிடப்பட்டது!' : 'Agreement signed successfully!'),
          ),
        ),
      );
      Navigator.of(context).pop(true);
    } catch (e) {
      setState(() => _error = 'Network error: $e');
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final clauses = _isTa ? _clausesTa : _clausesEn;
    return Scaffold(
      appBar: AppBar(
        title: Text(_isTa ? 'கடன் ஒப்பந்தம்' : 'Loan Agreement', style: const TextStyle(fontWeight: FontWeight.w800)),
        actions: [
          TextButton(
            onPressed: () => setState(() => _isTa = !_isTa),
            child: Text(_isTa ? 'English' : 'தமிழ்', style: const TextStyle(fontWeight: FontWeight.w800, color: DevasenaColors.brandRed)),
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (_latestSigned != null)
            Container(
              margin: const EdgeInsets.only(bottom: 12),
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xFFDCFCE7),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                'Last signed: #${_latestSigned!['agreement_id']} on ${_latestSigned!['signed_at']}',
                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: DevasenaColors.success),
              ),
            ),
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: DevasenaColors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: DevasenaColors.border),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _isTa ? 'தேவசேனா கடன் ஒப்பந்தம் & முக்கிய விவரங்கள்' : 'Devasena Loan Agreement & Key Fact Statement',
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(color: DevasenaColors.bg, borderRadius: BorderRadius.circular(10)),
                  child: Text(
                    _isTa
                        ? 'கடன்: ₹4,500 | தவணைகள்: 2 × ₹2,500 (+14 & +29 நாட்கள்) | தாமத அபராதம்: ₹70/நாள்'
                        : 'Loan: ₹4,500 | Installments: 2 × ₹2,500 (+14 & +29 days) | Late Fine: ₹70/day',
                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
                  ),
                ),
                const SizedBox(height: 12),
                for (final c in clauses) ...[
                  Text(c, style: const TextStyle(fontSize: 13, height: 1.55)),
                  const SizedBox(height: 10),
                ],
                Align(
                  alignment: Alignment.centerLeft,
                  child: TextButton.icon(
                    onPressed: () {
                      Navigator.of(context).push(
                        MaterialPageRoute(builder: (_) => PrivacyPolicyScreen(initialTamil: _isTa)),
                      );
                    },
                    icon: const Icon(Icons.privacy_tip_outlined, size: 16),
                    label: Text(_isTa ? 'தனியுரிமைக் கொள்கையைப் படிக்க' : 'Read Privacy Policy (In-App)'),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: DevasenaColors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: DevasenaColors.border),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(_isTa ? 'டிஜிட்டல் கையொப்பம்' : 'Digital Signature', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: ChoiceChip(
                        label: Center(child: Text(_isTa ? 'கையொப்பம் வரையவும்' : 'Draw Signature')),
                        selected: _sigMode == 'draw',
                        onSelected: (_) => setState(() => _sigMode = 'draw'),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: ChoiceChip(
                        label: Center(child: Text(_isTa ? 'பெயர் தட்டச்சு' : 'Type Signature')),
                        selected: _sigMode == 'type',
                        onSelected: (_) => setState(() => _sigMode = 'type'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                if (_sigMode == 'draw') ...[
                  Container(
                    height: 150,
                    decoration: BoxDecoration(
                      color: const Color(0xFFFAFAFA),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: DevasenaColors.border),
                    ),
                    child: GestureDetector(
                      onPanStart: (d) => setState(() => _strokes.add([d.localPosition])),
                      onPanUpdate: (d) {
                        setState(() {
                          if (_strokes.isNotEmpty) {
                            _strokes.last.add(d.localPosition);
                          }
                        });
                      },
                      child: ClipRRect(
                        borderRadius: BorderRadius.circular(10),
                        child: CustomPaint(
                          painter: _SignaturePainter(_strokes),
                          size: Size.infinite,
                        ),
                      ),
                    ),
                  ),
                  Align(
                    alignment: Alignment.centerRight,
                    child: TextButton(
                      onPressed: () => setState(() => _strokes.clear()),
                      child: Text(_isTa ? 'அழி (Clear)' : 'Clear Signature'),
                    ),
                  ),
                ] else ...[
                  TextField(
                    controller: _typedSigCtrl,
                    onChanged: (_) => setState(() {}),
                    decoration: InputDecoration(
                      labelText: _isTa ? 'உங்கள் முழு பெயரை தட்டச்சு செய்யவும்' : 'Type your full name',
                      border: const OutlineInputBorder(),
                      isDense: true,
                    ),
                  ),
                  const SizedBox(height: 10),
                  Container(
                    padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 16),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFAFAFA),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: DevasenaColors.border),
                    ),
                    child: Text(
                      _typedSigCtrl.text.trim().isEmpty ? (_isTa ? 'கையொப்ப மாதிரி' : 'Signature preview') : _typedSigCtrl.text.trim(),
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 22,
                        fontStyle: FontStyle.italic,
                        fontWeight: FontWeight.w700,
                        color: _typedSigCtrl.text.trim().isEmpty ? DevasenaColors.muted : DevasenaColors.black,
                      ),
                    ),
                  ),
                ],
                const SizedBox(height: 10),
                CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  controlAffinity: ListTileControlAffinity.leading,
                  value: _accepted,
                  onChanged: (v) => setState(() => _accepted = v ?? false),
                  title: Text(
                    _isTa
                        ? 'மேற்கண்ட விதிமுறைகளைப் படித்து முழுமையாக ஒப்புக்கொள்கிறேன்.'
                        : 'I have read and agree to the Loan Agreement terms above.',
                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
                  ),
                ),
                if (_error != null) ...[
                  Container(
                    margin: const EdgeInsets.only(bottom: 10),
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(color: const Color(0xFFFEE2E2), borderRadius: BorderRadius.circular(8)),
                    child: Text(_error!, style: const TextStyle(color: DevasenaColors.danger, fontSize: 12, fontWeight: FontWeight.w600)),
                  ),
                ],
                ElevatedButton(
                  onPressed: _submitting ? null : _submit,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: DevasenaColors.brandRed,
                    foregroundColor: Colors.white,
                    minimumSize: const Size.fromHeight(48),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  child: _submitting
                      ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : Text(
                          widget.submitLoanAfterSign
                              ? (_isTa ? 'கையொப்பமிட்டு கடன் விண்ணப்பிக்கவும்' : 'Sign & Submit Loan Request')
                              : (_isTa ? 'கையொப்பத்தைச் சேமிக்கவும்' : 'Save Signed Agreement'),
                          style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
                        ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class NotificationsScreen extends StatefulWidget {
  final bool initialTamil;
  const NotificationsScreen({super.key, this.initialTamil = false});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  bool _loading = true;
  List<Map<String, dynamic>> _items = [];
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
    _initPushNotifications();
  }

  Future<void> _initPushNotifications() async {
    if (kIsWeb) return;
    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp();
      }
      final fm = FirebaseMessaging.instance;
      final settings = await fm.requestPermission(alert: true, badge: true, sound: true);
      if (settings.authorizationStatus == AuthorizationStatus.denied) {
        if (mounted) {
          setState(() => AppPushState.status = 'Push blocked: allow Notifications in Phone Settings');
        }
        return;
      }
      final token = await fm.getToken();
      if (token == null || token.isEmpty) {
        if (mounted) {
          setState(() => AppPushState.status = 'Push error: empty FCM token');
        }
        return;
      }
      final regRes = await ApiClient.post('register_device.php', {'fcm_token': token, 'platform': 'android'});
      if (regRes['ok'] == true) {
        AppPushState.registered = true;
        if (mounted) {
          setState(() => AppPushState.status = 'Push notifications: Active');
        }
      } else {
        if (mounted) {
          setState(() => AppPushState.status = 'Push sync failed: ${regRes['error'] ?? 'unknown'}');
        }
      }
      fm.onTokenRefresh.listen((newToken) async {
        if (newToken.isNotEmpty) {
          try {
            await ApiClient.post('register_device.php', {'fcm_token': newToken, 'platform': 'android'});
          } catch (_) {}
        }
      });
      FirebaseMessaging.onMessage.listen((msg) {
        if (!mounted) return;
        final title = msg.notification?.title ?? 'Devasena';
        final body = msg.notification?.body ?? '';
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(body.isNotEmpty ? '$title: $body' : title)),
        );
        _load();
      });
    } catch (e) {
      if (mounted) {
        setState(() => AppPushState.status = 'Push error: $e');
      }
    }
  }

  Future<void> _load() async {
    if (!AppPushState.registered) {
      _initPushNotifications();
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ApiClient.get('notifications.php');
      if (!mounted) return;
      if (res['ok'] == true && res['items'] is List) {
        _items = (res['items'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
        try {
          await ApiClient.post('notifications.php', {'action': 'mark_read'});
        } catch (_) {}
      } else {
        _error = (res['error'] ?? 'Could not load notifications').toString();
      }
    } catch (e) {
      _error = 'Network error: $e';
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  IconData _iconFor(String cat) {
    switch (cat) {
      case 'loan':
        return Icons.account_balance_wallet_outlined;
      case 'support':
        return Icons.support_agent_outlined;
      case 'payment':
        return Icons.receipt_long_outlined;
      default:
        return Icons.notifications_active_outlined;
    }
  }

  @override
  Widget build(BuildContext context) {
    final isTa = widget.initialTamil;
    return Scaffold(
      appBar: AppBar(
        title: Text(isTa ? 'அறிவிப்புகள்' : 'Notifications', style: const TextStyle(fontWeight: FontWeight.w800)),
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _load),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: DevasenaColors.brandRed))
          : _error != null
              ? Center(child: Text(_error!, style: const TextStyle(color: DevasenaColors.danger)))
              : _items.isEmpty
                  ? Center(
                      child: Padding(
                        padding: const EdgeInsets.all(24),
                        child: Text(
                          isTa ? 'புதிய அறிவிப்புகள் இல்லை.' : 'No notifications yet.',
                          style: const TextStyle(color: DevasenaColors.muted, fontSize: 15),
                        ),
                      ),
                    )
                  : RefreshIndicator(
                      onRefresh: _load,
                      child: ListView.builder(
                        padding: const EdgeInsets.all(14),
                        itemCount: _items.length,
                        itemBuilder: (_, idx) {
                          final n = _items[idx];
                          final unread = n['is_read'] == false;
                          return Container(
                            margin: const EdgeInsets.only(bottom: 10),
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(
                              color: unread ? const Color(0xFFFEF2F2) : DevasenaColors.white,
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(color: unread ? const Color(0xFFFECACA) : DevasenaColors.border),
                            ),
                            child: Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                CircleAvatar(
                                  radius: 18,
                                  backgroundColor: DevasenaColors.bg,
                                  child: Icon(_iconFor((n['category'] ?? '').toString()), size: 18, color: DevasenaColors.brandRed),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text((n['title'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
                                      const SizedBox(height: 4),
                                      Text((n['body'] ?? '').toString(), style: const TextStyle(fontSize: 13, height: 1.4, color: DevasenaColors.black)),
                                      const SizedBox(height: 6),
                                      Text((n['created_at'] ?? '').toString(), style: const TextStyle(fontSize: 11, color: DevasenaColors.muted)),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          );
                        },
                      ),
                    ),
    );
  }
}

class SupportTicketsScreen extends StatefulWidget {
  final bool initialTamil;
  const SupportTicketsScreen({super.key, this.initialTamil = false});

  @override
  State<SupportTicketsScreen> createState() => _SupportTicketsScreenState();
}

class _SupportTicketsScreenState extends State<SupportTicketsScreen> {
  final _subjCtrl = TextEditingController();
  final _msgCtrl = TextEditingController();
  bool _loading = true;
  bool _sending = false;
  List<Map<String, dynamic>> _tickets = [];
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _subjCtrl.dispose();
    _msgCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ApiClient.get('support.php');
      if (!mounted) return;
      if (res['ok'] == true && res['tickets'] is List) {
        _tickets = (res['tickets'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
      } else {
        _error = (res['error'] ?? 'Could not load tickets').toString();
      }
    } catch (e) {
      _error = 'Network error: $e';
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _submit() async {
    final subj = _subjCtrl.text.trim();
    final msg = _msgCtrl.text.trim();
    if (subj.isEmpty || msg.isEmpty) {
      setState(() => _error = widget.initialTamil ? 'தலைப்பு மற்றும் செய்தியை உள்ளிடவும்.' : 'Please enter subject and message.');
      return;
    }
    setState(() {
      _sending = true;
      _error = null;
    });
    try {
      final res = await ApiClient.post('support.php', {'subject': subj, 'message': msg});
      if (!mounted) return;
      if (res['ok'] == true) {
        _subjCtrl.clear();
        _msgCtrl.clear();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(widget.initialTamil ? 'டிக்கெட் அனுப்பப்பட்டது!' : 'Support ticket submitted!')),
        );
        _load();
      } else {
        setState(() => _error = (res['error'] ?? 'Could not submit ticket').toString());
      }
    } catch (e) {
      setState(() => _error = 'Network error: $e');
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isTa = widget.initialTamil;
    return Scaffold(
      appBar: AppBar(
        title: Text(isTa ? 'உதவி & டிக்கெட்டுகள்' : 'Support Tickets', style: const TextStyle(fontWeight: FontWeight.w800)),
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _load),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: DevasenaColors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: DevasenaColors.border),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(isTa ? 'புதிய உதவி டிக்கெட்' : 'New Support Ticket', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                const SizedBox(height: 10),
                if (_error != null) ...[
                  Container(
                    margin: const EdgeInsets.only(bottom: 10),
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(color: const Color(0xFFFEE2E2), borderRadius: BorderRadius.circular(8)),
                    child: Text(_error!, style: const TextStyle(color: DevasenaColors.danger, fontSize: 12, fontWeight: FontWeight.w600)),
                  ),
                ],
                TextField(
                  controller: _subjCtrl,
                  decoration: InputDecoration(
                    labelText: isTa ? 'தலைப்பு' : 'Subject',
                    border: const OutlineInputBorder(),
                    isDense: true,
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _msgCtrl,
                  maxLines: 3,
                  decoration: InputDecoration(
                    labelText: isTa ? 'உங்கள் கேள்வி / செய்தி' : 'Message',
                    border: const OutlineInputBorder(),
                    isDense: true,
                  ),
                ),
                const SizedBox(height: 12),
                ElevatedButton(
                  onPressed: _sending ? null : _submit,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: DevasenaColors.brandRed,
                    foregroundColor: Colors.white,
                    minimumSize: const Size.fromHeight(44),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  child: _sending
                      ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : Text(isTa ? 'அனுப்புக' : 'Submit Ticket', style: const TextStyle(fontWeight: FontWeight.w700)),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          Text(isTa ? 'முந்தைய டிக்கெட்டுகள்' : 'My Tickets', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
          const SizedBox(height: 8),
          if (_loading)
            const Center(child: Padding(padding: EdgeInsets.all(20), child: CircularProgressIndicator(color: DevasenaColors.brandRed)))
          else if (_tickets.isEmpty)
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                color: DevasenaColors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: DevasenaColors.border),
              ),
              child: Text(isTa ? 'டிக்கெட்டுகள் இல்லை.' : 'No support tickets yet.', style: const TextStyle(color: DevasenaColors.muted)),
            )
          else
            ..._tickets.map((t) {
              final reply = (t['admin_reply'] ?? '').toString().trim();
              final st = (t['status'] ?? 'open').toString();
              return Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: DevasenaColors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: DevasenaColors.border),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Expanded(
                          child: Text(
                            '#${t['ticket_id']} • ${t['subject']}',
                            style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: st == 'resolved' ? const Color(0xFFDCFCE7) : const Color(0xFFFEF3C7),
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            st.toUpperCase(),
                            style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.w800,
                              color: st == 'resolved' ? DevasenaColors.success : const Color(0xFF92400E),
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text((t['message'] ?? '').toString(), style: const TextStyle(fontSize: 13)),
                    if (reply.isNotEmpty) ...[
                      const Divider(height: 16),
                      Text(
                        '${isTa ? 'கிளை பதில்' : 'Branch Reply'}: $reply',
                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: DevasenaColors.success),
                      ),
                    ],
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }
}
