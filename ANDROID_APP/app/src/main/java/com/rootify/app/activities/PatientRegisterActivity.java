package com.rootify.app.activities;

import android.content.Intent;
import android.os.Bundle;
import android.widget.ArrayAdapter;
import android.widget.Spinner;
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

public class PatientRegisterActivity extends AppCompatActivity {

    private TextInputEditText etName, etEmail, etPhone, etAge, etPass, etConfirm;
    private Spinner spGender;
    private MaterialButton btnSubmit;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_patient_register);

        etName = findViewById(R.id.etPatName);
        etEmail = findViewById(R.id.etPatEmail);
        etPhone = findViewById(R.id.etPatPhone);
        etAge = findViewById(R.id.etPatAge);
        etPass = findViewById(R.id.etPatPass);
        etConfirm = findViewById(R.id.etPatConfirm);
        spGender = findViewById(R.id.spPatGender);
        btnSubmit = findViewById(R.id.btnPatRegisterSubmit);

        String[] genders = {"Male", "Female", "Other", "Prefer not to say"};
        spGender.setAdapter(new ArrayAdapter<>(this, android.R.layout.simple_spinner_dropdown_item, genders));

        btnSubmit.setOnClickListener(v -> submitRegistration());
    }

    private void submitRegistration() {
        String name = val(etName);
        String email = val(etEmail);
        String phone = val(etPhone);
        String ageStr = val(etAge);
        String pass = val(etPass);
        String confirm = val(etConfirm);

        if (name.isEmpty() || email.isEmpty() || phone.isEmpty() || ageStr.isEmpty() || pass.isEmpty()) {
            Toast.makeText(this, "Please fill all required fields", Toast.LENGTH_SHORT).show();
            return;
        }

        int age;
        try {
            age = Integer.parseInt(ageStr);
        } catch (NumberFormatException e) {
            Toast.makeText(this, "Enter a valid age", Toast.LENGTH_SHORT).show();
            return;
        }

        btnSubmit.setEnabled(false);
        Map<String, Object> body = new HashMap<>();
        body.put("role", "patient");
        body.put("full_name", name);
        body.put("email", email);
        body.put("phone", phone);
        body.put("age", age);
        body.put("gender", spGender.getSelectedItem().toString());
        body.put("password", pass);
        body.put("confirm_password", confirm);

        ApiClient.getService(this).register(body).enqueue(new Callback<ApiResponse<AuthData>>() {
            @Override
            public void onResponse(Call<ApiResponse<AuthData>> call, Response<ApiResponse<AuthData>> response) {
                btnSubmit.setEnabled(true);
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    AuthData d = response.body().data;
                    new SessionManager(PatientRegisterActivity.this).saveSession(
                            d.token, d.user.id, d.user.fullName, d.user.email, d.user.phone, "patient", "");
                    Intent i = new Intent(PatientRegisterActivity.this, PatientDashboardActivity.class);
                    i.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
                    startActivity(i);
                } else {
                    Toast.makeText(PatientRegisterActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_LONG).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<AuthData>> call, Throwable t) {
                btnSubmit.setEnabled(true);
                Toast.makeText(PatientRegisterActivity.this, "Error: " + t.getMessage(), Toast.LENGTH_LONG).show();
            }
        });
    }

    private String val(TextInputEditText et) {
        return et.getText() != null ? et.getText().toString().trim() : "";
    }
}
