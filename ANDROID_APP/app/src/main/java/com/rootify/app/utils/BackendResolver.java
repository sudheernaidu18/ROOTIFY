package com.rootify.app.utils;

import android.content.Context;
import android.net.ConnectivityManager;
import android.net.LinkAddress;
import android.net.LinkProperties;
import android.net.Network;
import android.net.NetworkCapabilities;
import android.net.RouteInfo;
import android.net.Uri;
import android.os.Handler;
import android.os.Looper;

import com.rootify.app.BuildConfig;
import com.rootify.app.api.ApiClient;

import java.io.IOException;
import java.net.Inet4Address;
import java.net.InetAddress;
import java.util.ArrayList;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Set;
import java.util.concurrent.Callable;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.Future;
import java.util.concurrent.TimeUnit;

import okhttp3.OkHttpClient;
import okhttp3.Request;
import okhttp3.Response;

/**
 * Resolves the best reachable ROOTIFY backend URL across USB ADB forwarding,
 * local Wi-Fi / Mobile Hotspot, and public HTTPS endpoints without manual setup.
 */
public final class BackendResolver {

    public interface ResolveCallback {
        void onResolved(String workingBaseUrl, String modeLabel);
        void onFailed(String attemptedSummary);
    }

    private static final String DEFAULT_PATH = "ROOTIFY/BACKEND/api/";
    private static final String HOTSPOT_HOST_URL = "http://192.168.137.1/" + DEFAULT_PATH;
    private static final String USB_REVERSE_URL = "http://127.0.0.1/" + DEFAULT_PATH;
    private static final ExecutorService EXECUTOR = Executors.newCachedThreadPool();
    private static final Object RESOLVE_LOCK = new Object();
    private static volatile long lastResolvedTimestampMs = 0L;
    private static volatile String lastResolvedUrl = null;
    private static volatile String lastAttemptSummary = "";

    private BackendResolver() {}

    public static String normalizeBaseUrl(String rawUrl) {
        if (rawUrl == null) return "";
        String clean = rawUrl.trim();
        if (clean.isEmpty()) return "";
        if (!clean.startsWith("http://") && !clean.startsWith("https://")) {
            clean = "http://" + clean;
        }
        Uri parsed = Uri.parse(clean);
        String path = parsed.getPath();
        if (path == null || path.isEmpty() || "/".equals(path)) {
            if (!clean.endsWith("/")) clean += "/";
            clean += DEFAULT_PATH;
        } else if (!clean.endsWith("/")) {
            clean += "/";
        }
        return clean;
    }

    public static String resolveMediaUrl(Context context, String rawUrl) {
        if (rawUrl == null || rawUrl.trim().isEmpty()) return rawUrl;
        String activeBase = new SessionManager(context).getApiBaseUrl();
        int backendIdx = activeBase.indexOf("/BACKEND/");
        int rawBackendIdx = rawUrl.indexOf("/BACKEND/");
        if (backendIdx <= 0 || rawBackendIdx <= 0) {
            return rawUrl;
        }
        boolean usesLoopback = rawUrl.contains("://127.0.0.1")
                || rawUrl.contains("://localhost")
                || rawUrl.contains("://10.0.2.2");
        boolean needsHttpsUpgrade = activeBase.startsWith("https://") && rawUrl.startsWith("http://");
        if (usesLoopback || needsHttpsUpgrade) {
            return activeBase.substring(0, backendIdx) + rawUrl.substring(rawBackendIdx);
        }
        return rawUrl;
    }

    public static String describeMode(String baseUrl) {
        if (baseUrl == null || baseUrl.isEmpty()) return "Not Configured";
        if (baseUrl.contains("up.railway.app")) return "ROOTIFY Cloud";
        if (baseUrl.contains("127.0.0.1")) return "USB Local";
        if (baseUrl.contains("10.0.2.2")) return "Android Emulator";
        if (baseUrl.startsWith("https://")) return "Cloud HTTPS";
        if (baseUrl.contains("192.168.137.1")) return "Laptop Hotspot";
        return "Wi-Fi LAN";
    }

