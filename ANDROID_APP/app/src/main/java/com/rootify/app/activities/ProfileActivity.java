package com.rootify.app.activities;

import android.content.Intent;
import android.os.Bundle;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;

import com.google.android.material.textfield.TextInputEditText;
import com.rootify.app.R;
import com.rootify.app.api.ApiClient;
import com.rootify.app.models.ApiResponse;
import com.rootify.app.models.RootifyModels.AssessmentHistoryData;
import com.rootify.app.models.RootifyModels.ProfileData;
import com.rootify.app.models.RootifyModels.UserDto;
import com.rootify.app.utils.ErrorUtils;
import com.rootify.app.utils.SessionManager;

import java.util.HashMap;
import java.util.Map;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class ProfileActivity extends AppCompatActivity {

    private TextView tvRoleBadge, tvEmail, tvHistorySummary;
    private TextInputEditText etName, etPhone, etExtra, etMedical, etCurrPw, etNewPw, etConfirmPw;
    private SessionManager session;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_profile);

        session = new SessionManager(this);
        tvRoleBadge = findViewById(R.id.tvProfRoleBadge);
        tvEmail = findViewById(R.id.tvProfEmail);
        tvHistorySummary = findViewById(R.id.tvProfHistorySummary);
        etName = findViewById(R.id.etProfName);
        etPhone = findViewById(R.id.etProfPhone);
        etExtra = findViewById(R.id.etProfExtra);
        etMedical = findViewById(R.id.etProfMedical);
        etCurrPw = findViewById(R.id.etCurrPw);
        etNewPw = findViewById(R.id.etNewPw);
        etConfirmPw = findViewById(R.id.etConfirmPw);

        tvRoleBadge.setText(session.getRole().toUpperCase());

        findViewById(R.id.btnSaveProfile).setOnClickListener(v -> saveProfile());
        findViewById(R.id.btnChangePassword).setOnClickListener(v -> changePassword());
        findViewById(R.id.btnLogout).setOnClickListener(v -> performLogout());

        loadProfile();
    }

    private void loadProfile() {
        ApiClient.getService(this).getProfile().enqueue(new Callback<ApiResponse<ProfileData>>() {
            @Override
            public void onResponse(Call<ApiResponse<ProfileData>> call, Response<ApiResponse<ProfileData>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    UserDto u = response.body().data.user;
                    tvEmail.setText(u.email);
                    etName.setText(u.fullName);
                    etPhone.setText(u.phone);
                    if (u.profile != null) {
                        boolean isDoc = "doctor".equalsIgnoreCase(u.role);
                        Object val = isDoc ? u.profile.get("clinic_name") : u.profile.get("hair_goals");
                        Object med = isDoc ? u.profile.get("bio") : u.profile.get("medical_history");
                        if (val != null) etExtra.setText(String.valueOf(val));
                        if (med != null) etMedical.setText(String.valueOf(med));
                        if (isDoc) {
                            String st = String.valueOf(u.profile.get("verification_status"));
                            tvHistorySummary.setText("approved".equalsIgnoreCase(st)
                                    ? "Clinician Account: Active"
                                    : "Clinician Account: " + st.toUpperCase());
                        }
                    }
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<ProfileData>> call, Throwable t) { }
        });

        if ("patient".equalsIgnoreCase(session.getRole())) {
            ApiClient.getService(this).getAssessmentHistory().enqueue(new Callback<ApiResponse<AssessmentHistoryData>>() {
                @Override
                public void onResponse(Call<ApiResponse<AssessmentHistoryData>> c, Response<ApiResponse<AssessmentHistoryData>> r) {
                    if (r.isSuccessful() && r.body() != null && r.body().data != null) {
                        tvHistorySummary.setText("Saved Hair Assessments: " + r.body().data.totalCount);
                    }
                }

                @Override
                public void onFailure(Call<ApiResponse<AssessmentHistoryData>> c, Throwable t) { }
            });
        }
    }

    private void saveProfile() {
        Map<String, Object> body = new HashMap<>();
        body.put("full_name", etName.getText() != null ? etName.getText().toString().trim() : "");
        body.put("phone", etPhone.getText() != null ? etPhone.getText().toString().trim() : "");
        String extra = etExtra.getText() != null ? etExtra.getText().toString().trim() : "";
        String med = etMedical.getText() != null ? etMedical.getText().toString().trim() : "";

        if ("doctor".equalsIgnoreCase(session.getRole())) {
            body.put("clinic_name", extra);
            body.put("bio", med);
            ApiClient.getService(this).updateDoctorProfile(body).enqueue(new Callback<ApiResponse<Object>>() {
                @Override
                public void onResponse(Call<ApiResponse<Object>> c, Response<ApiResponse<Object>> r) {
                    Toast.makeText(ProfileActivity.this,
                            r.isSuccessful() ? "Doctor profile saved" : ErrorUtils.parseError(r), Toast.LENGTH_SHORT).show();
                }

                @Override
                public void onFailure(Call<ApiResponse<Object>> c, Throwable t) { }
            });
        } else {
            body.put("hair_goals", extra);
            body.put("medical_history", med);
            ApiClient.getService(this).updatePatientProfile(body).enqueue(new Callback<ApiResponse<Object>>() {
                @Override
                public void onResponse(Call<ApiResponse<Object>> c, Response<ApiResponse<Object>> r) {
                    Toast.makeText(ProfileActivity.this,
                            r.isSuccessful() ? "Patient profile saved" : ErrorUtils.parseError(r), Toast.LENGTH_SHORT).show();
                }

                @Override
                public void onFailure(Call<ApiResponse<Object>> c, Throwable t) { }
            });
        }
    }

    private void changePassword() {
        String curr = etCurrPw.getText() != null ? etCurrPw.getText().toString() : "";
        String next = etNewPw.getText() != null ? etNewPw.getText().toString() : "";
        String conf = etConfirmPw.getText() != null ? etConfirmPw.getText().toString() : "";
        if (curr.isEmpty() || next.length() < 8 || !next.equals(conf)) {
            Toast.makeText(this, "Provide current password and matching 8+ char new password", Toast.LENGTH_SHORT).show();
            return;
        }
        Map<String, Object> body = new HashMap<>();
        body.put("action", "change_password");
        body.put("current_password", curr);
        body.put("new_password", next);
        body.put("confirm_password", conf);

        ApiClient.getService(this).updatePassword(body).enqueue(new Callback<ApiResponse<Object>>() {
            @Override
            public void onResponse(Call<ApiResponse<Object>> call, Response<ApiResponse<Object>> response) {
                if (response.isSuccessful()) {
                    Toast.makeText(ProfileActivity.this, "Password updated!", Toast.LENGTH_SHORT).show();
                    etCurrPw.setText("");
                    etNewPw.setText("");
                    etConfirmPw.setText("");
                } else {
                    Toast.makeText(ProfileActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_LONG).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<Object>> call, Throwable t) { }
        });
    }

    private void performLogout() {
        ApiClient.getService(this).logout().enqueue(new Callback<ApiResponse<Object>>() {
            @Override
            public void onResponse(Call<ApiResponse<Object>> call, Response<ApiResponse<Object>> response) {
                finishLogout();
            }

            @Override
            public void onFailure(Call<ApiResponse<Object>> call, Throwable t) {
                finishLogout();
            }
        });
    }

    private void finishLogout() {
        session.clearSession();
        Intent i = new Intent(this, LoginActivity.class);
        i.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
        startActivity(i);
    }
}
