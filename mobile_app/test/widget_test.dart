import 'package:flutter_test/flutter_test.dart';
import 'package:finfriend_customer/main.dart';

void main() {
  testWidgets('Login screen renders Devasena brand', (WidgetTester tester) async {
    await tester.pumpWidget(const FinFriendApp());
    expect(find.text('Customer App'), findsOneWidget);
    expect(find.text('Sign In'), findsWidgets);
  });
}
