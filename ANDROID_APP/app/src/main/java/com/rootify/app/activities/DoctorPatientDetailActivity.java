package com.rootify.app.activities;

import android.os.Bundle;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.GridLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.rootify.app.R;
import com.rootify.app.adapters.ClinicalImageAdapter;
import com.rootify.app.api.ApiClient;
import com.rootify.app.models.ApiResponse;
import com.rootify.app.models.RootifyModels.*;
import com.rootify.app.utils.ErrorUtils;

import java.util.ArrayList;
import java.util.List;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class DoctorPatientDetailActivity extends AppCompatActivity {

    private TextView tvName, tvSummary, tvAssessment;
    private RecyclerView rvImages;
    private final List<ClinicalImageDto> images = new ArrayList<>();
    private ClinicalImageAdapter adapter;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_doctor_patient_detail);

        tvName = findViewById(R.id.tvDetailPatName);
        tvSummary = findViewById(R.id.tvDetailPatSummary);
        tvAssessment = findViewById(R.id.tvDetailAssessment);
        rvImages = findViewById(R.id.rvDetailImages);

        rvImages.setLayoutManager(new GridLayoutManager(this, 2));
        adapter = new ClinicalImageAdapter(images, null);
        rvImages.setAdapter(adapter);

        long patientId = getIntent().getLongExtra("patient_id", 0);
        if (patientId > 0) {
            loadDetails(patientId);
        }
    }

    private void loadDetails(long patientId) {
        ApiClient.getService(this).getPatientDetails(patientId).enqueue(new Callback<ApiResponse<PatientDetailData>>() {
            @Override
            public void onResponse(Call<ApiResponse<PatientDetailData>> call, Response<ApiResponse<PatientDetailData>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    PatientDetailData d = response.body().data;
                    if (d.patient != null) {
                        tvName.setText(d.patient.fullName + " (#" + d.patient.id + ")");
                        tvSummary.setText("Email: " + d.patient.email + "\nPhone: " + d.patient.phone
                                + "\nAge/Gender: " + d.patient.age + " / " + d.patient.gender);
                    }
                    StringBuilder sb = new StringBuilder();
                    if (d.latestAssessment != null) {
                        sb.append("Risk Tier: ").append(d.latestAssessment.riskTier)
                          .append(" (").append(d.latestAssessment.totalScore).append("/").append(d.latestAssessment.maxScore).append(")\n")
                          .append(d.latestAssessment.explanation).append("\n\n");
                    } else {
                        sb.append("No diagnostic quiz submitted yet.\n\n");
                    }
                    if (d.treatmentCompliance != null) {
                        sb.append("Treatment Compliance: ").append(d.treatmentCompliance.compliancePercentage)
                          .append("% • Streak: ").append(d.treatmentCompliance.dailyStreak).append(" days");
                    }
                    tvAssessment.setText(sb.toString());

                    images.clear();
                    if (d.clinicalImages != null) images.addAll(d.clinicalImages);
                    adapter.notifyDataSetChanged();
                } else {
                    Toast.makeText(DoctorPatientDetailActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_LONG).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<PatientDetailData>> call, Throwable t) {
                Toast.makeText(DoctorPatientDetailActivity.this, "Network error", Toast.LENGTH_SHORT).show();
            }
        });
    }
}
