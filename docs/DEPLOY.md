# Deploying InstaWeb

**Run the whole app on Render** (Docker). Render hosts the web server and the queue worker in one container and reads the `render.yaml` in this repo.

## Why not Vercel?

InstaWeb is one Laravel app that needs a **long-running queue worker** (reading sources and generating sites takes longer than a request) and **file uploads that persist between requests**. Vercel runs short-lived, stateless functions: no durable filesystem and no always-on worker, so the build pipeline and uploads would not work there. Vercel is a good fit for a separate static or JavaScript front end, which this project does not have.

## 1. A MySQL database

Render has no managed MySQL (only Postgres), and a free Render web service has no disk to host one. Use a free external MySQL-compatible database, for example **TiDB Cloud (Serverless)** or **Aiven (free MySQL)**. Check each provider's current free-plan limits.

1. Create a database called `instaweb`.
2. Note the **host, port, database, username and password**.
3. TLS is enabled by default in `render.yaml` using the system CA bundle (`MYSQL_ATTR_SSL_CA`). If your provider needs its own CA certificate (Aiven does), tell me and I will add it to the image.

## 2. Make an app key

```bash
echo "base64:$(openssl rand -base64 32)"
```

Keep this value. If it changes, every browser session becomes invalid and owners lose access to their sites.

## 3. Deploy on Render

1. Render dashboard, **New**, **Blueprint**, pick `CodebyJanak/instaweb`.
2. Fill the prompted variables:

| Variable | Value |
|---|---|
| `APP_KEY` | the key from step 2 |
| `APP_URL` | `https://<service-name>.onrender.com` (set it after the first deploy if you do not know it yet) |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | from step 1 |
| `GEMINI_API_KEY` | free key from https://aistudio.google.com/apikey |
| `SERPER_API_KEY` | optional (https://serper.dev) |

3. **Apply**. The first build takes a few minutes (Composer, npm, Docker layers).
4. On start the container runs the migrations, starts the queue worker and then Apache. Open `https://<service-name>.onrender.com/up` for a health check, then use the app.

## What to know about the free plan

| Behaviour | Effect on InstaWeb |
|---|---|
| Sleeps after 15 minutes without traffic (about one minute to wake) | Open the site a minute before a demo or recording. |
| Filesystem is wiped on every restart, redeploy and spin-down | Uploaded files disappear. Text extracted from them is already saved in MySQL, but **gallery photos will break** after a restart. Sessions are stored in MySQL for this reason. For permanent photos, move uploads to object storage or use a paid plan with a persistent disk. |
| No shell access | Read logs in the Render dashboard (`LOG_CHANNEL=stderr`). |
| Single instance | The queue worker runs inside the web container, so there is nothing else to deploy. |

## Troubleshooting

- **Deploy fails with `APP_KEY is not set`**: add it in Environment and redeploy.
- **`SQLSTATE` connection or SSL errors in the logs**: re-check host and port, and that the provider allows connections from anywhere (or from Render's outbound IPs).
- **A site stays on "Received" or "Reading sources"**: check the logs for the `queue:work` output. The worker restarts itself if it exits.
- **Generation fails immediately**: `GEMINI_API_KEY` is missing or the model name is retired. Change `GEMINI_MODEL`.
- **Assets look unstyled**: the Docker build runs `npm run build`; check the build log for a Vite error.

## Run it locally with Docker (optional)

```bash
docker build -t instaweb .
docker run --rm -p 8080:10000 --env-file .env -e APP_KEY="base64:$(openssl rand -base64 32)" instaweb
```

Point `DB_HOST` in `.env` at a MySQL the container can reach (for example `host.docker.internal`).
