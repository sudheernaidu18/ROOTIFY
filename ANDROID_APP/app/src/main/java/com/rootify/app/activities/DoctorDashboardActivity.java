package com.rootify.app.activities;

import android.content.Intent;
import android.os.Bundle;
import android.view.View;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import com.rootify.app.R;
import com.rootify.app.adapters.AppointmentAdapter;
import com.rootify.app.api.ApiClient;
import com.rootify.app.models.ApiResponse;
import com.rootify.app.models.RootifyModels.*;
import com.rootify.app.utils.ErrorUtils;
import com.rootify.app.utils.SessionManager;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class DoctorDashboardActivity extends AppCompatActivity {

    private SwipeRefreshLayout swipe;
    private TextView tvTitle, tvVerifAlert, tvMetrics;
    private RecyclerView rvPending;
    private final List<AppointmentDto> pendingList = new ArrayList<>();
    private AppointmentAdapter pendingAdapter;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_doctor_dashboard);

        swipe = findViewById(R.id.swipeDoctorDash);
        tvTitle = findViewById(R.id.tvDocDashTitle);
        tvVerifAlert = findViewById(R.id.tvDocVerifAlert);
        tvMetrics = findViewById(R.id.tvDocMetricsSummary);
        rvPending = findViewById(R.id.rvDocPendingRequests);

        rvPending.setLayoutManager(new LinearLayoutManager(this));
        pendingAdapter = new AppointmentAdapter(pendingList, true, this::handleAppointmentAction);
        rvPending.setAdapter(pendingAdapter);

        swipe.setOnRefreshListener(this::loadDoctorDashboard);
        findViewById(R.id.btnDocPatients).setOnClickListener(v ->
                startActivity(new Intent(this, DoctorPatientsActivity.class)));
        findViewById(R.id.btnDocSlots).setOnClickListener(v ->
                startActivity(new Intent(this, DoctorSlotsActivity.class)));
        findViewById(R.id.btnDocProfile).setOnClickListener(v ->
                startActivity(new Intent(this, ProfileActivity.class)));

        loadDoctorDashboard();
    }

    private void loadDoctorDashboard() {
        swipe.setRefreshing(true);
        ApiClient.getService(this).getDoctorDashboard().enqueue(new Callback<ApiResponse<DoctorDashboardData>>() {
            @Override
            public void onResponse(Call<ApiResponse<DoctorDashboardData>> call, Response<ApiResponse<DoctorDashboardData>> response) {
                swipe.setRefreshing(false);
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    DoctorDashboardData d = response.body().data;
                    if (d.doctor != null) {
                        tvTitle.setText(d.doctor.fullName);
                    }
                    if (d.restricted) {
                        tvVerifAlert.setVisibility(View.VISIBLE);
                        tvMetrics.setText("Verification Status: " + d.verificationStatus);
                        pendingList.clear();
                        pendingAdapter.notifyDataSetChanged();
                        return;
                    }
                    tvVerifAlert.setVisibility(View.GONE);
                    if (d.metrics != null) {
                        DoctorMetricsDto m = d.metrics;
                        tvMetrics.setText(
                                "Assigned Patients: " + m.authorizedPatients + " (Platform: " + m.totalPatients + ")\n"
                                + "Pending Requests: " + m.pendingRequests + "\n"
                                + "Today's Appointments: " + m.todaysAppointments + "\n"
                                + "Upcoming: " + m.upcomingAppointments + " • Completed: " + m.completedConsultations
                        );
                    }
                    pendingList.clear();
                    if (d.pendingRequestsList != null) pendingList.addAll(d.pendingRequestsList);
                    pendingAdapter.notifyDataSetChanged();
                } else if (response.code() == 401) {
                    new SessionManager(DoctorDashboardActivity.this).clearSession();
                    startActivity(new Intent(DoctorDashboardActivity.this, LoginActivity.class));
                    finish();
                } else {
                    Toast.makeText(DoctorDashboardActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_SHORT).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<DoctorDashboardData>> call, Throwable t) {
                swipe.setRefreshing(false);
                Toast.makeText(DoctorDashboardActivity.this, "Error: " + t.getMessage(), Toast.LENGTH_SHORT).show();
            }
        });
    }

    private void handleAppointmentAction(AppointmentDto appt, String status) {
        Map<String, Object> body = new HashMap<>();
        body.put("appointment_id", appt.id);
        body.put("status", status);
        ApiClient.getService(this).manageDoctorAppointment(body).enqueue(new Callback<ApiResponse<Object>>() {
            @Override
            public void onResponse(Call<ApiResponse<Object>> call, Response<ApiResponse<Object>> response) {
                if (response.isSuccessful()) {
                    Toast.makeText(DoctorDashboardActivity.this, "Updated to " + status, Toast.LENGTH_SHORT).show();
                    loadDoctorDashboard();
                } else {
                    Toast.makeText(DoctorDashboardActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_SHORT).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<Object>> call, Throwable t) { }
        });
    }
}
