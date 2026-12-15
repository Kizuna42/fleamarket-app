# Fleamarket

商品を探し、注文後に自分の購入履歴を開くまでを試せる一品物のフリマです。COACHTECH の模擬課題をもとに作った学習用アプリです。実際の支払いや発送は行いません。

![商品一覧。写真、状態、価格を見比べ、販売中の品に絞り込めます](docs/catalog.jpg)

## まず試すこと

1. 商品名で検索し、販売中だけに絞って価格の安い順に並べます。
2. 架空のメールアドレスで会員登録し、架空の郵便番号と住所を設定します。いいねした品はマイリストでまとめて確認できます。
3. 詳細からコメントを投稿し、購入手続きへ進みます。配送先を変更するとプロフィールにも反映されます。
4. コンビニ払いを選び、金額と配送先を確認してデモ注文を確定します。支払い番号は発行しません。一覧には Sold が付き、マイページには購入時の価格が残ります。
5. 出品は写真を1枚、カテゴリ、状態、説明、価格を入力します。自分の出品は買えません。

[スマートフォンでの商品詳細](docs/product.jpg) · [注文を保存する処理](src/app/Services/PurchaseService.php) · [同時購入の検査](src/tests/mysql-purchase-race.php)

## はじめて起動する

Docker Compose v2 が必要です。PHP 8.4、Laravel 13、MySQL 8.4、nginx を使います。Blade、CSS と JavaScript はそのまま配信します。

空の開発用環境で、[設定例](src/.env.example)をもとに `src` に Laravel のローカル環境設定を用意します。リポジトリ直下から次を実行してください。

```sh
export LOCAL_UID=$(id -u) LOCAL_GID=$(id -g)
docker compose up -d --build
docker compose exec php composer install
docker compose exec php php artisan key:generate
docker compose exec php php artisan storage:link
docker compose exec php php artisan migrate --seed
```

[ローカルのフリマ](http://localhost:8081/) を開きます。公開ポートはループバックに限定し、MySQL はコンテナ間だけで使います。サンプル写真は課題提供元の外部ストレージから読み込みます。出品した画像はローカルの公開ストレージに保存します。個人情報や実際の配送先は入れないでください。

停止は `docker compose down`、再開は同じ UID と GID で `docker compose up -d`。MySQL のデータは名前付きボリュームに残ります。

## 注文のルール

- 注文時は商品行をロックし、購入者、在庫、金額を再確認します。購入時の価格・配送先の記録と売り切れへの変更を同じトランザクションで確定します。DB でも商品ごとに注文を1件に制限します。
- カードは Stripe のテスト用設定があるときだけ選択できます。同じ決済からの再訪は重複注文にせず、別の購入者に先を越された場合はテスト返金を試みます。自動テストでは Stripe をモックします。
- カードの照合にはブラウザからの帰着が必要です。Webhook による自動照合、実際の収納と配送には対応していません。本番の販売には使えません。

## 検査

```sh
docker compose exec php vendor/bin/phpunit
```

通常は SQLite のメモリ DB で実行します。MySQL は空の使い捨て DB `market_test` 専用です。[CI](.github/workflows/test.yml) では同じ検査を MySQL でも実行し、続いて `php tests/mysql-purchase-race.php` で2人が同時に注文しても注文1件、拒否1件になることを検証します。デモ DB や既存データには接続しないでください。

## 旧版から移行するとき

新規起動の手順を既存の環境に適用しないでください。DB とアップロード画像、既存のアプリケーションキーを復元できる形で保管し、複製で移行を試します。既存のキーは再生成せず、開発用の設定例で上書きしません。注文の重複が見つかると[移行処理](src/database/migrations/2026_12_15_000000_enforce_single_purchase_per_item.php)が停止します。履歴は自動で削除・統合しません。
