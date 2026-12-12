package com.rootify.app.api;

import android.content.Context;

import com.rootify.app.utils.BackendResolver;
import com.rootify.app.utils.SessionManager;

import java.io.IOException;
import java.util.concurrent.TimeUnit;

import okhttp3.HttpUrl;
import okhttp3.OkHttpClient;
import okhttp3.Request;
import okhttp3.Response;
import okhttp3.logging.HttpLoggingInterceptor;
import retrofit2.Retrofit;
import retrofit2.converter.gson.GsonConverterFactory;

public class ApiClient {
    private static Retrofit retrofit;
    private static String lastBaseUrl = "";

    public static synchronized RootifyApiService getService(Context context) {
        final Context appCtx = context.getApplicationContext();
        SessionManager session = new SessionManager(appCtx);
        String baseUrl = session.getApiBaseUrl();

        if (retrofit == null || !baseUrl.equals(lastBaseUrl)) {
            HttpLoggingInterceptor logging = new HttpLoggingInterceptor();
            logging.setLevel(HttpLoggingInterceptor.Level.BASIC);

            OkHttpClient client = new OkHttpClient.Builder()
                    .connectTimeout(8, TimeUnit.SECONDS)
                    .readTimeout(30, TimeUnit.SECONDS)
                    .writeTimeout(30, TimeUnit.SECONDS)
                    .addInterceptor(chain -> {
                        Request original = chain.request();
                        Request.Builder builder = original.newBuilder();
                        String token = new SessionManager(appCtx).getToken();
                        if (token != null && !token.isEmpty()) {
                            builder.header("Authorization", "Bearer " + token);
                        }
                        Request request = builder.build();
                        try {
                            return chain.proceed(request);
                        } catch (IOException firstError) {
                            String fallbackBase = BackendResolver.resolveWorkingBackendSync(appCtx, true);
                            String reqUrl = request.url().toString();
                            int markerIdx = reqUrl.indexOf("/BACKEND/api/");
                            if (fallbackBase != null && markerIdx >= 0 && !reqUrl.startsWith(fallbackBase)) {
                                String suffix = reqUrl.substring(markerIdx + "/BACKEND/api/".length());
                                HttpUrl newHttpUrl = HttpUrl.parse(fallbackBase + suffix);
                                if (newHttpUrl != null) {
                                    Request retried = request.newBuilder().url(newHttpUrl).build();
                                    return chain.proceed(retried);
                                }
                            }
                            throw firstError;
                        }
                    })
                    .addInterceptor(logging)
                    .build();

            retrofit = new Retrofit.Builder()
                    .baseUrl(baseUrl)
                    .client(client)
                    .addConverterFactory(GsonConverterFactory.create())
                    .build();
            lastBaseUrl = baseUrl;
        }
        return retrofit.create(RootifyApiService.class);
    }

    public static synchronized void resetClient() {
        retrofit = null;
        lastBaseUrl = "";
    }
}
