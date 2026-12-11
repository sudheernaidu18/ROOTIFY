package com.rootify.app.utils;

import org.json.JSONObject;
import retrofit2.Response;

public class ErrorUtils {
    public static String parseError(Response<?> response) {
        try {
            if (response.errorBody() != null) {
                String raw = response.errorBody().string();
                JSONObject obj = new JSONObject(raw);
                if (obj.has("message")) {
                    return obj.getString("message");
                }
            }
        } catch (Exception ignored) { }
        return "Request failed (HTTP " + response.code() + ")";
    }
}
