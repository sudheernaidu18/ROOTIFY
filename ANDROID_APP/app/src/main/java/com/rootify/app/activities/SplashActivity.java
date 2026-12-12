package com.rootify.app.activities;

import android.content.Intent;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;

import androidx.appcompat.app.AppCompatActivity;

import com.rootify.app.R;
import com.rootify.app.utils.BackendResolver;
import com.rootify.app.utils.SessionManager;

public class SplashActivity extends AppCompatActivity {
    private volatile boolean timerDone = false;
    private volatile boolean resolveDone = false;
    private boolean navigated = false;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_splash);

        BackendResolver.resolveWorkingBackendAsync(this, new BackendResolver.ResolveCallback() {
            @Override
            public void onResolved(String workingBaseUrl, String modeLabel) {
                resolveDone = true;
                tryNavigate();
            }

            @Override
            public void onFailed(String attemptedSummary) {
                resolveDone = true;
                tryNavigate();
            }
        });

        new Handler(Looper.getMainLooper()).postDelayed(() -> {
            timerDone = true;
            tryNavigate();
        }, 900);
    }

    private void tryNavigate() {
        if (navigated || !timerDone || !resolveDone || isFinishing() || isDestroyed()) {
            return;
        }
        navigated = true;
        SessionManager session = new SessionManager(this);
        Intent next;
        if (session.isLoggedIn()) {
            next = "doctor".equalsIgnoreCase(session.getRole())
                    ? new Intent(this, DoctorDashboardActivity.class)
                    : new Intent(this, PatientDashboardActivity.class);
        } else {
            next = new Intent(this, LoginActivity.class);
        }
        startActivity(next);
        finish();
    }
}
