package com.rootify.app.activities;

import android.content.Intent;
import android.os.Bundle;
import android.widget.ImageView;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import com.bumptech.glide.Glide;
import com.rootify.app.R;
import com.rootify.app.api.ApiClient;
import com.rootify.app.models.ApiResponse;
import com.rootify.app.models.RootifyModels.*;
import com.rootify.app.utils.BackendResolver;
import com.rootify.app.utils.ErrorUtils;
import com.rootify.app.utils.SessionManager;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class PatientDashboardActivity extends AppCompatActivity {

    private SwipeRefreshLayout swipe;
    private TextView tvWelcome, tvSub, tvRiskTier, tvRiskScore, tvCompliance, tvStreak, tvReminder, tvPhotoMeta, tvUpcoming;
    private ImageView ivLatestPhoto;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_patient_dashboard);

        swipe = findViewById(R.id.swipePatientDash);
        tvWelcome = findViewById(R.id.tvWelcomeMsg);
        tvSub = findViewById(R.id.tvPatProfileSub);
        tvRiskTier = findViewById(R.id.tvRiskTier);
        tvRiskScore = findViewById(R.id.tvRiskScore);
        tvCompliance = findViewById(R.id.tvCompliancePct);
        tvStreak = findViewById(R.id.tvStreakCount);
        tvReminder = findViewById(R.id.tvDailyReminder);
        tvPhotoMeta = findViewById(R.id.tvLatestPhotoMeta);
        tvUpcoming = findViewById(R.id.tvUpcomingApptsSummary);
        ivLatestPhoto = findViewById(R.id.ivLatestHairPhoto);

        swipe.setOnRefreshListener(this::loadDashboard);

        findViewById(R.id.btnNavDiagnostic).setOnClickListener(v ->
                startActivity(new Intent(this, DiagnosticQuizActivity.class)));
        findViewById(R.id.btnNavGallery).setOnClickListener(v ->
                startActivity(new Intent(this, ClinicalGalleryActivity.class)));
        findViewById(R.id.btnNavAppointments).setOnClickListener(v ->
                startActivity(new Intent(this, AppointmentMarketplaceActivity.class)));
        findViewById(R.id.btnNavSerum).setOnClickListener(v ->
                startActivity(new Intent(this, SerumCalendarActivity.class)));
        findViewById(R.id.btnNavProfile).setOnClickListener(v ->
                startActivity(new Intent(this, ProfileActivity.class)));

        loadDashboard();
    }

    @Override
    protected void onResume() {
        super.onResume();
        loadDashboard();
    }

    private void loadDashboard() {
        swipe.setRefreshing(true);
        ApiClient.getService(this).getPatientDashboard().enqueue(new Callback<ApiResponse<PatientDashboardData>>() {
            @Override
            public void onResponse(Call<ApiResponse<PatientDashboardData>> call, Response<ApiResponse<PatientDashboardData>> response) {
                swipe.setRefreshing(false);
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    bindDashboard(response.body().data);
                } else if (response.code() == 401) {
                    new SessionManager(PatientDashboardActivity.this).clearSession();
                    startActivity(new Intent(PatientDashboardActivity.this, LoginActivity.class));
                    finish();
                } else {
                    Toast.makeText(PatientDashboardActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_SHORT).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<PatientDashboardData>> call, Throwable t) {
                swipe.setRefreshing(false);
                Toast.makeText(PatientDashboardActivity.this, "Connection error: " + t.getMessage(), Toast.LENGTH_SHORT).show();
            }
        });
    }

    private void bindDashboard(PatientDashboardData d) {
        tvWelcome.setText(d.welcomeMessage != null ? d.welcomeMessage : "Welcome!");
        if (d.patient != null) {
            tvSub.setText(d.patient.email + " • " + d.patient.phone);
        }
        if (d.latestAssessment != null) {
            tvRiskTier.setText(d.latestAssessment.riskTier + " Risk");
            tvRiskScore.setText("Score: " + d.latestAssessment.totalScore + "/" + d.latestAssessment.maxScore);
        } else {
            tvRiskTier.setText("Not Assessed");
            tvRiskScore.setText("Take the 13-question quiz");
        }

        if (d.treatmentCompliance != null) {
            tvCompliance.setText(d.treatmentCompliance.compliancePercentage + "%");
            tvStreak.setText("Streak: " + d.treatmentCompliance.dailyStreak + " days");
        }

        if (d.dailyReminders != null && !d.dailyReminders.isEmpty()) {
            tvReminder.setText(d.dailyReminders.size() + " pending today: " + d.dailyReminders.get(0).treatmentName);
        } else {
            tvReminder.setText("All scheduled treatments logged today!");
        }

        if (d.latestImage != null && d.latestImage.imageUrl != null) {
            Glide.with(this).load(BackendResolver.resolveMediaUrl(this, d.latestImage.imageUrl)).centerCrop().into(ivLatestPhoto);
            tvPhotoMeta.setText(d.latestImage.angle + " View • " + d.latestImage.captureDate);
        } else {
            tvPhotoMeta.setText("No clinical photos uploaded yet");
        }

        if (d.upcomingAppointments != null && !d.upcomingAppointments.isEmpty()) {
            StringBuilder sb = new StringBuilder();
            for (AppointmentDto a : d.upcomingAppointments) {
                sb.append("• ").append(a.doctorName)
                  .append(" (").append(a.appointmentDate).append(" ")
                  .append(a.startTime != null && a.startTime.length() >= 5 ? a.startTime.substring(0, 5) : "")
                  .append(") [").append(a.status).append("]\n");
            }
            tvUpcoming.setText(sb.toString().trim());
        } else {
            tvUpcoming.setText("No upcoming appointments booked.");
        }
    }
}
