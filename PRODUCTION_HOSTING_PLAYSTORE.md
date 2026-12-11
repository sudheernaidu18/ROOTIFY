# ROOTIFY – Live Hosting & Google Play Store Readiness Checklist

Right now, your **Android App** and **Website** are both live and synchronized locally with your **XAMPP Apache + MySQL (`rootify_db`)** server:
- **Website:** `http://localhost/ROOTIFY/WEBSITE/index.php`
- **Backend API:** `http://localhost/ROOTIFY/BACKEND/api/`
- **USB Phone Connection:** `http://127.0.0.1/ROOTIFY/BACKEND/api/` (via `adb reverse tcp:80 tcp:80`)
- **Emulator Connection:** `http://10.0.2.2/ROOTIFY/BACKEND/api/`

> **Important:** Google Play Store users on other networks cannot connect to `127.0.0.1`, `10.0.2.2`, or `192.168.x.x` on your personal laptop. Follow the steps below to deploy ROOTIFY live for public Play Store users.

---

## Step 1: Deploy Backend & Website to Public HTTPS Hosting
1. Provision a PHP 8.1+ & MySQL 8.0+ server with an **SSL certificate (`https://`)** (e.g., Hostinger, DigitalOcean, AWS EC2, or cPanel VPS) with a domain such as `https://rootifyclinic.com`.
2. Upload `BACKEND/` and `WEBSITE/` to your public web root and import `BACKEND/database.sql` into your production MySQL database.
3. Update `BACKEND/config/config.php` (or server environment variables):
   - `ROOTIFY_DB_HOST`, `ROOTIFY_DB_NAME`, `ROOTIFY_DB_USER`, `ROOTIFY_DB_PASS`
   - Set a strong random 64+ character `ROOTIFY_JWT_SECRET`
4. Ensure `BACKEND/uploads/clinical_images/` and `BACKEND/uploads/profiles/` are writable (`0755`) and `.htaccess` script blocking remains active.

---

## Step 2: Point Android App to Production HTTPS URL
1. In `ANDROID_APP/app/build.gradle`:
   - Update `DEFAULT_API_BASE_URL` to your live HTTPS endpoint:
     ```groovy
     buildConfigField "String", "DEFAULT_API_BASE_URL", "\"https://rootifyclinic.com/BACKEND/api/\""
     ```
2. In `ANDROID_APP/app/src/main/java/com/rootify/app/utils/SessionManager.java`:
   - Return `BuildConfig.DEFAULT_API_BASE_URL` directly in `getApiBaseUrl()` so all release users hit your `https://` server.
3. In `ANDROID_APP/app/src/main/AndroidManifest.xml`:
   - Change `android:usesCleartextTraffic="true"` to `"false"` (required for Google Play security best practices).
4. In `ANDROID_APP/app/src/main/res/layout/activity_login.xml` and `LoginActivity.java`:
   - Remove the quick Demo Patient / Demo Doctor helper buttons before submitting to Google Play.

---

## Step 3: Build Signed Release `.aab` for Google Play Console
1. In Android Studio: **Build -> Generate Signed Bundle / APK -> Android App Bundle (`.aab`)**.
2. Create and safely back up a `.jks` upload keystore.
3. Verify `applicationId` (`com.rootify.app` — change to your own unique domain package ID if publishing publicly), `versionCode`, and `versionName`.
4. Upload the signed `app-release.aab` in **Google Play Console**, add your **Privacy Policy URL**, **Data Safety** disclosure (camera/photos, personal & health questionnaire data transmitted over HTTPS), and **Medical/Wellness Disclaimer** ("Preliminary wellness risk assessment, not a medical diagnosis").
