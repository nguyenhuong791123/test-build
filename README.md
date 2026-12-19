# J PREP CRM × AI Platform

株式会社 J Institute（J PREP）向け CRM × AI プラットフォームのデモアプリです。

## 技術スタック

| 層 | 技術 |
|---|---|
| フロントエンド | Vue.js 3 (TypeScript) + Tailwind CSS + Sass/SCSS |
| バックエンド | PHP 8.2 (フレームワークレス、PSR-4オートロード) |
| データベース | PostgreSQL 15 |
| 認証 | JWT（デモ用。本番はGoogle Auth連携想定） |
| インフラ | On-premise（Docker Compose） |

## 利用する共通サーバー

| サーバー | 用途 |
|---|---|
| **mailapi** | ユーザー招待メール送信・出席リマインダーメール送信 |

## 機能一覧

| 画面 | パス | 説明 |
|---|---|---|
| ログイン | `/login` | JWT認証ログイン |
| 経営ダッシュボード | `/dashboard` | KPIサマリー・入退塾トレンド・退塾リスク分布・アラート |
| 世帯管理 | `/households` | 世帯一覧・検索・新規作成 |
| Household 360ビュー | `/households/:id` | 世帯詳細・タイムライン・タスク・SHAP退塾リスク分析 |
| カンバン式リード管理 | `/leads` | パイプラインカンバンボード・リード登録・ステージ移動 |
| 体験・入塾手続管理 | `/trials` | 体験予約・Day0/2/5フォロー進捗・LINE一括送信 |
| 出席・振替管理 | `/attendance` | 出席記録・欠席超過アラート・リマインダーメール送信 |
| 退塾予兆検知・NBA | `/churn` | LightGBMリスクスコア・SHAPウォーターフォール・AI次善アクション・一括タスク作成 |
| RAGナレッジ検索 | `/knowledge` | 自然言語検索・引用元表示・フィードバック・検索履歴 |
| LINEチャット連携 | `/line-chat` | コンタクト一覧・チャット・定型文テンプレート・世帯紐付け・対応済み |
| システム設定 | `/settings` | ユーザー管理・ユーザー招待・PIIアクセス監査ログ・データインポート |

## セットアップ

### 前提条件
- Docker / Docker Compose がインストール済み
- 共通サービスネットワーク `aib-services` が作成済み
