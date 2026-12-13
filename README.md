# Web掲示板サービス

テキスト投稿・画像投稿(5MB以下)に対応したシンプルなWeb掲示板です。
nginx + PHP-FPM + MySQLをDocker Composeで構築しています。

## 動作環境

- Amazon Linux 2023 (EC2)
- インバウンドルールでTCP 80番ポートを許可していること(セキュリティグループ設定)

## 構築手順

### 1. Gitのインストール

```
sudo dnf install -y git
```

### 2. リポジトリのclone

```
git clone https://github.com/Zetty213/Web.git
cd Web
```

### 3. Dockerのインストールと起動

```
sudo dnf install -y docker
sudo systemctl enable --now docker
sudo usermod -aG docker ec2-user
```

実行後、一度ログアウトし再度SSH接続してください(グループ設定反映のため)。

### 4. Docker Composeプラグインの導入

Amazon Linux 2023の標準リポジトリには`docker-compose-plugin`パッケージが存在しないため、公式配布バイナリを直接配置します。

```
mkdir -p ~/.docker/cli-plugins
curl -SL https://github.com/docker/compose/releases/latest/download/docker-compose-linux-x86_64 -o ~/.docker/cli-plugins/docker-compose
chmod +x ~/.docker/cli-plugins/docker-compose
docker compose version
```

### 5. buildxプラグインの導入

イメージのビルドに必要です。同様に公式配布バイナリを配置します。

```
mkdir -p ~/.docker/cli-plugins
BUILDX_VERSION=$(curl -s https://api.github.com/repos/docker/buildx/releases/latest | grep -Po '"tag_name": "\K.*?(?=")')
curl -SL "https://github.com/docker/buildx/releases/download/${BUILDX_VERSION}/buildx-${BUILDX_VERSION}.linux-amd64" -o ~/.docker/cli-plugins/docker-buildx
chmod +x ~/.docker/cli-plugins/docker-buildx
docker buildx version
```

### 6. パスワードの設定

データベースのパスワードは、コードには書かず `.env` ファイルで管理します。

```
cp .env.example .env
vi .env
```

`change_me_root` と `change_me_user` を、自分で決めたパスワードに書き換えてください。`.env` は `.gitignore` に入っているため、GitHubには公開されません。

### 7. アップロード用ディレクトリの準備

画像はPHP-FPMのコンテナ（実行ユーザーは `www-data`、UID 33）が書き込みます。誰でも書き込める `777` にはせず、`www-data` だけが書き込めるようにします。

```
mkdir -p src/uploads
sudo chown 33:33 src/uploads
chmod 755 src/uploads
chmod -R o+rX src
```

### 8. コンテナの起動

```
docker compose up -d --build
docker compose ps
```

nginx / php / db の3コンテナが Up になっていることを確認してください。

### 9. 動作確認

ブラウザで以下にアクセスします。

```
http://<EC2のパブリックIP>/
```

投稿フォームが表示され、テキストと画像を投稿すると一覧に反映されれば構築完了です。

## セキュリティ対策

- **SQLインジェクション対策**：PDOのプリペアドステートメントを使用（エミュレーションは無効）
- **XSS対策**：出力時に `htmlspecialchars()` でエスケープ
- **画像アップロード**
  - サーバー側で5MB以下かを確認
  - ファイル名の拡張子は信用せず、ファイルの中身から画像の種類を判定（JPEG / PNG / GIF / WebP のみ許可）
  - 保存名はランダムに生成し、拡張子も判定結果から決定
  - nginxの設定で、`uploads` フォルダ内のPHPは実行しない
- **権限**：アップロード先はPHP-FPMの実行ユーザーだけが書き込める設定（`777` は使わない）
- **秘密情報**：データベースのパスワードは `.env` で管理し、リポジトリには含めない
- **エラー表示**：データベース接続エラーの詳細は利用者に表示せず、ログにのみ記録

## 動作検証

初版の構成について、新規EC2インスタンスに対し本手順書のみに従って構築し、実際に投稿・画像アップロードが動作することを確認しました。

最初の手順書では、Docker Composeを `dnf install docker-compose-plugin` で入れる手順になっていました。しかし、Amazon Linux 2023の標準リポジトリにはこのパッケージがなく、新規EC2での再現時に構築できませんでした。そのため、公式配布バイナリを配置する手順（4・5）に修正しています。

## 改善履歴

公開後にセキュリティの観点で見直し、以下を修正しました。

- アップロード先の権限を `777` から、実行ユーザーのみ書き込み可能な設定に変更
- 画像アップロードで、ファイルの中身による種類判定を追加し、`uploads` 内でのPHP実行を禁止
- データベースのパスワードを `.env` に分離

## 生成AIの活用について

本リポジトリのコードと手順書は、生成AI（Claude）を使って作成しました。

- **AIに任せたこと**：構成案、PHPのコード、Docker Compose・nginxの設定、手順書の下書き
- **自分で行ったこと**：要件の整理と優先順位の判断、AWS EC2での構築、新規EC2での再現検証と手順書の修正、セキュリティの観点での見直し

## 補足

授業用のAWS環境（AWS Academy）で構築したため、現在サーバーは停止しています。上記の手順で、どのEC2でも再構築できます。