    public static String resolveWorkingBackendSync(Context context, boolean forceRefresh) {
        final Context appCtx = context.getApplicationContext();
        synchronized (RESOLVE_LOCK) {
            long now = System.currentTimeMillis();
            if (!forceRefresh && lastResolvedUrl != null && (now - lastResolvedTimestampMs) < 4000L) {
                return lastResolvedUrl;
            }

            List<String> candidates = buildCandidateList(appCtx);
            OkHttpClient probeClient = new OkHttpClient.Builder()
                    .connectTimeout(2200, TimeUnit.MILLISECONDS)
                    .readTimeout(2200, TimeUnit.MILLISECONDS)
                    .writeTimeout(2200, TimeUnit.MILLISECONDS)
                    .build();

            List<Future<Boolean>> futures = new ArrayList<>(candidates.size());
            for (String candidate : candidates) {
                futures.add(EXECUTOR.submit((Callable<Boolean>) () -> probeHealth(probeClient, candidate)));
            }

            String winner = null;
            for (int i = 0; i < candidates.size(); i++) {
                try {
                    if (Boolean.TRUE.equals(futures.get(i).get(3500, TimeUnit.MILLISECONDS))) {
                        winner = candidates.get(i);
                        break;
                    }
                } catch (Exception ignored) {
                    // Candidate timed out or failed; try next priority URL
                }
            }

            for (Future<Boolean> f : futures) {
                if (!f.isDone()) f.cancel(true);
            }

            if (winner != null) {
                SessionManager session = new SessionManager(appCtx);
                if (!winner.equals(session.getApiBaseUrl())) {
                    session.setApiBaseUrl(winner);
                    ApiClient.resetClient();
                }
                lastResolvedUrl = winner;
                lastResolvedTimestampMs = System.currentTimeMillis();
                return winner;
            }
            lastAttemptSummary = String.join(", ", candidates);
            return null;
        }
    }

    public static void resolveWorkingBackendAsync(Context context, ResolveCallback callback) {
        final Context appCtx = context.getApplicationContext();
        final Handler main = new Handler(Looper.getMainLooper());
        EXECUTOR.execute(() -> {
            String winner = resolveWorkingBackendSync(appCtx, true);
            if (winner != null) {
                final String label = describeMode(winner);
                main.post(() -> callback.onResolved(winner, label));
            } else {
                main.post(() -> callback.onFailed(lastAttemptSummary));
            }
        });
    }

    public static void scanWifiSubnetAsync(Context context, ResolveCallback callback) {
        final Context appCtx = context.getApplicationContext();
        final Handler main = new Handler(Looper.getMainLooper());
        EXECUTOR.execute(() -> {
            String prefix = detectWifiSubnetPrefix(appCtx);
            if (prefix == null) {
                main.post(() -> callback.onFailed("Connect your phone to Wi-Fi or Hotspot first."));
                return;
            }
            OkHttpClient fastClient = new OkHttpClient.Builder()
                    .connectTimeout(500, TimeUnit.MILLISECONDS)
                    .readTimeout(800, TimeUnit.MILLISECONDS)
                    .build();

            ExecutorService pool = Executors.newFixedThreadPool(32);
            List<String> urls = new ArrayList<>(254);
            List<Future<Boolean>> tasks = new ArrayList<>(254);
            for (int host = 1; host <= 254; host++) {
                String url = "http://" + prefix + host + "/" + DEFAULT_PATH;
                urls.add(url);
                tasks.add(pool.submit(() -> probeHealth(fastClient, url)));
            }
            pool.shutdown();

            String found = null;
            for (int i = 0; i < urls.size(); i++) {
                try {
                    if (Boolean.TRUE.equals(tasks.get(i).get(1200, TimeUnit.MILLISECONDS))) {
                        found = urls.get(i);
                        break;
                    }
                } catch (Exception ignored) {}
            }
            pool.shutdownNow();

            if (found != null) {
                new SessionManager(appCtx).setApiBaseUrl(found);
                ApiClient.resetClient();
                final String finalUrl = found;
                main.post(() -> callback.onResolved(finalUrl, describeMode(finalUrl)));
            } else {
                main.post(() -> callback.onFailed("No XAMPP server found on " + prefix + "1-254."));
            }
        });
    }

