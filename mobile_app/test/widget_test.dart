import 'package:flutter_test/flutter_test.dart';
import 'package:finfriend_customer/main.dart';

void main() {
  testWidgets('Login screen renders Devasena Passbook and WhatsApp signup', (WidgetTester tester) async {
    await tester.pumpWidget(const FinFriendApp());
    expect(find.text('Customer Passbook'), findsOneWidget);
    expect(find.text('Sign In'), findsOneWidget);
    expect(find.text('Request Account on WhatsApp'), findsOneWidget);
  });
}
