
# 勤怠管理システム

## アプリケーション概要

一般ユーザーの勤怠管理および管理者による
勤怠情報の確認・修正・承認を行うアプリケーションです。

### 一般ユーザー機能

- 会員登録・ログイン・ログアウト
- メール認証
- 出勤・退勤・休憩の打刻
- 勤怠一覧・勤怠詳細の確認
- 勤怠修正申請
- 修正申請一覧の確認
- マイ勤怠レポート

### 管理者機能

- ログイン・ログアウト
- 日別勤怠一覧の確認
- 勤怠詳細の確認・修正
- スタッフ一覧の確認
- スタッフ別月次勤怠一覧の確認
- 勤怠情報のCSV出力
- 修正申請の確認・承認

### 発展機能

- 勤怠管理REST API
- 過去6ヶ月分の勤怠レポート
- 遅刻・早退・長時間労働の検知

## 環境構築

### 前提条件

- Git
- Docker
- Docker Compose

Windowsの場合は、WSL2上での実行を推奨します。

### Docker・Laravel環境構築

1. リポジトリをクローンする

   ```bash
   git clone https://github.com/miyu080798/AttendanceManagement.git
   cd AttendanceManagement
   ```

2. 環境変数ファイルを作成する

   ```bash
   cp .env.example .env
   ```

3. Composerパッケージをインストールする

   ```bash
   docker run --rm \
     -u "$(id -u):$(id -g)" \
     -v "$(pwd):/var/www/html" \
     -w /var/www/html \
     laravelsail/php84-composer:latest \
     composer install
   ```

   Composerの初期インストールにはPHP 8.4のDockerイメージを使用します。
    アプリケーションの実行環境はLaravel SailのPHP 8.5です。

4. Dockerコンテナをビルド・起動する

   ```bash
   ./vendor/bin/sail up -d --build
   ```

5. アプリケーションキーを生成する

   ```bash
   ./vendor/bin/sail artisan key:generate
   ```

6. マイグレーションを実行する

   ```bash
   ./vendor/bin/sail artisan migrate
   ```

7. ダミーデータを登録する

   ```bash
   ./vendor/bin/sail artisan db:seed
   ```

8. フロントエンドの依存パッケージを
   インストールし、ビルドする

   ```bash
   ./vendor/bin/sail npm ci
   ./vendor/bin/sail npm run build
   ```

### Dockerコンテナの停止

```bash
./vendor/bin/sail down
```

## ログイン情報

Seederを実行すると、以下のユーザーが登録されます。

| 権限 | メールアドレス | パスワード |
| --- | --- | --- |
| 一般ユーザー | user1@example.com | password |
| 一般ユーザー | user2@example.com | password |
| 管理者 | user3@example.com | password |

すべてメール認証済みのユーザーです。

一般ユーザーは一般ユーザー用ログイン画面、
管理者は管理者用ログイン画面からログインしてください。

## ダミーデータ

全ユーザーに勤怠・休憩データが登録されます。

user1@example.comには、
レポート機能の確認用として以下のデータを登録しています。

- 過去5ヶ月：各月15日分の通常勤務
- 当月：17日分の勤怠データ
  - 通常勤務：10日
  - 残業：3日
  - 遅刻：2日
  - 早退：1日
  - 長時間労働：1日

休憩時間はすべて12:00〜13:00です。

### レポートの期待値

| 項目 | 期待値 |
| --- | --- |
| 総労働時間 | 744時間 |
| 総残業時間 | 10時間 |
| 平均労働時間 | 8時間5分 |
| 遅刻回数 | 2回 |
| 早退回数 | 1回 |
| 長時間労働日数 | 1日 |

採点用データの件数を確保するため、
当月のダミーデータには未来の日付が含まれる場合があります。

また、打刻機能の確認ができるよう、
Seeder実行当日の勤怠データは登録していません。

Seederは初期構築時に1回実行してください。

## 使用技術（動作確認環境）

- PHP 8.5.12
- Laravel 10.50.3
- MySQL 8.4.10
- Laravel Sail 1.67.0
- Laravel Fortify 1.36.2
- Laravel Sanctum 3.3.3
- Node.js 24.22.1
- npm 12.2.1
- Blade
- HTML / CSS
- Vite
- Docker
- Mailpit
- PHPUnit

## ER図

![ER図](docs/er-diagram.png)

## URL

| 画面・サービス | URL |
| --- | --- |
| 会員登録 | http://localhost/register |
| 一般ユーザーログイン | http://localhost/login |
| 管理者ログイン | http://localhost/admin/login |
| 勤怠打刻 | http://localhost/attendance |
| 勤怠一覧 | http://localhost/attendance/list |
| マイ勤怠レポート | http://localhost/attendance/report |
| 管理者勤怠一覧 | http://localhost/admin/attendance/list |
| スタッフ一覧 | http://localhost/admin/staff/list |
| 修正申請一覧 | http://localhost/stamp_correction_request/list |
| phpMyAdmin | http://localhost:8080 |
| Mailpit | http://localhost:8025 |

## API

ベースURL：http://localhost/api/v1

| HTTPメソッド | エンドポイント | 処理 |
| --- | --- | --- |
| GET | /attendance-records | 勤怠一覧取得 |
| GET | /attendance-records/{id} | 勤怠詳細取得 |
| POST | /attendance-records | 勤怠登録 |
| PUT / PATCH | /attendance-records/{id} | 勤怠更新 |
| DELETE | /attendance-records/{id} | 勤怠削除 |

GETリクエストは認証不要です。

登録・更新・削除には、
Laravel Sanctumによる認証が必要です。

更新・削除は対象勤怠の所有者または管理者のみ実行できます。

## テスト

SQLiteのインメモリデータベースを使用して
自動テストを実行します。

```bash
./vendor/bin/sail exec \
  -e APP_ENV=testing \
  -e DB_CONNECTION=sqlite \
  -e DB_DATABASE=:memory: \
  laravel.test php artisan test
```

動作確認結果：109件成功（401アサーション）

## 注意事項

本アプリケーションは学習用の模擬案件です。
ダミーデータを使用したローカル環境での動作を想定しています。
