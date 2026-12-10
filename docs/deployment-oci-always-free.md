# DINEA demo — Oracle Cloud Always Free VM

This deployment path uses a self-managed Ubuntu ARM VM, Docker Compose, and Caddy for HTTPS. Oracle labels the VM resources Always Free for the life of the tenancy, but sign-up still requires identity/payment-method verification. Do not upgrade to Pay As You Go or select a resource without the **Always Free-eligible** label. Always Free VMs may be reclaimed if idle.

Oracle documents outbound SMTP restrictions for external TCP port 25. Its default VCN security list allows egress; keep that default egress rule so port 587 is not denied. Actual connectivity must still be tested from the created VM before claiming mail works.

## Before creating the VM

1. Sign in to Oracle Cloud and select the account's home region.
2. Create an Ubuntu ARM64 VM with the **VM.Standard.A1.Flex** shape using no more than 2 OCPUs and 12 GB RAM. Confirm the console marks every selected resource Always Free eligible.
3. Create a public subnet and assign a public IPv4. In the subnet security list, allow inbound TCP 22 only from your IP, and TCP 80/443 from the internet. Leave the default outbound rule enabled.
4. If the console asks you to enable paid billing, upgrade an account, or select any non-free resource, stop without confirming.
5. SSH into the VM. Install Docker Engine and the Docker Compose plugin using Docker's official Ubuntu instructions.

## Deploy

```bash
git clone --branch main https://github.com/Alexxx-glitch11/Novotel_Ibis.git dinea
cd dinea
mkdir -p certs
cp .env.example .env
```

Create a DNS name pointing at the VM public IP, for example `dinea.<public-ip-with-dashes>.sslip.io`. Set `APP_DOMAIN` and `APP_URL=https://<domain>` in `.env`. Use a one-off local `php artisan key:generate --show` to generate `APP_KEY` and paste it directly into the VM `.env`; never commit it.

Copy the **official TiDB cluster CA certificate** to `certs/tidb-ca.pem`. Configure only the `dinea_v2` endpoint and a DB account limited to `dinea_v2`:

```dotenv
APP_NAME="DINEA – Dining Experience"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<domain>
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=<TiDB host>
DB_PORT=<TiDB TLS port>
DB_DATABASE=dinea_v2
DB_USERNAME=<least-privilege user for dinea_v2>
DB_PASSWORD=<secret>
DB_SSL_REQUIRED=true
MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=true
MYSQL_ATTR_SSL_CA=/run/secrets/tidb-ca.pem

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
DEPLOY_RUN_MIGRATIONS=false

MAIL_MAILER=gmail_oauth_smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=<Gmail sender>
MAIL_FROM_ADDRESS=<same Gmail sender>
MAIL_FROM_NAME="DINEA – Dining Experience"
MAIL_OAUTH_CLIENT_ID=<OAuth client ID>
MAIL_OAUTH_CLIENT_SECRET=<OAuth client secret>
MAIL_OAUTH_REFRESH_TOKEN=<refresh token for Gmail SMTP scope>
MAIL_DEMO_MODE=false

GOOGLE_CLIENT_ID=<separate or existing web OAuth client ID>
GOOGLE_CLIENT_SECRET=<secret>
GOOGLE_REDIRECT_URI=https://<domain>/auth/google/callback
```

For Google login, add `https://<domain>` as an authorized origin and `https://<domain>/auth/google/callback` as an authorized redirect URI. Gmail SMTP OAuth needs a refresh token that was granted the `https://mail.google.com/` scope; the Google login token for `openid email profile` does not grant SMTP access. Google may require OAuth app verification for the full mail scope. Store every secret only in `.env` on the VM and restrict its permissions:

```bash
chmod 600 .env
docker compose up -d --build
docker compose ps
docker compose logs --tail=100 app
```

Caddy requests and renews the HTTPS certificate automatically after DNS points to the VM and inbound 80/443 work. Caddy and upload files persist in Docker volumes. Keep the TiDB CA file in its mounted path across app rebuilds.

## Safety and verification

- This Compose file disables migrations and does not run seeders. Keep `DEPLOY_RUN_MIGRATIONS=false`; the existing `dinea` database must never be used.
- The container's readiness check opens only a TLS-verified PDO connection to the configured database; it does not query or modify records.
- Verify the SMTP path from the VM with `openssl s_client -starttls smtp -connect smtp.gmail.com:587 -servername smtp.gmail.com`. This checks network/TLS only. Send a real message only after OAuth credentials are configured and you choose the recipient.
- After deployment, verify `docker compose ps` reports both services up and that HTTPS loads. Restart safety: `docker compose restart` and `docker compose ps`.
- Oracle can reclaim idle free VMs, and free capacity may be unavailable in the selected home region. Keep a separate backup of app uploads; this deployment has no automatic off-VM backup.
