# Redmine 7.0.3 — PHP 8 + SQLite3 移植版

Ruby on Rails 製の **Redmine 7.0.3** を、**PHP 8** および **SQLite3 (標準データベース)** で外部パッケージ不要・即座に動作するように移植したプロジェクト管理アプリケーションです。

## 動作要件

- **PHP 8.1 以上** (PHP 8.6 動作確認済み)
- PHP 標準拡張: `pdo_sqlite`, `mbstring`, `json`, `openssl`
- Composer や Node.js 等の外部依存なし

## 動かし方（クイックスタート）

### 1. サーバーを起動する

ターミナルで `redmine-7.0.3-php` フォルダに移動し、PHP のビルトインサーバーを起動します。

```bash
cd redmine-7.0.3-php
php -S 127.0.0.1:8080 -t public public/router.php
```

※ ポート `8080` が使用中の場合は `127.0.0.1:8000` などに変更してください。

### 2. ブラウザで開く

ブラウザで以下の URL にアクセスします。

- `http://127.0.0.1:8080`

※ SQLite3 データベース (`db/redmine.sqlite3`) が存在しない場合、初回アクセス時に自動で初期化されます。

### 3. ログインする

右上の **ログイン** から以下の初期アカウントでログインできます。

- **ログインID**: `admin`
- **パスワード**: `admin`

### 4. 停止する

起動しているターミナルで `Ctrl + C` を押すと停止します。

---

## よく使うコマンド

- **DBを初期化して作り直す（サンプルデータ付き）**
  ```bash
  php bin/setup.php --reset --sample
  ```
- **空の状態で初期化する（サンプルプロジェクトなし）**
  ```bash
  php bin/setup.php --reset
  ```
- **英語デフォルトで初期化する**
  ```bash
  php bin/setup.php --reset --lang=en
  ```
- **動作確認テストを実行する**
  ```bash
  php tests/integration_test.php
  ```

※ `bin/setup.php` のオプション:
- `--sample`: サンプルプロジェクト・チケット・Wiki・ニュース・フォーラムを投入
- `--lang=en` / `--lang=ja`: デフォルト構成の言語指定（初期値: `ja`）
- `--reset`: 既存の `db/redmine.sqlite3` を削除して再作成

## 移植済み機能一覧

- **認証・アカウント管理**: ログイン/ログアウト、セルフ登録、マイページ、個人設定、パスワード変更、REST API キー発行
- **プロジェクト管理**: プロジェクト一覧・作成・階層構造、概要サマリー、プロジェクト設定（基本情報・メンバー管理・バージョン・カテゴリー・フォーラム・モジュール有効化/無効化・トラッカー）、終了/再開/アーカイブ
- **チケット管理**: 一覧・絞り込み・ソート・ページネーション、CSV/JSON エクスポート、新規作成・コピー・編集・削除、履歴（ジャーナル差分追跡・プライベート注記）、子チケット、関連チケット、ウォッチャー、添付ファイル、カスタムフィールド、リアクション（Redmine 7.0 機能）
- **ガントチャート / カレンダー / 活動 / サマリーレポート**
- **ロードマップ & バージョン管理**: 進捗バー、予定/実績工数集計
- **時間管理（工数）**: 作業時間登録・一覧・編集・削除・グループ別集計レポート
- **Wiki**: ページ作成/編集、Markdown/Wiki 記法（`#123` チケットリンク、`[[ページ名]]` リンク）、リビジョン履歴、バージョン間差分（Diff）、保護/保護解除、名称変更、添付ファイル
- **ニュース・文書・ファイル・フォーラム（掲示板）**
- **横断検索**: チケット・Wiki・ニュース・文書・フォーラム・プロジェクト検索
- **管理パネル (`/admin`)**: プロジェクト管理、ユーザー、グループ、ロールと権限（権限マトリックス）、トラッカー、チケットステータス、ワークフロー遷移マトリックス、カスタムフィールド、選択肢の値、システム設定、Webhook（Redmine 7.0 機能）、システム情報
- **REST JSON API**: `/projects.json`, `/issues.json`, `/issues/:id.json`, `/users.json`, `/time_entries.json`（`X-Redmine-API-Key` または Basic 認証対応）
- **UI**: Redmine 7.0.3 公式 CSS・Noto Sans フォント・SVG スプライトアイコン採用、日本語 / 英語切替対応

## ディレクトリ構成

```text
redmine-7.0.3-php/
├── app/
│   ├── Controllers/   # 各機能コントローラ (27クラス)
│   ├── Core/          # Database(SQLite3), Router, Request, Response, Auth, Permission, I18n, TextFormatter 等
│   ├── Helpers/       # テンプレートヘルパー関数
│   ├── Models/        # User, Project, Issue, Journal, Attachment, CustomField, Reaction
│   └── Views/         # Redmine 7.0.3 レイアウト・画面テンプレート
├── bin/
│   └── setup.php      # SQLite3 DB初期化・シードCLI
├── config/
│   ├── app.php
│   ├── database.php   # SQLite3 標準設定
│   ├── routes.php     # Redmine 互換ルーティング
│   └── locales/       # ja.php / en.php
├── db/
│   ├── schema.sql     # SQLite3 スキーマ定義
│   └── redmine.sqlite3
├── files/             # 添付ファイル保存先
├── public/
│   ├── index.php      # Web エントリポイント
│   ├── router.php     # PHP ビルトインサーバー用ルーター
│   └── assets/        # Redmine 7.0.3 CSS / フォント / SVG アイコン / JS
└── tests/
    └── integration_test.php
```

## テスト実行

```bash
php tests/integration_test.php
```
