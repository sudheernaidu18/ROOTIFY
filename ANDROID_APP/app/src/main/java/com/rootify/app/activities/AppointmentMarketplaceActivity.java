package com.rootify.app.activities;

import android.app.AlertDialog;
import android.os.Bundle;
import android.widget.EditText;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.rootify.app.R;
import com.rootify.app.adapters.AppointmentAdapter;
import com.rootify.app.adapters.DoctorAdapter;
import com.rootify.app.adapters.SlotAdapter;
import com.rootify.app.api.ApiClient;
import com.rootify.app.models.ApiResponse;
import com.rootify.app.models.RootifyModels.*;
import com.rootify.app.utils.ErrorUtils;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class AppointmentMarketplaceActivity extends AppCompatActivity {

    private RecyclerView rvMarketplace;
    private final List<DoctorDto> doctors = new ArrayList<>();
    private final List<AppointmentDto> myAppts = new ArrayList<>();

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_appointment_marketplace);

        rvMarketplace = findViewById(R.id.rvMarketplace);
        rvMarketplace.setLayoutManager(new LinearLayoutManager(this));

        findViewById(R.id.btnTabDoctors).setOnClickListener(v -> loadDoctors());
        findViewById(R.id.btnTabMyAppts).setOnClickListener(v -> loadMyAppointments());

        loadDoctors();
    }

    private void loadDoctors() {
        ApiClient.getService(this).getDoctors("").enqueue(new Callback<ApiResponse<DoctorsListData>>() {
            @Override
            public void onResponse(Call<ApiResponse<DoctorsListData>> call, Response<ApiResponse<DoctorsListData>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    doctors.clear();
                    if (response.body().data.doctors != null) doctors.addAll(response.body().data.doctors);
                    rvMarketplace.setAdapter(new DoctorAdapter(doctors, doctor -> showDoctorSlots(doctor)));
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<DoctorsListData>> call, Throwable t) {
                Toast.makeText(AppointmentMarketplaceActivity.this, "Error loading doctors", Toast.LENGTH_SHORT).show();
            }
        });
    }

    private void showDoctorSlots(DoctorDto doctor) {
        ApiClient.getService(this).getAvailableSlots(doctor.id).enqueue(new Callback<ApiResponse<SlotsData>>() {
            @Override
            public void onResponse(Call<ApiResponse<SlotsData>> call, Response<ApiResponse<SlotsData>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    List<SlotDto> slots = response.body().data.slots;
                    if (slots == null || slots.isEmpty()) {
                        Toast.makeText(AppointmentMarketplaceActivity.this, "No open slots for " + doctor.fullName, Toast.LENGTH_SHORT).show();
                        return;
                    }
                    rvMarketplace.setAdapter(new SlotAdapter(slots, "Book", false, slot -> promptBookSlot(slot)));
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<SlotsData>> call, Throwable t) { }
        });
    }

    private void promptBookSlot(SlotDto slot) {
        EditText etReason = new EditText(this);
        etReason.setHint("Reason for consultation");
        new AlertDialog.Builder(this)
                .setTitle("Confirm Slot: " + slot.slotDate)
                .setMessage(slot.doctorName + " (" + slot.startTime + ")")
                .setView(etReason)
                .setPositiveButton("Book Slot", (d, w) -> {
                    Map<String, Object> body = new HashMap<>();
                    body.put("slot_id", slot.id);
                    body.put("reason", etReason.getText().toString().trim());
                    ApiClient.getService(this).bookAppointment(body).enqueue(new Callback<ApiResponse<Object>>() {
                        @Override
                        public void onResponse(Call<ApiResponse<Object>> call, Response<ApiResponse<Object>> response) {
                            if (response.isSuccessful()) {
                                Toast.makeText(AppointmentMarketplaceActivity.this, "Booked! Pending doctor approval.", Toast.LENGTH_LONG).show();
                                loadMyAppointments();
                            } else {
                                Toast.makeText(AppointmentMarketplaceActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_LONG).show();
                            }
                        }

                        @Override
                        public void onFailure(Call<ApiResponse<Object>> call, Throwable t) { }
                    });
                })
                .setNegativeButton("Cancel", null)
                .show();
    }

    private void loadMyAppointments() {
        ApiClient.getService(this).getAppointmentHistory("").enqueue(new Callback<ApiResponse<AppointmentsData>>() {
            @Override
            public void onResponse(Call<ApiResponse<AppointmentsData>> call, Response<ApiResponse<AppointmentsData>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    myAppts.clear();
                    if (response.body().data.appointments != null) myAppts.addAll(response.body().data.appointments);
                    rvMarketplace.setAdapter(new AppointmentAdapter(myAppts, false, (appt, action) -> {
                        Map<String, Object> body = new HashMap<>();
                        body.put("appointment_id", appt.id);
                        body.put("status", action);
                        ApiClient.getService(AppointmentMarketplaceActivity.this).updateAppointment(body)
                                .enqueue(new Callback<ApiResponse<Object>>() {
                                    @Override
                                    public void onResponse(Call<ApiResponse<Object>> c, Response<ApiResponse<Object>> r) {
                                        Toast.makeText(AppointmentMarketplaceActivity.this, "Appointment cancelled", Toast.LENGTH_SHORT).show();
                                        loadMyAppointments();
                                    }

                                    @Override
                                    public void onFailure(Call<ApiResponse<Object>> c, Throwable t) { }
                                });
                    }));
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<AppointmentsData>> call, Throwable t) { }
        });
    }
}
