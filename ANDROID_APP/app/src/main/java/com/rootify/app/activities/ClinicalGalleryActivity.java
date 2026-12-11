package com.rootify.app.activities;

import android.Manifest;
import android.content.pm.PackageManager;
import android.net.Uri;
import android.os.Bundle;
import android.widget.ArrayAdapter;
import android.widget.Spinner;
import android.widget.TextView;
import android.widget.Toast;

import androidx.activity.result.ActivityResultLauncher;
import androidx.activity.result.contract.ActivityResultContracts;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.content.ContextCompat;
import androidx.core.content.FileProvider;
import androidx.recyclerview.widget.GridLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.google.android.material.textfield.TextInputEditText;
import com.rootify.app.R;
import com.rootify.app.adapters.ClinicalImageAdapter;
import com.rootify.app.api.ApiClient;
import com.rootify.app.models.ApiResponse;
import com.rootify.app.models.RootifyModels.*;
import com.rootify.app.utils.ErrorUtils;
import com.rootify.app.utils.FileUtils;

import java.io.File;
import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Date;
import java.util.HashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;

import okhttp3.MultipartBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class ClinicalGalleryActivity extends AppCompatActivity {

    private Spinner spAngle, spFilterAngle;
    private TextInputEditText etNotes;
    private TextView tvCount, tvProgressSummary;
    private RecyclerView rvImages;
    private final List<ClinicalImageDto> imageList = new ArrayList<>();
    private ClinicalImageAdapter adapter;
    private Uri pendingCameraUri;

    private final ActivityResultLauncher<Uri> cameraLauncher = registerForActivityResult(
            new ActivityResultContracts.TakePicture(),
            success -> {
                if (success && pendingCameraUri != null) {
                    uploadUri(pendingCameraUri);
                }
            });

    private final ActivityResultLauncher<String> galleryLauncher = registerForActivityResult(
            new ActivityResultContracts.GetContent(),
            uri -> {
                if (uri != null) {
                    uploadUri(uri);
                }
            });

    private final ActivityResultLauncher<String> cameraPermLauncher = registerForActivityResult(
            new ActivityResultContracts.RequestPermission(),
            granted -> {
                if (granted) launchCamera();
                else Toast.makeText(this, "Camera permission required", Toast.LENGTH_SHORT).show();
            });

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_clinical_gallery);

        spAngle = findViewById(R.id.spClinicalAngle);
        spFilterAngle = findViewById(R.id.spFilterAngle);
        etNotes = findViewById(R.id.etGalleryNotes);
        tvCount = findViewById(R.id.tvGalleryCount);
        tvProgressSummary = findViewById(R.id.tvGalleryProgressSummary);
        rvImages = findViewById(R.id.rvClinicalImages);

        String[] angles = {"Frontal", "Left Lateral", "Right Lateral", "Vertex"};
        spAngle.setAdapter(new ArrayAdapter<>(this, android.R.layout.simple_spinner_dropdown_item, angles));

        String[] filters = {"All Angles", "Frontal", "Left Lateral", "Right Lateral", "Vertex"};
        spFilterAngle.setAdapter(new ArrayAdapter<>(this, android.R.layout.simple_spinner_dropdown_item, filters));
        spFilterAngle.setOnItemSelectedListener(new android.widget.AdapterView.OnItemSelectedListener() {
            @Override
            public void onItemSelected(android.widget.AdapterView<?> parent, android.view.View view, int pos, long id) {
                loadImages();
            }

            @Override
            public void onNothingSelected(android.widget.AdapterView<?> parent) { }
        });

        rvImages.setLayoutManager(new GridLayoutManager(this, 2));
        adapter = new ClinicalImageAdapter(imageList, this::deleteImage);
        rvImages.setAdapter(adapter);

        findViewById(R.id.btnCaptureCamera).setOnClickListener(v -> {
            if (ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED) {
                launchCamera();
            } else {
                cameraPermLauncher.launch(Manifest.permission.CAMERA);
            }
        });

        findViewById(R.id.btnPickGallery).setOnClickListener(v -> galleryLauncher.launch("image/*"));

        loadImages();
    }

    private void launchCamera() {
        try {
            File tmp = FileUtils.createTempImageFile(this, "scalp_");
            pendingCameraUri = FileProvider.getUriForFile(this, getPackageName() + ".fileprovider", tmp);
            cameraLauncher.launch(pendingCameraUri);
        } catch (Exception e) {
            Toast.makeText(this, "Camera error: " + e.getMessage(), Toast.LENGTH_SHORT).show();
        }
    }

    private void uploadUri(Uri uri) {
        try {
            MultipartBody.Part part = FileUtils.prepareImagePart(this, "image", uri);
            String angle = spAngle.getSelectedItem().toString();
            String today = new SimpleDateFormat("yyyy-MM-dd", Locale.US).format(new Date());
            String notes = etNotes.getText() != null ? etNotes.getText().toString().trim() : "";

            Toast.makeText(this, "Uploading " + angle + " photo...", Toast.LENGTH_SHORT).show();
            ApiClient.getService(this).uploadClinicalImage(
                    part,
                    FileUtils.textPart(angle),
                    FileUtils.textPart(today),
                    FileUtils.textPart(notes)
            ).enqueue(new Callback<ApiResponse<UploadImageData>>() {
                @Override
                public void onResponse(Call<ApiResponse<UploadImageData>> call, Response<ApiResponse<UploadImageData>> response) {
                    if (response.isSuccessful() && response.body() != null && response.body().success) {
                        Toast.makeText(ClinicalGalleryActivity.this, "Uploaded!", Toast.LENGTH_SHORT).show();
                        etNotes.setText("");
                        loadImages();
                    } else {
                        Toast.makeText(ClinicalGalleryActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_LONG).show();
                    }
                }

                @Override
                public void onFailure(Call<ApiResponse<UploadImageData>> call, Throwable t) {
                    Toast.makeText(ClinicalGalleryActivity.this, "Upload error: " + t.getMessage(), Toast.LENGTH_SHORT).show();
                }
            });
        } catch (Exception e) {
            Toast.makeText(this, "File error: " + e.getMessage(), Toast.LENGTH_SHORT).show();
        }
    }

    private void loadImages() {
        String selected = spFilterAngle != null && spFilterAngle.getSelectedItem() != null
                ? spFilterAngle.getSelectedItem().toString() : "All Angles";
        String queryAngle = "All Angles".equals(selected) ? "" : selected;
        ApiClient.getService(this).getClinicalImages(queryAngle).enqueue(new Callback<ApiResponse<GalleryData>>() {
            @Override
            public void onResponse(Call<ApiResponse<GalleryData>> call, Response<ApiResponse<GalleryData>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    imageList.clear();
                    if (response.body().data.images != null) {
                        imageList.addAll(response.body().data.images);
                    }
                    tvCount.setText("Clinical Photos (" + imageList.size() + ")");
                    if (!imageList.isEmpty()) {
                        ClinicalImageDto latest = imageList.get(0);
                        ClinicalImageDto oldest = imageList.get(imageList.size() - 1);
                        tvProgressSummary.setText("Progress Timeline: Earliest " + oldest.captureDate
                                + " (" + oldest.angle + ") -> Latest " + latest.captureDate + " (" + latest.angle + ")");
                    } else {
                        tvProgressSummary.setText("No clinical images uploaded yet for this filter.");
                    }
                    adapter.notifyDataSetChanged();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<GalleryData>> call, Throwable t) { }
        });
    }

    private void deleteImage(ClinicalImageDto img) {
        Map<String, Object> body = new HashMap<>();
        body.put("image_id", img.id);
        ApiClient.getService(this).deleteClinicalImage(body).enqueue(new Callback<ApiResponse<Object>>() {
            @Override
            public void onResponse(Call<ApiResponse<Object>> call, Response<ApiResponse<Object>> response) {
                if (response.isSuccessful()) {
                    Toast.makeText(ClinicalGalleryActivity.this, "Deleted", Toast.LENGTH_SHORT).show();
                    loadImages();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<Object>> call, Throwable t) { }
        });
    }
}
