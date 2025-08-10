# Coahchtech勤怠アプリ

Coachtech模擬案件用の勤怠アプリです。  

## 1 環境構築
1.1〜1.4までの環境環境構築を行なって下さい。

### 1.1 Dockerビルド
    1.コマンドラインにてディレクトリを指定およびDockerDesktopを立ち上げる。
    2.リポジトリをクローンする。  
        git clone git@github.com:AKIOYAMADA408942/mock-attendance.git
    3.ディレクトリに移動
        cd　mock-attendance  
    4.コンテナの生成および起動  
        docker compose up -d --build  

### 　1.2 Laravel 環境構築  

    1.PHPコンテナに入る
        docker compose exec php bash
    2.Composer パッケージのインストール
        composer install
    3. .env.example ファイルをコピーして .env ファイルを作成
        cp .env.example　.env
    4. .env ファイルのデータベース設定を下記に変更
        DB_CONNECTION=mysql
        DB_HOST=mysql
        DB_PORT=3306
        DB_DATABASE=laravel_db
        DB_USERNAME=laravel_user
        DB_PASSWORD=laravel_pass
    5.laravelアプリケーションキーの生成
        php artisan key:generate
    6.データベースのマイグレーション
        php artisan migrate
    7.データベースに初期データの挿入
        php artisan db:seed
    

### 1.3 メール認証
メール認証にmailtrapを使用しました。https://mailtrap.io/ja からアクセスしてアカウント登録をお願いします。ログインしたらサイドバーの「sandbox」->「inboxes」→「MyInbox」の順にクリック「IntegIntegrations」から「laravel7.x and 8.x」を選択し、記載のある下記項目をコピーして　.envファイルに上書きしてください。


MAIL_MAILER=  
MAIL_HOST=  
MAIL_PORT=  
MAIL_USERNAME=  
MAIL_PASSWORD=  
MAIL_ENCRYPTION=  

下記欄は適当な値(メールアドレス)を入れて設定をしてください  
MAIL_FROM_ADDRESS=

### 1.4 PHPUnit
1.3のメール認証の設定を.env.testingファイルも同様に上書きします。  
テスト用のデータベースの作成および設定をします。  
1.mysql コンテナ上でrootユーザーでログイン  

    mysql -u root -p

2.passwordは[ root ]でログインし、テスト用データベース
(demo_test)の作成  

    CREATE DATABASE demo_test;

3.phpコンテナ内でテスト用のマイグレーションを実行  

    php artisan migrate --env=testing

4.　.env.testingファイルでAPP_KEY=　の値が空であることを確認してテスト用のlaravelアプリケーションキーを作成  

    php artisan key:generate --env=testing

## 2　テスト
試験的に動かす際、2.1〜２.2までお読みの上、動かして下さい。
### 2.1 ダミーデータおよびテストアカウント
メール認証済の一般ユーザーアカウントを３つと管理者用アカウントを１つ用意しましたので下記ご活用ください。  
一般ユーザーアカウントは他ランダムで27件(合計30件)のアカウントが作成されます。  
ユーザーアカウント１は来月,先月の２ヶ月分の勤怠が登録されております。  
他ユーザーアカウントは来月,今月、先月の３ヶ月分の勤怠が初期データにて登録されております。

一般ユーザーアカウント1  
名前: コーチテック生１(今月分の勤怠登録なし)  
email: attendance-test1@example.com  
password: password  
  
一般ユーザーアカウント2  
名前: コーチテック生2  
email: attendance-test2@example.com  
password: password

一般ユーザーアカウント3  
名前: コーチテック生3  
email: attendance-test2@example.com  
password: password

一般ユーザー用ログインURL: http://localhost/login
  
管理者アカウント1  
email: admin@example.com  
password: password

管理者用ログインURL: http://localhost/admin/login

### 2.2 PHPを用いたテスト
以下のテストを用意しました。各テスト終了毎にテーブルのドロップおよびマイグレーションを行います。

* 認証機能(一般ユーザー) (RegisterUserTest.php)
* ログイン認証機能(一般ユーザー)(LoginUserTest.php)
* ログイン認証機能(管理者) (LoginAdminTest.php)
* 日時取得機能 (AttendanceDateTimeTest.php)
* ステータス確認機能 (AttendanceStatusTest.php)
* 出勤機能  (AttendanceWorkStartTest.php)
* 休憩機能 (AttendanceRestTest.php)
* 退勤機能 (AttendanceWorkOutTest.php)
* 勤怠一覧情報取得機能(一般ユーザー) (IndexAttendanceTest.php)
* 勤怠詳細情報取得機能(一般ユーザー) (ShowAttendanceTest.php)
* 勤怠詳細情報修正機能(一般ユーザー) (FixDetailAttendanceTest.php)
* 勤怠一覧情報取得機能(管理者) (IndexAttendanceDailyListTest.php)
* 勤怠詳細情報取得・修正機能(管理者)(AdminGetAndFixDetailAttendanceTest.php)
* ユーザー情報取得機能 (管理者)(GetUserInformationTest.php)
* 勤怠情報修正機能 (管理者)(AttendanceAdjustmentTest.php)
* メール認証機能 (EmailVerificationTest.php)

各機能テストはphpコンテナ内で下記に上記の()内のファイル名を入れて実行して下さい。

    vendor/bin/phpunit/ tests/Feature/ファイル名

全てのテストを実行

    vendor/bin/phpunit

## 3 使用技術
DockerCompose 3.8  
laravel 8.83.29  
PHP 7.4.9  
nginx 1.21  
MySQL 8.0.26  
laravel Fortify  
Stripe  
Mailtrap  

## 4 ER図
![image](ER.png)


