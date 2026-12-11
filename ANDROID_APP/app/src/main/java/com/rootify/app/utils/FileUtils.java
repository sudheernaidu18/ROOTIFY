package com.rootify.app.utils;

import android.content.ContentResolver;
import android.content.Context;
import android.net.Uri;
import android.webkit.MimeTypeMap;

import java.io.ByteArrayOutputStream;
import java.io.File;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.InputStream;

import okhttp3.MediaType;
import okhttp3.MultipartBody;
import okhttp3.RequestBody;

public class FileUtils {

    public static File createTempImageFile(Context context, String prefix) throws IOException {
        File dir = new File(context.getCacheDir(), "images");
        if (!dir.exists()) {
            dir.mkdirs();
        }
        return File.createTempFile(prefix, ".jpg", dir);
    }

    public static MultipartBody.Part prepareImagePart(Context context, String partName, Uri uri) throws IOException {
        ContentResolver resolver = context.getContentResolver();
        String mimeType = resolver.getType(uri);
        if (mimeType == null || mimeType.isEmpty()) {
            mimeType = "image/jpeg";
        }

        String ext = MimeTypeMap.getSingleton().getExtensionFromMimeType(mimeType);
        if (ext == null || ext.isEmpty()) {
            ext = "jpg";
        }

        byte[] bytes;
        try (InputStream is = resolver.openInputStream(uri)) {
            if (is == null) {
                throw new IOException("Unable to read selected image URI");
            }
            ByteArrayOutputStream buffer = new ByteArrayOutputStream();
            byte[] chunk = new byte[8192];
            int len;
            while ((len = is.read(chunk)) != -1) {
                buffer.write(chunk, 0, len);
            }
            bytes = buffer.toByteArray();
        }

        File tmp = File.createTempFile("upload_", "." + ext, context.getCacheDir());
        try (FileOutputStream fos = new FileOutputStream(tmp)) {
            fos.write(bytes);
        }

        RequestBody body = RequestBody.create(tmp, MediaType.parse(mimeType));
        return MultipartBody.Part.createFormData(partName, tmp.getName(), body);
    }

    public static RequestBody textPart(String value) {
        return RequestBody.create(value != null ? value : "", MediaType.parse("text/plain"));
    }
}
