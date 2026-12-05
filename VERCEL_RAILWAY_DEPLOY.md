# Deploy AI Career 24/7 on Railway (Backend + MySQL) & Vercel (Frontend)

## Step 1: Deploy Backend + MySQL on Railway
1. Go to [railway.app](https://railway.app) and sign in with GitHub.
2. Click **New Project** -> **Deploy from GitHub repo** -> select `ariful127853/ai-career`.
3. Open the service **Settings** -> **Root Directory**: set to `backend`.
4. In the same Railway project, click **+ New** -> **Database** -> **Add MySQL**.
5. Go to your Laravel service **Variables** and add:
   - `APP_NAME="AI Career"`
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_KEY=` *(run `php artisan key:generate --show` locally or generate a `base64:...` key)*
   - `APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}`
   - `DB_CONNECTION=mysql`
   - `DB_HOST=${{MySQL.MYSQLHOST}}`
   - `DB_PORT=${{MySQL.MYSQLPORT}}`
   - `DB_DATABASE=${{MySQL.MYSQLDATABASE}}`
   - `DB_USERNAME=${{MySQL.MYSQLUSER}}`
   - `DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}`
   - `SANCTUM_EXPIRATION=1440`
   - `AI_PROVIDER=gemini`
   - `AI_API_KEY=<YOUR_GEMINI_API_KEY>`
   - `AI_MODEL=gemini-3.5-flash-lite`
   - `AI_API_BASE_URL=https://generativelanguage.googleapis.com/v1beta/openai`
   - `AI_DEMO_MODE=false`
   - `FRONTEND_URL=https://<your-vercel-app>.vercel.app` *(set after Step 2)*
   - `CORS_ALLOWED_ORIGINS=https://<your-vercel-app>.vercel.app` *(set after Step 2)*
6. Under **Settings -> Networking**, click **Generate Domain** (e.g. `https://ai-career-api.up.railway.app`).
7. Verify `https://<your-railway-domain>/api/health` returns `{"status":"ok","database":"connected"}`.

## Step 2: Deploy Frontend on Vercel
1. Go to [vercel.com](https://vercel.com) and sign in with GitHub.
2. Click **Add New... -> Project** -> import `ariful127853/ai-career`.
3. Set **Root Directory** to `frontend`.
4. Add Environment Variable:
   - `VITE_API_URL=https://<your-railway-domain>/api`
5. Click **Deploy**.
6. Copy your Vercel URL (e.g. `https://ai-career.vercel.app`) and paste it into Railway's `FRONTEND_URL` and `CORS_ALLOWED_ORIGINS` variables.
