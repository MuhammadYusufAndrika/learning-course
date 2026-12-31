import 'package:flutter/material.dart';

/// Logo Blickpunkt Institute di atas alas putih, supaya terbaca di warna apa pun.
class InstituteLogo extends StatelessWidget {
  const InstituteLogo({super.key, this.height = 40});

  final double height;

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14)),
    child: Padding(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
      child: Image.asset(
        'assets/brand/bpi-logo.png',
        height: height,
        filterQuality: FilterQuality.medium,
        semanticLabel: 'Blickpunkt Institute (BPI)',
      ),
    ),
  );
}
