import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/router.dart';
import '../../../app/theme.dart';
import '../../../core/device.dart';
import '../../../core/widgets/common.dart';
import '../application/inbox.dart';
import '../application/push.dart';
import '../data/notification_repository.dart';

class NotificationsPage extends ConsumerStatefulWidget {
  const NotificationsPage({super.key});

  @override
  ConsumerState<NotificationsPage> createState() => _NotificationsPageState();
}

class _NotificationsPageState extends ConsumerState<NotificationsPage> {
  @override
  void initState() {
    super.initState();
    _markRead();
  }

  /// Daftarnya dimuat dulu supaya yang baru masih terlihat menonjol.
  Future<void> _markRead() async {
    try {
      final page = await ref.read(inboxProvider.future);

      if (page.items.any((item) => !item.isRead)) {
        await ref.read(notificationRepositoryProvider).markAllRead();
        ref.invalidate(unreadCountProvider);
      }
    } on Object {
      // Kegagalannya sudah tampil di halaman.
    }
  }

  @override
  Widget build(BuildContext context) {
    final title = context.t('Notifications');

    return AsyncPage(
      title: title,
      value: ref.watch(inboxProvider),
      onRetry: () => ref.invalidate(inboxProvider),
      builder: (page) => PageScaffold(
        title: title,
        spacing: 0,
        onEnd: ref.read(inboxProvider.notifier).loadMore,
        onRefresh: () => ref.refresh(inboxProvider.future),
        children: [
          if (page.items.isEmpty) Muted(context.t('You have no notifications yet.')),
          for (final item in page.items)
            ListTile(
              key: ValueKey(item.id),
              contentPadding: EdgeInsets.zero,
              title: Text(item.title, style: TextStyle(fontWeight: item.isRead ? null : FontWeight.w700)),
              subtitle: Text('${item.body}\n${context.dateTime(item.at)}'),
              isThreeLine: true,
              trailing: item.isRead
                  ? null
                  : Icon(
                      Icons.circle,
                      size: 10,
                      color: context.colors.primary,
                      semanticLabel: context.t('New'),
                    ),
              onTap: () => openInApp(ref.read(routerProvider), appPathFor(item.path)),
            ),
        ],
      ),
    );
  }
}

class NotificationSettingsPage extends ConsumerWidget {
  const NotificationSettingsPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final title = context.t('Notifications');

    return AsyncPage(
      title: title,
      value: ref.watch(notificationChoicesProvider),
      onRetry: () => ref.invalidate(notificationChoicesProvider),
      builder: (choices) => PageScaffold(
        title: title,
        children: [
          const _PushStatusNote(),
          for (final (channel, label, values) in [
            ('push', 'On this phone', choices.push),
            ('email', 'By email', choices.email),
          ])
            Section(
              title: context.t(label),
              child: Column(
                children: [
                  for (final MapEntry(key: type, :value) in values.entries)
                    _ChoiceSwitch(
                      key: ValueKey((channel, type)),
                      label: context.t(Labels.notificationTypes[type] ?? type),
                      value: value,
                      onChanged: (next) => ref
                          .read(notificationRepositoryProvider)
                          .choose(
                            type,
                            push: channel == 'push' ? next : null,
                            email: channel == 'email' ? next : null,
                          ),
                    ),
                ],
              ),
            ),
          Muted(context.t('Messages about payments are always sent.'), style: context.texts.bodySmall),
        ],
      ),
    );
  }
}

class _PushStatusNote extends ConsumerWidget {
  const _PushStatusNote();

  @override
  Widget build(BuildContext context, WidgetRef ref) => switch (ref.watch(pushProvider)) {
    PushStatus.on || PushStatus.unknown => const SizedBox.shrink(),
    PushStatus.notConfigured => Panel(
      child: Text(context.t('Phone notifications are not set up yet in this version of the app.')),
    ),
    PushStatus.failed => Panel(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 12,
        children: [
          Text(
            context.t(
              'This phone cannot receive notifications yet. We try again each time you open the app.',
            ),
          ),
          ActionButton(label: context.t('Try again'), onPressed: ref.read(pushProvider.notifier).ask),
        ],
      ),
    ),
    PushStatus.blocked => Panel(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 12,
        children: [
          Text(context.t('Notifications from this app are blocked on your phone.')),
          FilledButton(
            onPressed: () async {
              if (!await ref.read(pushProvider.notifier).ask()) {
                await DeviceInfo.openNotificationSettings();
              }
            },
            child: Text(context.t('Allow notifications')),
          ),
        ],
      ),
    ),
  };
}

class _ChoiceSwitch extends StatefulWidget {
  const _ChoiceSwitch({super.key, required this.label, required this.value, required this.onChanged});

  final String label;
  final bool value;
  final Future<void> Function(bool value) onChanged;

  @override
  State<_ChoiceSwitch> createState() => _ChoiceSwitchState();
}

class _ChoiceSwitchState extends State<_ChoiceSwitch> {
  late bool _value = widget.value;

  Future<void> _change(bool next) async {
    setState(() => _value = next);

    try {
      await widget.onChanged(next);
    } on Object catch (error) {
      if (mounted) {
        setState(() => _value = !next);
        showFailure(context, error);
      }
    }
  }

  @override
  Widget build(BuildContext context) => SwitchListTile(
    contentPadding: EdgeInsets.zero,
    title: Text(widget.label),
    value: _value,
    onChanged: _change,
  );
}
