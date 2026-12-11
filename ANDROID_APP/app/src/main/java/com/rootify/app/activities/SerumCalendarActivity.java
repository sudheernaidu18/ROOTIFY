package com.rootify.app.activities;

import android.app.AlertDialog;
import android.os.Bundle;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.GridLayoutManager;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.rootify.app.R;
import com.rootify.app.adapters.CalendarDayAdapter;
import com.rootify.app.adapters.TreatmentAdapter;
import com.rootify.app.api.ApiClient;
import com.rootify.app.models.ApiResponse;
import com.rootify.app.models.RootifyModels.*;
import com.rootify.app.utils.ErrorUtils;

import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Date;
import java.util.HashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class SerumCalendarActivity extends AppCompatActivity {

    private TextView tvCompliance, tvFormula, tvStreak, tvMonthTitle;
    private RecyclerView rvTreatments, rvDays;
    private final List<TreatmentDto> treatmentList = new ArrayList<>();
    private final List<CalendarDayDto> dayList = new ArrayList<>();
    private TreatmentAdapter treatmentAdapter;
    private CalendarDayAdapter calendarAdapter;
    private String currentMonth;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_serum_calendar);

        tvCompliance = findViewById(R.id.tvSerumCompliance);
        tvFormula = findViewById(R.id.tvSerumFormula);
        tvStreak = findViewById(R.id.tvSerumStreak);
        tvMonthTitle = findViewById(R.id.tvCalendarMonthTitle);
        rvTreatments = findViewById(R.id.rvTreatments);
        rvDays = findViewById(R.id.rvCalendarDays);

        currentMonth = new SimpleDateFormat("yyyy-MM", Locale.US).format(new Date());
        tvMonthTitle.setText("Monthly Calendar (" + currentMonth + ")");

        rvTreatments.setLayoutManager(new LinearLayoutManager(this));
        treatmentAdapter = new TreatmentAdapter(treatmentList, this::markDoneToday);
        rvTreatments.setAdapter(treatmentAdapter);

        rvDays.setLayoutManager(new GridLayoutManager(this, 7));
        calendarAdapter = new CalendarDayAdapter(dayList);
        rvDays.setAdapter(calendarAdapter);

        findViewById(R.id.btnAddTreatment).setOnClickListener(v -> showAddTreatmentDialog());
        loadCalendar();
    }

    private void loadCalendar() {
        ApiClient.getService(this).getTreatmentCalendar(currentMonth).enqueue(new Callback<ApiResponse<CalendarData>>() {
            @Override
            public void onResponse(Call<ApiResponse<CalendarData>> call, Response<ApiResponse<CalendarData>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    CalendarData d = response.body().data;
                    tvCompliance.setText(d.compliancePercentage + "%");
                    tvFormula.setText(d.completedDays + "/" + d.scheduledDays + " days");
                    tvStreak.setText(d.dailyStreak + " Days");

                    treatmentList.clear();
                    if (d.treatments != null) treatmentList.addAll(d.treatments);
                    treatmentAdapter.notifyDataSetChanged();

                    dayList.clear();
                    if (d.calendarDays != null) dayList.addAll(d.calendarDays);
                    calendarAdapter.notifyDataSetChanged();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<CalendarData>> call, Throwable t) { }
        });
    }

    private void markDoneToday(TreatmentDto t) {
        String today = new SimpleDateFormat("yyyy-MM-dd", Locale.US).format(new Date());
        Map<String, Object> body = new HashMap<>();
        body.put("treatment_id", t.id);
        body.put("log_date", today);
        body.put("status", "completed");

        ApiClient.getService(this).markTreatmentCompleted(body).enqueue(new Callback<ApiResponse<Object>>() {
            @Override
            public void onResponse(Call<ApiResponse<Object>> call, Response<ApiResponse<Object>> response) {
                if (response.isSuccessful()) {
                    Toast.makeText(SerumCalendarActivity.this, "Marked completed!", Toast.LENGTH_SHORT).show();
                    loadCalendar();
                } else {
                    Toast.makeText(SerumCalendarActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_SHORT).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<Object>> call, Throwable t) { }
        });
    }

    private void showAddTreatmentDialog() {
        LinearLayout layout = new LinearLayout(this);
        layout.setOrientation(LinearLayout.VERTICAL);
        layout.setPadding(40, 20, 40, 10);

        EditText etName = new EditText(this);
        etName.setHint("Serum / Treatment Name (doctor-advised)");
        EditText etDoc = new EditText(this);
        etDoc.setHint("Advised by Doctor");
        EditText etTime = new EditText(this);
        etTime.setHint("Schedule Time (21:30)");
        etTime.setText("21:30");

        layout.addView(etName);
        layout.addView(etDoc);
        layout.addView(etTime);

        new AlertDialog.Builder(this)
                .setTitle("Add Treatment Schedule")
                .setMessage(R.string.serum_disclaimer)
                .setView(layout)
                .setPositiveButton("Save", (d, w) -> {
                    String today = new SimpleDateFormat("yyyy-MM-dd", Locale.US).format(new Date());
                    Map<String, Object> body = new HashMap<>();
                    body.put("treatment_name", etName.getText().toString().trim());
                    body.put("prescribed_by", etDoc.getText().toString().trim());
                    body.put("schedule_time", etTime.getText().toString().trim());
                    body.put("start_date", today);
                    body.put("frequency_per_day", 1);

                    ApiClient.getService(this).addTreatment(body).enqueue(new Callback<ApiResponse<Object>>() {
                        @Override
                        public void onResponse(Call<ApiResponse<Object>> call, Response<ApiResponse<Object>> response) {
                            if (response.isSuccessful()) {
                                Toast.makeText(SerumCalendarActivity.this, "Treatment added!", Toast.LENGTH_SHORT).show();
                                loadCalendar();
                            } else {
                                Toast.makeText(SerumCalendarActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_LONG).show();
                            }
                        }

                        @Override
                        public void onFailure(Call<ApiResponse<Object>> call, Throwable t) { }
                    });
                })
                .setNegativeButton("Cancel", null)
                .show();
    }
}
