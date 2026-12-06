# t2025-12-24vite-wp — ABSPATH ガード（テーマ PHP 直実行防止）

## 行・完了条件

- 行: `リポジトリ運用・テンプレート_t2025-12-24vite-wp のテーマの PHP を直接開かれても実行しない（ABSPATH）`
- タスクログ: https://app.notion.com/p/40aef925a386812989c3d6ded04fc042
- 見積(h): 2（仮）
- 作業日: 2026-12-06
- 完了条件（Notion ママ）: t2025-12-24vite-wp のテーマの PHP すべてで ABSPATH の 1 行があり、無いと規約チェックが止める。今ある案件へ広げるかを影響一覧で決めている

## 必読

- タスクログ本文（起点・対応案・確認方法・やらないこと）
- 本リポ（作業フォルダ＝テーマ Git ルート）
- **参考（姉妹・完了済み）**
  - ふくさんテンプレ PR: `team-fuku/t2026-08-06wp` #34（マージ済 7c874bf）
  - 指示書: `/Users/yoshiaki/working/2026-09-01fk_team-fuku/ai-docs/2026-12-06-abspath-guard-t2026-08-06wp-plan.md`
  - 影響一覧の型: `/Users/yoshiaki/working/2026-09-01fk_team-fuku/repository/t2026-08-06wp/ai-docs/2026-12-06-abspath-guard-impact-list.md`（パスが無ければ同リポ `ai-docs/` を探す）

## 作業フォルダ

`/Users/yoshiaki/working/t2025-12-24vite-wp`

Local（想定）: `/Users/yoshiaki/Local Sites/t2025-12-24vite-wp/`（テーマ symlink の有無は着手時に確認）

## 背景（事実）

- 起点は SATOPO 公開時のテーマ直実行（詳細はタスクログ）
- 10/31 時点で本テンプレは PHP 51 中 ABSPATH 確認 0
- 姉妹の `t2026-08-06wp` は 12/6 にテーマ PHP へ ABSPATH ＋ `check:conventions` 検査を入れ済み。`scripts/` は対象外

## やること（手順案）

1. テーマ配下の `.php` を洗い、`defined('ABSPATH') || exit;` の有無を数える
2. 各ファイルで `declare(strict_types=1);` の**次の行**に `defined('ABSPATH') || exit;`（declare より前は禁止）
3. `declare` が無い PHP は `<?php` 直後。既存行があるものは重複させない
4. **`components-demo/` など本番に出さない PHP** を検査対象にするか決める → 案を出してよしあき確認（姉妹では `scripts/` を対象外にした）
5. **規約チェック** — 本リポには現状 `check:conventions` が無い。次のいずれかで「無いと止まる」を満たす（よしあき OK 後）
   - `scripts/check-conventions.mjs` を新設し `package.json` に `check:conventions` を足す（姉妹 #34 を参考）
   - または既存のチェック脚本に ABSPATH 検査だけ足す
6. 規約の説明（`AGENTS.md` や `.cursor/rules` があれば）に 1 行ルールを短く追記
7. 確認（Local）
   - 表示・管理画面が普段どおり
   - `/wp-content/themes/<テーマ>/` と `index.php` 直開き → エラーもパスも出ず何も実行されない
   - 意図的に 1 行を消すとチェックが止まる → 戻す
8. **影響一覧**を `ai-docs/2026-12-06-abspath-guard-impact-list.md` に書く。本テンプレから切った案件。公開済みへの一括は決め案を出して確認（勝手に本番へ入れない）
9. コミットまで（push はよしあき OK 後）

## やらないこと

- ふくさんテンプレ `t2026-08-06wp` を触る（済み）
- 公開済み案件への一括適用（影響一覧と方針確定の前）
- Notion の完了チェック
- Discord 自動投稿・秘密の探索

## 報告

一段落したら「完了」と自己宣言しない。何をしたか・影響一覧の案・既存案件へ広げるかの提案を説明して確認を待つ。確認後、週次計画チャットへ貼れる文として行 URL と「よしあき確認済み」を出す（Notion 完了は付けない）。
