package com.rootify.app.activities;

import android.content.Intent;
import android.os.Bundle;
import android.widget.EditText;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.rootify.app.R;
import com.rootify.app.adapters.DoctorPatientAdapter;
import com.rootify.app.api.ApiClient;
import com.rootify.app.models.ApiResponse;
import com.rootify.app.models.RootifyModels.*;
import com.rootify.app.utils.ErrorUtils;

import java.util.ArrayList;
import java.util.List;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class DoctorPatientsActivity extends AppCompatActivity {

    private EditText etSearch;
    private RecyclerView rvPatients;
    private final List<PatientSummaryDto> patientList = new ArrayList<>();
    private DoctorPatientAdapter adapter;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_doctor_patients);

        etSearch = findViewById(R.id.etSearchPatient);
        rvPatients = findViewById(R.id.rvDoctorPatients);

        rvPatients.setLayoutManager(new LinearLayoutManager(this));
        adapter = new DoctorPatientAdapter(patientList, p -> {
            Intent i = new Intent(this, DoctorPatientDetailActivity.class);
            i.putExtra("patient_id", p.id);
            startActivity(i);
        });
        rvPatients.setAdapter(adapter);

        findViewById(R.id.btnSearchPatient).setOnClickListener(v -> loadPatients());
        loadPatients();
    }

    private void loadPatients() {
        String query = etSearch.getText() != null ? etSearch.getText().toString().trim() : "";
        ApiClient.getService(this).getDoctorPatients(query).enqueue(new Callback<ApiResponse<DoctorPatientsData>>() {
            @Override
            public void onResponse(Call<ApiResponse<DoctorPatientsData>> call, Response<ApiResponse<DoctorPatientsData>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    patientList.clear();
                    if (response.body().data.patients != null) patientList.addAll(response.body().data.patients);
                    adapter.notifyDataSetChanged();
                } else {
                    Toast.makeText(DoctorPatientsActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_LONG).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<DoctorPatientsData>> call, Throwable t) {
                Toast.makeText(DoctorPatientsActivity.this, "Error loading patients", Toast.LENGTH_SHORT).show();
            }
        });
    }
}
