package com.rootify.app.activities;

import android.content.Intent;
import android.os.Bundle;

import androidx.appcompat.app.AppCompatActivity;

import com.rootify.app.R;

public class RoleSelectionActivity extends AppCompatActivity {
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_role_selection);

        findViewById(R.id.btnSelectPatient).setOnClickListener(v ->
                startActivity(new Intent(this, PatientRegisterActivity.class)));

        findViewById(R.id.btnSelectDoctor).setOnClickListener(v ->
                startActivity(new Intent(this, DoctorRegisterActivity.class)));
    }
}
