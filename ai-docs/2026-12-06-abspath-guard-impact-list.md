# t2025-12-24vite-wp ABSPATH — 影響一覧と広げ方針（案）

作業日: 2026-12-06  
対象行: [リポジトリ運用・テンプレート_t2025-12-24vite-wp のテーマの PHP を直接開かれても実行しない（ABSPATH）](https://app.notion.com/p/40aef925a386812989c3d6ded04fc042)

## テンプレ側（この行で実施）

- テーマ PHP 50 ファイルに `defined('ABSPATH') || exit;`（`components-demo/`・`tools/` 含む）
- `scripts/` は PHP 無し（対象外方針は姉妹と同じ）
- `scripts/check-conventions.mjs` / `package.json` の `check:conventions` / `AGENTS.md` / `ai-docs/architecture.md` / `.cursor/rules/php-abspath-guard.mdc` に検査と 1 行ルールを追加

## GitHub 上で `rea1i2e/t2025-12-24vite-wp` から切ったリポ

`template_repository` が `rea1i2e/t2025-12-24vite-wp` のもの（2026-12-06 時点・分かる範囲）。

| リポ | 案件の目安 | 本番の直実行／display_errors（分かる範囲） | 今すぐテーマへ広げるか |
|------|------------|---------------------------------------------|------------------------|
| `rea1i2e/2026-05-19sy` | cariot | 未確認（振り返り上このテンプレ由来） | 保留（下の方針） |
| `rea1i2e/2026-01-26mm` | クマ取りクリニック | 未確認 | 保留 |
| `rea1i2e/2026-05-12ik` | PLD | 参考: pld.co.jp は display_errors OFF → 空の 500（ナレッジ 10/31）。テーマ由来は別系統の可能性あり | 保留 |
| `rea1i2e/2026-06-09bz` | smtFor奈良医大 | 未確認 | 保留 |
| `rea1i2e/2025-03-14an` | TEXeg コーポレート | 未確認 | 保留 |
| `rea1i2e/2026-01-09sy` | AIコーディングテスト TM-ROB | 検証寄り | 保留 |
| `rea1i2e/2026-01-09sy2` | AIコーディング練習2 | 検証寄り | 保留 |

テンプレ本体の検証環境 `t2025-12-24vite-wp.rea1i2e.net` はテンプレ自身。公開後は display_errors OFF で十分なことが多い。

別系統の例: `2026-03-06ik` は `template_repository` が静的テンプレ `t2025-10-01vite`。**この行の一括対象には入れない。**  
ふくさん由来（SATOPO 等）は姉妹行側。**触らない。**

## 広げ方針（決め案・よしあき確認用）

1. **今すぐ**: テンプレ `t2025-12-24vite-wp` のみ（本変更）。新規案件はテンプレから切れば自動で入る。
2. **既存本番**: 一括で入れない。次にその案件を触るタイミングで同じ 1 行＋必要なら `check:conventions` を持ち込む。
3. **display_errors が ON のままの本番があれば**: テーマ改修より先にパネル OFF を優先（パス露出の即時止め）。
4. **検証／練習リポ（sy / sy2）**: 急がない。触るときにテンプレから再切るか、同じパッチを入れる。

勝手に本番・既存案件リポへは入れない。
