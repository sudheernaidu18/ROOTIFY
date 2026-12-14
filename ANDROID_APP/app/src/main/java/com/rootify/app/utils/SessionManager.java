package com.rootify.app.utils;

import android.content.Context;
import android.content.SharedPreferences;
import android.os.Build;
import com.rootify.app.BuildConfig;

public class SessionManager {
    private static final String PREF_NAME = "rootify_prefs";
    private static final String KEY_TOKEN = "jwt_token";
    private static final String KEY_USER_ID = "user_id";
    private static final String KEY_NAME = "full_name";
    private static final String KEY_EMAIL = "email";
    private static final String KEY_PHONE = "phone";
    private static final String KEY_ROLE = "role";
    private static final String KEY_VERIF_STATUS = "verification_status";
    private static final String KEY_API_BASE = "api_base_url";
    private static final String KEY_CUSTOM_API_BASE = "custom_api_base_url";

    private final SharedPreferences prefs;

    public SessionManager(Context context) {
        this.prefs = context.getApplicationContext().getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE);
    }

    public void saveSession(String token, long userId, String name, String email, String phone, String role, String verifStatus) {
        prefs.edit()
                .putString(KEY_TOKEN, token)
                .putLong(KEY_USER_ID, userId)
                .putString(KEY_NAME, name)
                .putString(KEY_EMAIL, email)
                .putString(KEY_PHONE, phone)
                .putString(KEY_ROLE, role)
                .putString(KEY_VERIF_STATUS, verifStatus != null ? verifStatus : "")
                .apply();
    }

    public void clearSession() {
        String apiBase = getApiBaseUrl();
        String customBase = getCustomApiBaseUrl();
        prefs.edit()
                .clear()
                .putString(KEY_API_BASE, apiBase)
                .putString(KEY_CUSTOM_API_BASE, customBase)
                .apply();
    }

    public boolean isLoggedIn() {
        String token = getToken();
        return token != null && !token.isEmpty();
    }

    public String getToken() { return prefs.getString(KEY_TOKEN, ""); }
    public long getUserId() { return prefs.getLong(KEY_USER_ID, 0); }
    public String getFullName() { return prefs.getString(KEY_NAME, "User"); }
    public String getEmail() { return prefs.getString(KEY_EMAIL, ""); }
    public String getPhone() { return prefs.getString(KEY_PHONE, ""); }
    public String getRole() { return prefs.getString(KEY_ROLE, "patient"); }
    public String getVerificationStatus() { return prefs.getString(KEY_VERIF_STATUS, "pending"); }

    public void setApiBaseUrl(String url) {
        if (url == null || url.trim().isEmpty()) return;
        String clean = BackendResolver.normalizeBaseUrl(url);
        prefs.edit().putString(KEY_API_BASE, clean).apply();
    }

    private static boolean isStaleUrl(String url) {
        return url == null || url.trim().isEmpty()
                || url.contains("REPLACE_WITH_YOUR_PC_IP")
                || url.contains("trycloudflare.com");
    }

    public String getCustomApiBaseUrl() {
        String custom = prefs.getString(KEY_CUSTOM_API_BASE, "");
        return isStaleUrl(custom) ? "" : custom;
    }

    public void setCustomApiBaseUrl(String url) {
        if (url == null || url.trim().isEmpty()) {
            prefs.edit().remove(KEY_CUSTOM_API_BASE).apply();
            return;
        }
        String clean = BackendResolver.normalizeBaseUrl(url);
        prefs.edit()
                .putString(KEY_CUSTOM_API_BASE, clean)
                .putString(KEY_API_BASE, clean)
                .apply();
    }

    public void clearCustomApiBaseUrl() {
        prefs.edit().remove(KEY_CUSTOM_API_BASE).apply();
    }

    public String getApiBaseUrl() {
        String custom = getCustomApiBaseUrl();
        if (!isStaleUrl(custom)) {
            return custom;
        }
        if (BuildConfig.DEFAULT_LIVE_API_URL != null && !BuildConfig.DEFAULT_LIVE_API_URL.isEmpty()) {
            return BackendResolver.normalizeBaseUrl(BuildConfig.DEFAULT_LIVE_API_URL);
        }
        String saved = prefs.getString(KEY_API_BASE, "");
        if (!isStaleUrl(saved)) {
            return saved;
        }
        if (BuildConfig.DEFAULT_LAN_API_URL != null && !BuildConfig.DEFAULT_LAN_API_URL.isEmpty()) {
            return BackendResolver.normalizeBaseUrl(BuildConfig.DEFAULT_LAN_API_URL);
        }
        return isEmulator()
                ? BuildConfig.DEFAULT_API_BASE_URL
                : "http://127.0.0.1/ROOTIFY/BACKEND/api/";
    }

    public static boolean isEmulator() {
        return Build.FINGERPRINT.startsWith("generic")
                || Build.FINGERPRINT.startsWith("unknown")
                || Build.MODEL.contains("google_sdk")
                || Build.MODEL.contains("Emulator")
                || Build.MODEL.contains("Android SDK built for x86")
                || Build.MANUFACTURER.contains("Genymotion")
                || (Build.BRAND.startsWith("generic") && Build.DEVICE.startsWith("generic"))
                || "google_sdk".equals(Build.PRODUCT);
    }
}