    private static List<String> buildCandidateList(Context context) {
        SessionManager session = new SessionManager(context);
        Set<String> ordered = new LinkedHashSet<>();

        String custom = session.getCustomApiBaseUrl();
        if (custom != null && !custom.isEmpty()) {
            ordered.add(normalizeBaseUrl(custom));
        }

        // Prefer live cloud URL first so Website & Android always share the same live MySQL database
        if (BuildConfig.DEFAULT_LIVE_API_URL != null && !BuildConfig.DEFAULT_LIVE_API_URL.isEmpty()) {
            ordered.add(normalizeBaseUrl(BuildConfig.DEFAULT_LIVE_API_URL));
        }

        // Fast ~2ms ECONNREFUSED when USB is unplugged; local fallback when offline
        ordered.add(USB_REVERSE_URL);

        boolean wifiOn = isWifiConnected(context);
        if (wifiOn) {
            String gatewayUrl = detectWifiGatewayBaseUrl(context);
            if (gatewayUrl != null) ordered.add(gatewayUrl);
            if (BuildConfig.DEFAULT_LAN_API_URL != null && !BuildConfig.DEFAULT_LAN_API_URL.isEmpty()) {
                ordered.add(normalizeBaseUrl(BuildConfig.DEFAULT_LAN_API_URL));
            }
            ordered.add(HOTSPOT_HOST_URL);
        }

        String saved = session.getApiBaseUrl();
        if (saved != null && !saved.isEmpty() && !saved.contains("REPLACE_WITH_YOUR_PC_IP") && !saved.contains("trycloudflare.com")) {
            ordered.add(normalizeBaseUrl(saved));
        }

        if (SessionManager.isEmulator()) {
            ordered.add(normalizeBaseUrl(BuildConfig.DEFAULT_API_BASE_URL));
        }
        return new ArrayList<>(ordered);
    }

    private static boolean probeHealth(OkHttpClient client, String baseUrl) {
        if (baseUrl == null || baseUrl.isEmpty() || baseUrl.contains("REPLACE_WITH_YOUR_PC_IP")) {
            return false;
        }
        Request req = new Request.Builder()
                .url(baseUrl + "health.php")
                .get()
                .build();
        try (Response resp = client.newCall(req).execute()) {
            if (!resp.isSuccessful() || resp.body() == null) {
                return false;
            }
            String body = resp.body().string();
            return body.contains("\"success\":true") || body.contains("ROOTIFY");
        } catch (IOException ignored) {
            return false;
        }
    }

    private static boolean isWifiConnected(Context context) {
        try {
            ConnectivityManager cm = (ConnectivityManager) context.getSystemService(Context.CONNECTIVITY_SERVICE);
            if (cm == null) return false;
            Network active = cm.getActiveNetwork();
            if (active == null) return false;
            NetworkCapabilities caps = cm.getNetworkCapabilities(active);
            return caps != null && caps.hasTransport(NetworkCapabilities.TRANSPORT_WIFI);
        } catch (Exception ignored) {
            return false;
        }
    }

    private static String detectWifiGatewayBaseUrl(Context context) {
        try {
            ConnectivityManager cm = (ConnectivityManager) context.getSystemService(Context.CONNECTIVITY_SERVICE);
            if (cm == null) return null;
            Network active = cm.getActiveNetwork();
            if (active == null) return null;
            LinkProperties props = cm.getLinkProperties(active);
            if (props == null) return null;
            for (RouteInfo route : props.getRoutes()) {
                InetAddress gw = route.getGateway();
                if (route.isDefaultRoute() && gw instanceof Inet4Address && !gw.isLoopbackAddress()) {
                    String host = gw.getHostAddress();
                    if (host != null && !host.isEmpty()) {
                        return "http://" + host + "/" + DEFAULT_PATH;
                    }
                }
            }
        } catch (Exception ignored) {}
        return null;
    }

    private static String detectWifiSubnetPrefix(Context context) {
        try {
            ConnectivityManager cm = (ConnectivityManager) context.getSystemService(Context.CONNECTIVITY_SERVICE);
            if (cm == null) return null;
            Network active = cm.getActiveNetwork();
            if (active == null) return null;
            LinkProperties props = cm.getLinkProperties(active);
            if (props == null) return null;
            for (LinkAddress la : props.getLinkAddresses()) {
                InetAddress addr = la.getAddress();
                if (addr instanceof Inet4Address && !addr.isLoopbackAddress()) {
                    String ip = addr.getHostAddress();
                    if (ip != null) {
                        int lastDot = ip.lastIndexOf('.');
                        if (lastDot > 0) return ip.substring(0, lastDot + 1);
                    }
                }
            }
        } catch (Exception ignored) {}
        return null;
    }
}