## 5 データテーブル
| テーブル名                     | カラム名                  | 型              | PRIMARY KEY | UNIQUE KEY | NOT NULL | FOREIGN KEY                |
| ------------------------------ | ------------------------- | --------------- | ----------- | ---------- | -------- | -------------------------- |
| usersテーブル                  | id                        | unsigned bigint | ○           |            | ○        |                            |
|                                | name                      | varchar(255)    |             |            | ○        |                            |
|                                | email                     | varchar(255)    |             | ○          | ○        |                            |
|                                | email_verified_at         | timestamp       |             |            |          |                            |
|                                | password                  | varchar(255)    |             |            | ○        |                            |
|                                | rememberToken             | varchar(100)    |             |            |          |                            |
|                                | created_at                | timestamp       |             |            |          |                            |
|                                | updated_at                | timestamp       |             |            |          |                            |
|                                |                           |                 |             |            |          |                            |
| テーブル名                     | カラム名                  | 型              | PRIMARY KEY | UNIQUE KEY | NOT NULL | FOREIGN KEY                |
| attendancesテーブル            | id                        | unsigned bigint | ○           |            | ○        |                            |
|                                | user_id                   | unsigned bigint |             |            | ○        | users(id)                  |
|                                | date                      | date            |             |            | ○        |                            |
|                                | work_start                | time            |             |            |          |                            |
|                                | work_end                  | time            |             |            |          |                            |
|                                | resting_time              | time            |             |            |          |                            |
|                                | remark                    | varchar(255)    |             |            |          |                            |
|                                | created_at                | timestamp       |             |            |          |                            |
|                                | updated_at                | timestamp       |             |            |          |                            |
|                                |                           |                 |             |            |          |                            |
| テーブル名                     | カラム名                  | 型              | PRIMARY KEY | UNIQUE KEY | NOT NULL | FOREIGN KEY                |
| restsテーブル                  | id                        | unsigned bigint | ○           |            | ○        |                            |
|                                | user_id                   | unsigned bigint |             |            | ○        | users(id)                  |
|                                | attendance_id             | unsigned bigint |             |            | ○        | attendances(id)            |
|                                | resting_start             | time            |             |            | ○        |                            |
|                                | resting_end               | time            |             |            |          |                            |
|                                | created_at                | timestamp       |             |            |          |                            |
|                                | updated_at                | timestamp       |             |            |          |                            |
|                                |                           |                 |             |            |          |                            |
| テーブル名                     | カラム名                  | 型              | PRIMARY KEY | UNIQUE KEY | NOT NULL | FOREIGN KEY                |
| statusesテーブル               | id                        | unsigned bigint | ○           |            | ○        |                            |
|                                | user_id                   | unsigned bigint |             |            | ○        | users(id)                  |
|                                | attendance_id             | unsigned bigint |             |            |          | attendances(id)            |
|                                | rest_id                   | unsigned bigint |             |            |          | rests(id)                  |
|                                | user_status               | varchar(100)    |             |            | ○        |                            |
|                                | created_at                | timestamp       |             |            |          |                            |
|                                | updated_at                | timestamp       |             |            |          |                            |
|                                |                           |                 |             |            |          |                            |
| テーブル名                     | カラム名                  | 型              | PRIMARY KEY | UNIQUE KEY | NOT NULL | FOREIGN KEY                |
| adminsテーブル                 | id                        | unsigned bigint | ○           |            | ○        |                            |
|                                | email                     | string          |             | ○          | ○        |                            |
|                                | password                  | varchar(255)    |             |            | ○        |                            |
|                                | rememberToken             | varchar(100)    |             |            |          |                            |
|                                | created_at                | timestamp       |             |            |          |                            |
|                                | updated_at                | timestamp       |             |            |          |                            |
|                                |                           |                 |             |            |          |                            |
| テーブル名                     | カラム名                  | 型              | PRIMARY KEY | UNIQUE KEY | NOT NULL | FOREIGN KEY                |
| attendace_applicationsテーブル | id                        | unsigned bigint | ○           |            | ○        |                            |
|                                | attendance_id             | unsigned bigint |             | ○          | ○        | attendances(id)            |
|                                | user_id                   | unsigned bigint |             | ○          | ○        | users(id)                  |
|                                | new_work_date             | time            |             |            | ○        |                            |
|                                | new_work_start            | time            |             |            | ○        |                            |
|                                | new_work_end              | time            |             |            | ○        |                            |
|                                | new_resting_time          | time            |             |            |          |                            |
|                                | remark                    | varchar(255)    |             |            | ○        |                            |
|                                | application_date          | date            |             |            |          |                            |
|                                | approval_date             | date            |             |            |          |                            |
|                                | created_at                | timestamp       |             |            |          |                            |
|                                | updated_at                | timestamp       |             |            |          |                            |
|                                |                           |                 |             |            |          |                            |
| テーブル名                     | カラム名                  | 型              | PRIMARY KEY | UNIQUE KEY | NOT NULL | FOREIGN KEY                |
| rest_applicationsテーブル      | id                        | unsigned bigint | ○           |            | ○        |                            |
|                                | attendance_application_id | unsigned bigint |             |            | ○        | attendace_applications(id) |
|                                | rest_id                   | unsigned bigint |             |            |          | rests(id)                  |
|                                | new_resting_start         | time            |             |            | ○        |                            |
|                                | new_resting_end           | time            |             |            | ○        |                            |
|                                | created_at                | timestamp       |             |            |          |                            |
|                                | updated_at                | timestamp       |             |            |          |                            |
## 6 URL
* 開発環境  
* 一般ユーザー  http://localhost/login  
* 管理者ユーザー　http://localhost/admin/login  
* phpMyAdmin http://localhost:8080/  
* Mailtrap https://mailtrap.io/ja  