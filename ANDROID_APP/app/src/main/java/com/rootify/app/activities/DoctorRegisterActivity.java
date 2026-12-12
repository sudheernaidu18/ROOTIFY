package com.rootify.app.activities;

import android.content.Intent;
import android.os.Bundle;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;

import com.google.android.material.button.MaterialButton;
import com.google.android.material.textfield.TextInputEditText;
import com.rootify.app.R;
import com.rootify.app.api.ApiClient;
import com.rootify.app.models.ApiResponse;
import com.rootify.app.models.RootifyModels.AuthData;
import com.rootify.app.utils.ErrorUtils;
import com.rootify.app.utils.SessionManager;

import java.util.HashMap;
import java.util.Map;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class DoctorRegisterActivity extends AppCompatActivity {

    private TextInputEditText etName, etEmail, etPhone, etQual, etSpec, etExp, etClinic, etPass, etConfirm;
    private MaterialButton btnSubmit;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_doctor_register);

        etName = findViewById(R.id.etDocName);
        etEmail = findViewById(R.id.etDocEmail);
        etPhone = findViewById(R.id.etDocPhone);
        etQual = findViewById(R.id.etDocQual);
        etSpec = findViewById(R.id.etDocSpec);
        etExp = findViewById(R.id.etDocExp);
        etClinic = findViewById(R.id.etDocClinic);
        etPass = findViewById(R.id.etDocPass);
        etConfirm = findViewById(R.id.etDocConfirm);
        btnSubmit = findViewById(R.id.btnDocRegisterSubmit);

        btnSubmit.setOnClickListener(v -> submitRegistration());
    }

    private void submitRegistration() {
        String name = val(etName), email = val(etEmail), phone = val(etPhone);
        String qual = val(etQual), spec = val(etSpec), expStr = val(etExp), clinic = val(etClinic);
        String pass = val(etPass), confirm = val(etConfirm);

        if (name.isEmpty() || email.isEmpty() || qual.isEmpty() || spec.isEmpty() || clinic.isEmpty() || pass.isEmpty()) {
            Toast.makeText(this, "Fill all required fields", Toast.LENGTH_SHORT).show();
            return;
        }

        int exp = 0;
        try { exp = Integer.parseInt(expStr); } catch (Exception ignored) { }

        btnSubmit.setEnabled(false);
        Map<String, Object> body = new HashMap<>();
        body.put("role", "doctor");
        body.put("full_name", name);
        body.put("email", email);
        body.put("phone", phone);
        body.put("qualification", qual);
        body.put("specialization", spec);
        body.put("years_of_experience", exp);
        body.put("clinic_name", clinic);
        body.put("password", pass);
        body.put("confirm_password", confirm);

        ApiClient.getService(this).register(body).enqueue(new Callback<ApiResponse<AuthData>>() {
            @Override
            public void onResponse(Call<ApiResponse<AuthData>> call, Response<ApiResponse<AuthData>> response) {
                btnSubmit.setEnabled(true);
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    AuthData d = response.body().data;
                    String verif = "approved";
                    if (d.user.profile != null && d.user.profile.get("verification_status") != null) {
                        verif = String.valueOf(d.user.profile.get("verification_status"));
                    }
                    new SessionManager(DoctorRegisterActivity.this).saveSession(
                            d.token, d.user.id, d.user.fullName, d.user.email, d.user.phone, "doctor", verif);
                    Toast.makeText(DoctorRegisterActivity.this, response.body().message, Toast.LENGTH_LONG).show();
                    Intent i = new Intent(DoctorRegisterActivity.this, DoctorDashboardActivity.class);
                    i.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
                    startActivity(i);
                } else {
                    Toast.makeText(DoctorRegisterActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_LONG).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<AuthData>> call, Throwable t) {
                btnSubmit.setEnabled(true);
                Toast.makeText(DoctorRegisterActivity.this, "Error: " + t.getMessage(), Toast.LENGTH_LONG).show();
            }
        });
    }

    private String val(TextInputEditText et) {
        return et.getText() != null ? et.getText().toString().trim() : "";
    }
}
