package com.rootify.app.activities;

import android.os.Bundle;
import android.widget.EditText;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.rootify.app.R;
import com.rootify.app.adapters.SlotAdapter;
import com.rootify.app.api.ApiClient;
import com.rootify.app.models.ApiResponse;
import com.rootify.app.models.RootifyModels.*;
import com.rootify.app.utils.ErrorUtils;

import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Calendar;
import java.util.HashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class DoctorSlotsActivity extends AppCompatActivity {

    private EditText etDate, etStart, etEnd, etNotes;
    private RecyclerView rvSlots;
    private final List<SlotDto> slotList = new ArrayList<>();
    private SlotAdapter adapter;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_doctor_slots);

        etDate = findViewById(R.id.etSlotDate);
        etStart = findViewById(R.id.etSlotStart);
        etEnd = findViewById(R.id.etSlotEnd);
        etNotes = findViewById(R.id.etSlotNotes);
        rvSlots = findViewById(R.id.rvDoctorSlots);

        Calendar cal = Calendar.getInstance();
        cal.add(Calendar.DAY_OF_YEAR, 1);
        etDate.setText(new SimpleDateFormat("yyyy-MM-dd", Locale.US).format(cal.getTime()));
        etStart.setText("10:00");
        etEnd.setText("10:30");

        rvSlots.setLayoutManager(new LinearLayoutManager(this));
        adapter = new SlotAdapter(slotList, "Edit / Del", true, this::showSlotOptions);
        rvSlots.setAdapter(adapter);

        findViewById(R.id.btnPublishSlot).setOnClickListener(v -> publishSlot());
        loadSlots();
    }

    private void loadSlots() {
        ApiClient.getService(this).getDoctorSlots().enqueue(new Callback<ApiResponse<SlotsData>>() {
            @Override
            public void onResponse(Call<ApiResponse<SlotsData>> call, Response<ApiResponse<SlotsData>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    slotList.clear();
                    if (response.body().data.slots != null) slotList.addAll(response.body().data.slots);
                    adapter.notifyDataSetChanged();
                } else {
                    Toast.makeText(DoctorSlotsActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_LONG).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<SlotsData>> call, Throwable t) { }
        });
    }

    private void publishSlot() {
        Map<String, Object> body = new HashMap<>();
        body.put("slot_date", etDate.getText().toString().trim());
        body.put("start_time", etStart.getText().toString().trim());
        body.put("end_time", etEnd.getText().toString().trim());
        body.put("slot_notes", etNotes.getText().toString().trim());

        ApiClient.getService(this).createDoctorSlot(body).enqueue(new Callback<ApiResponse<Object>>() {
            @Override
            public void onResponse(Call<ApiResponse<Object>> call, Response<ApiResponse<Object>> response) {
                if (response.isSuccessful()) {
                    Toast.makeText(DoctorSlotsActivity.this, "Slot published!", Toast.LENGTH_SHORT).show();
                    loadSlots();
                } else {
                    Toast.makeText(DoctorSlotsActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_LONG).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<Object>> call, Throwable t) { }
        });
    }

    private void showSlotOptions(SlotDto slot) {
        String[] opts = {"Edit Slot", "Delete Slot"};
        new android.app.AlertDialog.Builder(this)
                .setTitle("Manage Slot (" + slot.slotDate + ")")
                .setItems(opts, (d, which) -> {
                    if (which == 0) showEditSlotDialog(slot);
                    else deleteSlot(slot);
                })
                .show();
    }

    private void showEditSlotDialog(SlotDto slot) {
        android.widget.LinearLayout layout = new android.widget.LinearLayout(this);
        layout.setOrientation(android.widget.LinearLayout.VERTICAL);
        layout.setPadding(40, 20, 40, 10);

        EditText eDate = new EditText(this);
        eDate.setText(slot.slotDate);
        EditText eStart = new EditText(this);
        eStart.setText(slot.startTime != null && slot.startTime.length() >= 5 ? slot.startTime.substring(0, 5) : "10:00");
        EditText eEnd = new EditText(this);
        eEnd.setText(slot.endTime != null && slot.endTime.length() >= 5 ? slot.endTime.substring(0, 5) : "10:30");
        EditText eNotes = new EditText(this);
        eNotes.setText(slot.slotNotes != null ? slot.slotNotes : "");

        layout.addView(eDate);
        layout.addView(eStart);
        layout.addView(eEnd);
        layout.addView(eNotes);

        new android.app.AlertDialog.Builder(this)
                .setTitle("Edit Unbooked Slot")
                .setView(layout)
                .setPositiveButton("Update", (d, w) -> {
                    Map<String, Object> body = new HashMap<>();
                    body.put("slot_id", slot.id);
                    body.put("slot_date", eDate.getText().toString().trim());
                    body.put("start_time", eStart.getText().toString().trim());
                    body.put("end_time", eEnd.getText().toString().trim());
                    body.put("slot_notes", eNotes.getText().toString().trim());
                    ApiClient.getService(this).updateDoctorSlot(body).enqueue(new Callback<ApiResponse<Object>>() {
                        @Override
                        public void onResponse(Call<ApiResponse<Object>> call, Response<ApiResponse<Object>> response) {
                            if (response.isSuccessful()) {
                                Toast.makeText(DoctorSlotsActivity.this, "Slot updated!", Toast.LENGTH_SHORT).show();
                                loadSlots();
                            } else {
                                Toast.makeText(DoctorSlotsActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_LONG).show();
                            }
                        }

                        @Override
                        public void onFailure(Call<ApiResponse<Object>> call, Throwable t) { }
                    });
                })
                .setNegativeButton("Cancel", null)
                .show();
    }

    private void deleteSlot(SlotDto slot) {
        ApiClient.getService(this).deleteDoctorSlot(slot.id).enqueue(new Callback<ApiResponse<Object>>() {
            @Override
            public void onResponse(Call<ApiResponse<Object>> call, Response<ApiResponse<Object>> response) {
                if (response.isSuccessful()) {
                    Toast.makeText(DoctorSlotsActivity.this, "Slot deleted", Toast.LENGTH_SHORT).show();
                    loadSlots();
                } else {
                    Toast.makeText(DoctorSlotsActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_SHORT).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<Object>> call, Throwable t) { }
        });
    }
}
