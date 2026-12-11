package com.rootify.app.activities;

import android.app.AlertDialog;
import android.content.Intent;
import android.os.Bundle;
import android.widget.EditText;
import android.widget.TextView;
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

public class LoginActivity extends AppCompatActivity {

    private TextInputEditText etEmail, etPassword;
    private MaterialButton btnLogin;
    private SessionManager session;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_login);

        session = new SessionManager(this);
        etEmail = findViewById(R.id.etLoginEmail);
        etPassword = findViewById(R.id.etLoginPassword);
        btnLogin = findViewById(R.id.btnLogin);

        btnLogin.setOnClickListener(v -> performLogin());
        findViewById(R.id.btnGoRegister).setOnClickListener(v ->
                startActivity(new Intent(this, RoleSelectionActivity.class)));

        findViewById(R.id.btnDemoPatient).setOnClickListener(v -> {
            etEmail.setText("patient@rootify.com");
            etPassword.setText("password");
        });
        findViewById(R.id.btnDemoDoctor).setOnClickListener(v -> {
            etEmail.setText("doctor@rootify.com");
            etPassword.setText("password");
        });

        TextView tvTitle = findViewById(R.id.tvLoginTitle);
        tvTitle.setOnLongClickListener(v -> {
            showApiUrlDialog();
            return true;
        });
    }

    private void showApiUrlDialog() {
        EditText input = new EditText(this);
        input.setText(session.getApiBaseUrl());
        new AlertDialog.Builder(this)
                .setTitle("Backend API Base URL")
                .setMessage("Emulator uses http://10.0.2.2/ROOTIFY/BACKEND/api/ — For physical phone on Wi-Fi, enter your PC LAN IP.")
                .setView(input)
                .setPositiveButton("Save", (d, w) -> {
                    session.setApiBaseUrl(input.getText().toString());
                    ApiClient.resetClient();
                    Toast.makeText(this, "API URL updated", Toast.LENGTH_SHORT).show();
                })
                .setNegativeButton("Cancel", null)
                .show();
    }

    private void performLogin() {
        String email = etEmail.getText() != null ? etEmail.getText().toString().trim() : "";
        String pass = etPassword.getText() != null ? etPassword.getText().toString() : "";

        if (email.isEmpty() || pass.isEmpty()) {
            Toast.makeText(this, "Enter email and password", Toast.LENGTH_SHORT).show();
            return;
        }

        btnLogin.setEnabled(false);
        Map<String, Object> body = new HashMap<>();
        body.put("email", email);
        body.put("password", pass);

        ApiClient.getService(this).login(body).enqueue(new Callback<ApiResponse<AuthData>>() {
            @Override
            public void onResponse(Call<ApiResponse<AuthData>> call, Response<ApiResponse<AuthData>> response) {
                btnLogin.setEnabled(true);
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    AuthData data = response.body().data;
                    String verif = "";
                    if (data.user.profile != null && data.user.profile.get("verification_status") != null) {
                        verif = String.valueOf(data.user.profile.get("verification_status"));
                    }
                    session.saveSession(data.token, data.user.id, data.user.fullName,
                            data.user.email, data.user.phone, data.user.role, verif);

                    Intent next = "doctor".equalsIgnoreCase(data.user.role)
                            ? new Intent(LoginActivity.this, DoctorDashboardActivity.class)
                            : new Intent(LoginActivity.this, PatientDashboardActivity.class);
                    startActivity(next);
                    finish();
                } else {
                    Toast.makeText(LoginActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_LONG).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<AuthData>> call, Throwable t) {
                btnLogin.setEnabled(true);
                Toast.makeText(LoginActivity.this, "Network error: " + t.getMessage(), Toast.LENGTH_LONG).show();
            }
        });
    }
}
