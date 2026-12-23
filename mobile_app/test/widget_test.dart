import 'package:flutter_test/flutter_test.dart';
import 'package:finfriend_customer/main.dart';

void main() {
  testWidgets('Login screen renders FinFriend brand', (WidgetTester tester) async {
    await tester.pumpWidget(const FinFriendApp());
    expect(find.text('FinFriend'), findsOneWidget);
    expect(find.text('Sign In'), findsOneWidget);
  });
}
